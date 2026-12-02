<?php
declare(strict_types=1);

use App\Controllers\ClienteController;
use App\Controllers\FornecedorController;
use App\Controllers\ProdutoController;
use App\Controllers\VendaController;
use App\Response;
use App\Router;

// ---------------------------------------------------------------------------
// Autoload PSR-4 simples, sem Composer
// ---------------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// ---------------------------------------------------------------------------
// Carrega variáveis de backend-php/.env (se existir)
// ---------------------------------------------------------------------------
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
        }
    }
}

// ---------------------------------------------------------------------------
// CORS + preflight
// ---------------------------------------------------------------------------
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------------------------------------------------------------------------
// Roteamento
// ---------------------------------------------------------------------------
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = rtrim($uri, '/') ?: '/';

// Permite servir a API sob /api (ex.: http://localhost/api/clientes)
if (str_starts_with($uri, '/api')) {
    $uri = substr($uri, 4) ?: '/';
}

$router = new Router();
$clientes = new ClienteController();
$fornecedores = new FornecedorController();
$produtos = new ProdutoController();
$vendas = new VendaController();

$router->get('/health', static fn () => Response::json(['status' => 'ok', 'api' => 'php']));

// Clientes
$router->get('/clientes', [$clientes, 'list']);
$router->post('/clientes', [$clientes, 'create']);
$router->put('/clientes/{id}', [$clientes, 'update']);
$router->delete('/clientes/{id}', [$clientes, 'delete']);

// Fornecedores
$router->get('/fornecedores', [$fornecedores, 'list']);
$router->post('/fornecedores', [$fornecedores, 'create']);
$router->put('/fornecedores/{id}', [$fornecedores, 'update']);
$router->delete('/fornecedores/{id}', [$fornecedores, 'delete']);

// Produtos
$router->get('/produtos', [$produtos, 'list']);
$router->post('/produtos', [$produtos, 'create']);
$router->put('/produtos/{id}', [$produtos, 'update']);
$router->delete('/produtos/{id}', [$produtos, 'delete']);

// Vendas
$router->get('/vendas', [$vendas, 'list']);
$router->post('/vendas', [$vendas, 'create']);
$router->put('/vendas/{id}', [$vendas, 'update']);
$router->delete('/vendas/{id}', [$vendas, 'delete']);

try {
    $router->dispatch($method, $uri);
} catch (PDOException $e) {
    $constraint = $e->getCode() === '23000';
    Response::json(
        ['detail' => $constraint
            ? 'Operação bloqueada: este registro está sendo usado por outro (integridade referencial).'
            : 'Erro de banco de dados: ' . $e->getMessage()],
        $constraint ? 409 : 500
    );
} catch (Throwable $e) {
    Response::json(['detail' => 'Erro interno: ' . $e->getMessage()], 500);
}
