<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Response;

final class ProdutoController
{
    public function list(): void
    {
        $nome     = isset($_GET['nome']) ? trim((string) $_GET['nome']) : '';
        $precoMax = $_GET['preco_max'] ?? null;

        $sql = "SELECT p.Id AS id, p.Codigo, p.Descricao, p.Nome,
                       COALESCE(NULLIF(p.Nome, ''), p.Descricao) AS nome,
                       p.Estoque AS estoque, p.preco,
                       p.IdFornecedor AS fornecedor_id,
                       f.Nome AS fornecedor_nome
                  FROM tdProdutos p
             LEFT JOIN tdFornecedores f ON p.IdFornecedor = f.Id
                 WHERE 1=1";
        $params = [];

        if ($nome !== '') {
            $sql .= ' AND (p.Nome LIKE :nome1 OR p.Descricao LIKE :nome2)';
            $params[':nome1'] = "%{$nome}%";
            $params[':nome2'] = "%{$nome}%";
        }
        if ($precoMax !== null && $precoMax !== '') {
            $sql .= ' AND p.preco <= :preco_max';
            $params[':preco_max'] = (float) $precoMax;
        }

        $stmt = Database::pdo()->prepare($sql . ' ORDER BY p.Id DESC');
        $stmt->execute($params);

        Response::json($stmt->fetchAll());
    }

    public function create(): void
    {
        $body = Response::body();

        $idFornecedor = (int) Response::pick($body, 'Idfornecedor', Response::pick($body, 'fornecedor_id', 0));
        $estoque      = (int) Response::pick($body, 'Estoque', 0);
        $preco        = (float) Response::pick($body, 'preco', 0);
        $codigo       = trim((string) Response::pick($body, 'Codigo', ''));
        $descricao    = Response::pick($body, 'Descricao');
        $nome         = trim((string) ($descricao ?: $codigo));

        if ($idFornecedor <= 0) {
            Response::json(['detail' => "O campo 'Idfornecedor' é obrigatório."], 422);
        }
        if ($nome === '') {
            Response::json(['detail' => "Informe 'Descricao' ou 'Codigo'."], 422);
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO tdProdutos (IdFornecedor, Codigo, Nome, Descricao, Estoque, preco)
             VALUES (:fornecedor, :codigo, :nome, :descricao, :estoque, :preco)'
        );
        $stmt->execute([
            ':fornecedor' => $idFornecedor,
            ':codigo'     => $codigo,
            ':nome'       => $nome,
            ':descricao'  => $descricao,
            ':estoque'    => $estoque,
            ':preco'      => $preco,
        ]);

        Response::json([
            'id'           => (int) Database::pdo()->lastInsertId(),
            'Idfornecedor' => $idFornecedor,
            'Codigo'       => $codigo,
            'Descricao'    => $descricao,
            'Estoque'      => $estoque,
            'preco'        => $preco,
        ], 201);
    }

    public function update(string $id): void
    {
        $body = Response::body();
        $id = (int) $id;

        $check = Database::pdo()->prepare('SELECT 1 FROM tdProdutos WHERE Id = ?');
        $check->execute([$id]);
        if ($check->fetchColumn() === false) {
            Response::json(['mensagem' => 'Produto não encontrado.'], 404);
        }

        $idFornecedor = (int) Response::pick($body, 'Idfornecedor', Response::pick($body, 'fornecedor_id', 0));
        $estoque      = (int) Response::pick($body, 'Estoque', 0);
        $preco        = (float) Response::pick($body, 'preco', 0);
        $codigo       = trim((string) Response::pick($body, 'Codigo', ''));
        $descricao    = Response::pick($body, 'Descricao');
        $nome         = trim((string) ($descricao ?: $codigo));

        if ($idFornecedor <= 0) {
            Response::json(['detail' => "O campo 'Idfornecedor' é obrigatório."], 422);
        }
        if ($nome === '') {
            Response::json(['detail' => "Informe 'Descricao' ou 'Codigo'."], 422);
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE tdProdutos
                SET IdFornecedor = :fornecedor, Codigo = :codigo, Nome = :nome,
                    Descricao = :descricao, Estoque = :estoque, preco = :preco
              WHERE Id = :id'
        );
        $stmt->execute([
            ':fornecedor' => $idFornecedor,
            ':codigo'     => $codigo,
            ':nome'       => $nome,
            ':descricao'  => $descricao,
            ':estoque'    => $estoque,
            ':preco'      => $preco,
            ':id'         => $id,
        ]);

        Response::json([
            'id'           => $id,
            'Idfornecedor' => $idFornecedor,
            'Codigo'       => $codigo,
            'Descricao'    => $descricao,
            'Estoque'      => $estoque,
            'preco'        => $preco,
        ]);
    }

    public function delete(string $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tdProdutos WHERE Id = ?');
        $stmt->execute([(int) $id]);

        if ($stmt->rowCount() === 0) {
            Response::json(['mensagem' => 'Produto não encontrado.'], 404);
        }

        Response::json(['mensagem' => 'Produto removido.']);
    }
}
