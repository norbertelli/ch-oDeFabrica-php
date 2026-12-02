<?php
declare(strict_types=1);

namespace App;

/**
 * Helpers de resposta JSON e leitura do corpo da requisição.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Lê o corpo JSON e devolve como array associativo.
     *
     * @return array<string, mixed>
     */
    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            self::json(['detail' => 'O corpo da requisição deve ser um JSON válido.'], 400);
        }

        return $data;
    }

    /**
     * Valida presença de campos obrigatórios.
     */
    public static function required(array $body, string ...$fields): void
    {
        foreach ($fields as $field) {
            if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
                self::json(['detail' => "O campo '{$field}' é obrigatório."], 422);
            }
        }
    }

    /**
     * Valor tolerante a maiúsculas/minúsculas para os campos do legado.
     */
    public static function pick(array $body, string $field, mixed $default = null): mixed
    {
        foreach ($body as $key => $value) {
            if (strcasecmp((string) $key, $field) === 0) {
                return $value;
            }
        }
        return $default;
    }
}
