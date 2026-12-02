<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Response;

final class ClienteController
{
    public function list(): void
    {
        $nome  = isset($_GET['nome']) ? trim((string) $_GET['nome']) : '';
        $email = isset($_GET['email']) ? trim((string) $_GET['email']) : '';

        $sql = 'SELECT id, Documento, Nome AS nome, Telefone AS telefone,
                       Email AS email, Endereco, Estado
                  FROM TdClientes
                 WHERE 1=1';
        $params = [];

        if ($nome !== '') {
            $sql .= ' AND Nome LIKE :nome';
            $params[':nome'] = "%{$nome}%";
        }
        if ($email !== '') {
            $sql .= ' AND Email LIKE :email';
            $params[':email'] = "%{$email}%";
        }

        $stmt = Database::pdo()->prepare($sql . ' ORDER BY id DESC');
        $stmt->execute($params);

        Response::json($stmt->fetchAll());
    }

    public function create(): void
    {
        $body = Response::body();
        Response::required($body, 'nome');

        $stmt = Database::pdo()->prepare(
            'INSERT INTO TdClientes (Documento, Nome, Telefone, Email, Endereco, Estado)
             VALUES (:documento, :nome, :telefone, :email, :endereco, :estado)'
        );
        $stmt->execute([
            ':documento' => Response::pick($body, 'Documento'),
            ':nome'      => (string) Response::pick($body, 'nome', ''),
            ':telefone'  => (string) (Response::pick($body, 'Telefone') ?? ''),
            ':email'     => Response::pick($body, 'email'),
            ':endereco'  => Response::pick($body, 'Endereco'),
            ':estado'    => Response::pick($body, 'Estado'),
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

        $check = Database::pdo()->prepare('SELECT 1 FROM TdClientes WHERE id = ?');
        $check->execute([$id]);
        if ($check->fetchColumn() === false) {
            Response::json(['mensagem' => 'Cliente não encontrado.'], 404);
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE TdClientes
                SET Documento = :documento, Nome = :nome, Telefone = :telefone,
                    Email = :email, Endereco = :endereco, Estado = :estado
              WHERE id = :id'
        );
        $stmt->execute([
            ':documento' => Response::pick($body, 'Documento'),
            ':nome'      => (string) Response::pick($body, 'nome', ''),
            ':telefone'  => (string) (Response::pick($body, 'Telefone') ?? ''),
            ':email'     => Response::pick($body, 'email'),
            ':endereco'  => Response::pick($body, 'Endereco'),
            ':estado'    => Response::pick($body, 'Estado'),
            ':id'        => $id,
        ]);

        Response::json(['id' => $id] + $body);
    }

    public function delete(string $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM TdClientes WHERE id = ?');
        $stmt->execute([(int) $id]);

        if ($stmt->rowCount() === 0) {
            Response::json(['mensagem' => 'Cliente não encontrado.'], 404);
        }

        Response::json(['mensagem' => 'Cliente removido.']);
    }
}
