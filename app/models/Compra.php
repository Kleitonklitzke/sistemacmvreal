<?php

class Compra extends Model
{
    /**
     * Lista compras da loja atual, opcionalmente filtradas por semana.
     */
    public function getAll(?int $idSemana = null): array
    {
        $idLoja = idLojaAtual();

        $params = [$idLoja];
        $where  = 'WHERE c.id_loja = ?';

        if ($idSemana) {
            $where .= ' AND c.id_semana = ?';
            $params[] = $idSemana;
        }

        $sql = "
            SELECT 
                c.*,
                s.descricao   AS semana_descricao,
                s.data_inicio AS semana_inicio,
                s.data_fim    AS semana_fim,
                f.nome        AS fornecedor_nome,
                COALESCE(SUM(ci.custo_total), 0) AS valor_total,
                COUNT(ci.id) AS qtd_itens
            FROM compras c
            LEFT JOIN semanas s        ON s.id = c.id_semana
            LEFT JOIN fornecedores f   ON f.id = c.id_fornecedor
            LEFT JOIN compras_itens ci ON ci.id_compra = c.id
            $where
            GROUP BY c.id
            ORDER BY c.data DESC, c.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Busca uma compra pelo ID, garantindo que pertence à loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM compras
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Itens de uma compra da loja atual.
     */
    public function getItens(int $idCompra): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT 
                ci.*, 
                p.nome    AS produto_nome, 
                p.unidade AS produto_unidade
            FROM compras_itens ci
            JOIN produtos p ON p.id = ci.id_produto
            WHERE ci.id_compra = ?
              AND ci.id_loja = ?
            ORDER BY p.nome
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idCompra, $idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Insere cabeçalho da compra para a loja atual.
     */
    public function insertCabecalho(array $data): int
    {
        $idLoja = idLojaAtual();

        $sql = "INSERT INTO compras (id_loja, id_semana, id_fornecedor, data, fornecedor, observacao)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $data['id_semana'],
            $data['id_fornecedor'],
            $data['data'],
            $data['fornecedor_nome'],
            $data['observacao']
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza cabeçalho da compra, garantindo que é da loja atual.
     */
    public function updateCabecalho(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE compras
                SET id_semana = ?, id_fornecedor = ?, data = ?, fornecedor = ?, observacao = ?
                WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['id_semana'],
            $data['id_fornecedor'],
            $data['data'],
            $data['fornecedor_nome'],
            $data['observacao'],
            $id,
            $idLoja
        ]);
    }

    /**
     * Remove todos os itens de uma compra da loja atual.
     */
    public function limparItens(int $idCompra): void
    {
        $idLoja = idLojaAtual();

        $sql = "DELETE FROM compras_itens
                WHERE id_compra = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idCompra, $idLoja]);
    }

    /**
     * Insere um item de compra e atualiza custo do produto na loja atual.
     */
    public function inserirItem(int $idCompra, int $idProduto, float $quantidade, float $custoTotal): void
    {
        if ($quantidade <= 0 || $custoTotal <= 0) {
            return;
        }

        $idLoja = idLojaAtual();

        $custoUnit = $custoTotal / $quantidade;

        $sql = "INSERT INTO compras_itens (id_loja, id_compra, id_produto, quantidade, custo_total, custo_unitario)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $idCompra,
            $idProduto,
            $quantidade,
            $custoTotal,
            $custoUnit
        ]);

        // Atualiza custo atual do produto na loja atual
        $sql2 = "UPDATE produtos
                 SET custo_atual = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt2 = $this->db->prepare($sql2);
        $stmt2->execute([$custoUnit, $idProduto, $idLoja]);
    }

    /**
     * Exclui uma compra da loja atual (e, pela FK/ON DELETE CASCADE, deveria excluir itens).
     * Se não houver cascade, use limparItens($id) antes.
     */
    public function delete(int $id): bool
    {
        $idLoja = idLojaAtual();

        $sql = "DELETE FROM compras
                WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $idLoja]);
    }
}
