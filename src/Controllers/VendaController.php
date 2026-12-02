<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Response;

final class VendaController
{
    public function list(): void
    {
        $clienteId = $_GET['cliente_id'] ?? null;

        $sql = "SELECT v.Id AS id, v.idCliente, v.idProduto,
                       v.Quantidade AS quantidade, v.valor AS valor_total,
                       c.Nome AS cliente_nome,
                       COALESCE(NULLIF(p.Nome, ''), p.Descricao, p.Codigo) AS produto_nome
                  FROM tdVendas v
            INNER JOIN TdClientes c ON v.idCliente = c.id
            INNER JOIN tdProdutos p ON v.idProduto = p.Id
                 WHERE 1=1";
        $params = [];

        if ($clienteId !== null && $clienteId !== '') {
            $sql .= ' AND v.idCliente = :cliente_id';
            $params[':cliente_id'] = (int) $clienteId;
        }

        $stmt = Database::pdo()->prepare($sql . ' ORDER BY v.Id DESC');
        $stmt->execute($params);

        Response::json($stmt->fetchAll());
    }

    public function create(): void
    {
        $body = Response::body();

        $idCliente  = (int) Response::pick($body, 'idCliente', 0);
        $idProduto  = (int) Response::pick($body, 'idProduto', 0);
        $quantidade = (int) Response::pick($body, 'Quantidade', 0);
        $valor      = (float) Response::pick($body, 'valor', 0);

        if ($idCliente <= 0) {
            Response::json(['detail' => "O campo 'idCliente' é obrigatório."], 422);
        }
        if ($idProduto <= 0) {
            Response::json(['detail' => "O campo 'idProduto' é obrigatório."], 422);
        }
        if ($quantidade <= 0) {
            Response::json(['detail' => "O campo 'Quantidade' deve ser maior que zero."], 422);
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO tdVendas (idCliente, idProduto, Quantidade, valor)
             VALUES (:cliente, :produto, :quantidade, :valor)'
        );
        $stmt->execute([
            ':cliente'    => $idCliente,
            ':produto'    => $idProduto,
            ':quantidade' => $quantidade,
            ':valor'      => $valor,
        ]);

        Response::json([
            'id'         => (int) Database::pdo()->lastInsertId(),
            'idCliente'  => $idCliente,
            'idProduto'  => $idProduto,
            'Quantidade' => $quantidade,
            'valor'      => $valor,
        ], 201);
    }

    public function update(string $id): void
    {
        $body = Response::body();
        $id = (int) $id;

        $check = Database::pdo()->prepare('SELECT 1 FROM tdVendas WHERE Id = ?');
        $check->execute([$id]);
        if ($check->fetchColumn() === false) {
            Response::json(['mensagem' => 'Venda não encontrada.'], 404);
        }

        $idCliente  = (int) Response::pick($body, 'idCliente', 0);
        $idProduto  = (int) Response::pick($body, 'idProduto', 0);
        $quantidade = (int) Response::pick($body, 'Quantidade', 0);
        $valor      = (float) Response::pick($body, 'valor', 0);

        if ($idCliente <= 0 || $idProduto <= 0 || $quantidade <= 0) {
            Response::json(['detail' => 'Cliente, produto e quantidade são obrigatórios.'], 422);
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE tdVendas
                SET idCliente = :cliente, idProduto = :produto,
                    Quantidade = :quantidade, valor = :valor
              WHERE Id = :id'
        );
        $stmt->execute([
            ':cliente'    => $idCliente,
            ':produto'    => $idProduto,
            ':quantidade' => $quantidade,
            ':valor'      => $valor,
            ':id'         => $id,
        ]);

        Response::json([
            'id'         => $id,
            'idCliente'  => $idCliente,
            'idProduto'  => $idProduto,
            'Quantidade' => $quantidade,
            'valor'      => $valor,
        ]);
    }

    public function delete(string $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tdVendas WHERE Id = ?');
        $stmt->execute([(int) $id]);

        if ($stmt->rowCount() === 0) {
            Response::json(['mensagem' => 'Venda não encontrada.'], 404);
        }

        Response::json(['mensagem' => 'Venda cancelada.']);
    }
}
