<?php

class Contagem extends Model
{
    /**
     * Lista contagens filtrando por loja e podendo filtrar por semana e setor.
     *
     * Se $idSemana for null -> não filtra por semana.
     * Se $idSetor  for null -> não filtra por setor.
     */
    public function getAll(?int $idSemana = null, ?int $idSetor = null): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT
                c.*,
                s.descricao AS semana_descricao,
                s.data_inicio,
                s.data_fim,
                st.nome AS setor_nome
            FROM contagens c
            JOIN semanas s ON s.id = c.id_semana
            JOIN setores st ON st.id = c.id_setor
            WHERE c.id_loja = ?
        ";

        $params = [$idLoja];

        // Só aplica filtro se não for null
        if (!is_null($idSemana)) {
            $sql     .= " AND c.id_semana = ?";
            $params[] = $idSemana;
        }

        if (!is_null($idSetor)) {
            $sql     .= " AND c.id_setor = ?";
            $params[] = $idSetor;
        }

        $sql .= " ORDER BY s.data_inicio DESC, st.nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna contagem da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM contagens
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retorna itens da contagem garantindo que pertencem à loja.
     */
    public function getItens(int $idContagem): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT
                ci.*,
                p.nome AS produto_nome,
                p.unidade,
                p.id_setor
            FROM contagens_itens ci
            JOIN produtos p ON p.id = ci.id_produto
            WHERE ci.id_contagem = ?
              AND ci.id_loja = ?
            ORDER BY p.nome
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idContagem, $idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Insere cabeçalho da contagem.
     */
    public function insertCabecalho(array $data): int
    {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO contagens (id_loja, id_semana, id_setor, data, observacao, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $data['id_semana'],
            $data['id_setor'],
            $data['data'],
            $data['observacao'] ?? null,
            $data['status'] ?? 'aberta'
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza contagem da loja atual.
     */
    public function updateCabecalho(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "
            UPDATE contagens
               SET id_semana = ?, id_setor = ?, data = ?, observacao = ?, status = ?
             WHERE id = ? AND id_loja = ?
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['id_semana'],
            $data['id_setor'],
            $data['data'],
            $data['observacao'] ?? null,
            $data['status'] ?? 'aberta',
            $id,
            $idLoja
        ]);
    }

    /**
     * Remove itens da contagem garantindo loja atual.
     */
    public function limparItens(int $idContagem): void
    {
        $idLoja = idLojaAtual();

        $sql = "DELETE FROM contagens_itens
                WHERE id_contagem = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idContagem, $idLoja]);
    }

    /**
     * Insere item na contagem com segurança multi-loja.
     */
    public function inserirItem(
        int $idContagem,
        int $idProduto,
        float $saldoAnterior,
        float $saldoFinal
    ): void {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO contagens_itens (id_loja, id_contagem, id_produto, saldo_anterior, saldo_final)
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $idContagem,
            $idProduto,
            $saldoAnterior,
            $saldoFinal
        ]);
    }

    /**
     * Delete seguro.
     */
    public function delete(int $id): bool
    {
        $idLoja = idLojaAtual();

        $stmt = $this->db->prepare("DELETE FROM contagens WHERE id = ? AND id_loja = ?");
        return $stmt->execute([$id, $idLoja]);
    }

    /**
     * Obter saldo anterior filtrado por loja.
     */
    public function getSaldoAnteriorProduto(
        int $idProduto,
        int $idSetor,
        string $dataInicioSemanaAtual
    ): float {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT ci.saldo_final
            FROM contagens_itens ci
            JOIN contagens c ON c.id = ci.id_contagem
            WHERE ci.id_produto = ?
              AND c.id_setor    = ?
              AND c.id_loja     = ?
              AND c.data < ?
            ORDER BY c.data DESC, c.id DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idProduto, $idSetor, $idLoja, $dataInicioSemanaAtual]);

        $row = $stmt->fetch();
        return $row ? (float)$row['saldo_final'] : 0.0;
    }

    /**
     * Alterar status da contagem.
     */
    public function alterarStatus(int $id, string $status): bool
    {
        $idLoja = idLojaAtual();

        $stmt = $this->db->prepare("UPDATE contagens SET status = ? WHERE id = ? AND id_loja = ?");
        return $stmt->execute([$status, $id, $idLoja]);
    }

    /**
     * Resumo de produtos (relatórios da contagem).
     */
    public function getResumoProdutos(int $idContagem): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT
                ci.id_produto,
                p.nome AS produto_nome,
                p.unidade,
                p.custo_atual,
                ci.saldo_anterior,
                ci.saldo_final,
                COALESCE(SUM(ci2.quantidade), 0) AS compras_qtd,
                COALESCE(SUM(ci2.custo_total), 0) AS compras_total
            FROM contagens_itens ci
            JOIN contagens c   ON c.id = ci.id_contagem
            JOIN semanas  s    ON s.id = c.id_semana
            JOIN produtos p    ON p.id = ci.id_produto
            LEFT JOIN compras co
                   ON co.id_semana = c.id_semana
                  AND co.id_loja   = c.id_loja
            LEFT JOIN compras_itens ci2
                   ON ci2.id_compra = co.id
                  AND ci2.id_produto = ci.id_produto
                  AND ci2.id_loja    = co.id_loja
            WHERE ci.id_contagem = ?
              AND ci.id_loja     = ?
            GROUP BY
                ci.id_produto,
                p.nome,
                p.unidade,
                p.custo_atual,
                ci.saldo_anterior,
                ci.saldo_final
            ORDER BY p.nome
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idContagem, $idLoja]);

        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $saldoAnterior = (float)$row['saldo_anterior'];
            $saldoFinal    = (float)$row['saldo_final'];
            $comprasQtd    = (float)$row['compras_qtd'];
            $comprasTotal  = (float)$row['compras_total'];
            $custoAtual    = (float)$row['custo_atual'];

            // consumo em quantidade
            $consumoQtd = $saldoAnterior + $comprasQtd - $saldoFinal;

            // custo unitário médio da semana
            if ($comprasQtd > 0) {
                $custoUnit = $comprasTotal / $comprasQtd;
            } else {
                $custoUnit = $custoAtual;
            }

            $consumoCusto = $consumoQtd * $custoUnit;

            $row['consumo_qtd']   = $consumoQtd;
            $row['custo_unit']    = $custoUnit;
            $row['consumo_custo'] = $consumoCusto;
        }

        return $rows;
    }

}
