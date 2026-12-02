<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Response;

final class FornecedorController
{
    public function list(): void
    {
        $nome = isset($_GET['nome']) ? trim((string) $_GET['nome']) : '';

        $sql = 'SELECT Id AS id, Documento, Nome AS nome, Email AS email,
                       Telefone AS telefone, Endereco, Estado
                  FROM tdFornecedores
                 WHERE 1=1';
        $params = [];

        if ($nome !== '') {
            $sql .= ' AND Nome LIKE :nome';
            $params[':nome'] = "%{$nome}%";
        }

        $stmt = Database::pdo()->prepare($sql . ' ORDER BY Id DESC');
        $stmt->execute($params);

        Response::json($stmt->fetchAll());
    }

    public function create(): void
    {
        $body = Response::body();
        Response::required($body, 'nome');

        $stmt = Database::pdo()->prepare(
            'INSERT INTO tdFornecedores (Documento, Nome, Telefone, Email, Endereco, Estado)
             VALUES (:documento, :nome, :telefone, :email, :endereco, :estado)'
        );
        $stmt->execute([
            ':documento' => (string) (Response::pick($body, 'Documento') ?? ''),
            ':nome'      => (string) Response::pick($body, 'nome', ''),
            ':telefone'  => Response::pick($body, 'Telefone'),
            ':email'     => (string) (Response::pick($body, 'email') ?? ''),
            ':endereco'  => Response::pick($body, 'Endereco'),
            ':estado'    => (string) (Response::pick($body, 'Estado') ?? ''),
        ]);

        Response::json([
            'id'   => (int) Database::pdo()->lastInsertId(),
            'nome' => (string) Response::pick($body, 'nome', ''),
        ] + $body, 201);
    }

    public function update(string $id): void
    {
        $body = Response::body();
        Response::required($body, 'nome');
        $id = (int) $id;

        $check = Database::pdo()->prepare('SELECT 1 FROM tdFornecedores WHERE Id = ?');
        $check->execute([$id]);
        if ($check->fetchColumn() === false) {
            Response::json(['mensagem' => 'Fornecedor não encontrado.'], 404);
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE tdFornecedores
                SET Documento = :documento, Nome = :nome, Telefone = :telefone,
                    Email = :email, Endereco = :endereco, Estado = :estado
              WHERE Id = :id'
        );
        $stmt->execute([
            ':documento' => (string) (Response::pick($body, 'Documento') ?? ''),
            ':nome'      => (string) Response::pick($body, 'nome', ''),
            ':telefone'  => Response::pick($body, 'Telefone'),
            ':email'     => (string) (Response::pick($body, 'email') ?? ''),
            ':endereco'  => Response::pick($body, 'Endereco'),
            ':estado'    => (string) (Response::pick($body, 'Estado') ?? ''),
            ':id'        => $id,
        ]);

        Response::json(['id' => $id] + $body);
    }

    public function delete(string $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tdFornecedores WHERE Id = ?');
        $stmt->execute([(int) $id]);

        if ($stmt->rowCount() === 0) {
            Response::json(['mensagem' => 'Fornecedor não encontrado.'], 404);
        }

        Response::json(['mensagem' => 'Fornecedor removido.']);
    }
}
