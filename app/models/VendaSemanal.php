<?php

class VendaSemanal extends Model
{
    /**
     * Retorna as vendas por tipo de categoria para a semana
     * da LOJA atual, no formato:
     *
     * [
     *   id_tipo_categoria => [
     *       'id_loja'          => ...,
     *       'id_semana'        => ...,
     *       'id_tipo_categoria'=> ...,
     *       'valor_venda'      => float,
     *   ],
     *   ...
     * ]
     */
    public function getBySemana(int $idSemana): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM vendas_semanais
            WHERE id_semana = ?
              AND id_loja   = ?
            ORDER BY id_tipo_categoria
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idSemana, $idLoja]);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $idTipo = (int)$r['id_tipo_categoria'];
            // Garante que valor_venda sempre venha como float
            $r['valor_venda'] = (float)$r['valor_venda'];
            $map[$idTipo] = $r;
        }

        return $map;
    }

    /**
     * Salva (insere/atualiza) os valores de vendas por tipo de categoria
     * para a semana, na LOJA atual.
     *
     * $valoresPorTipo no formato:
     * [
     *   id_tipo_categoria => "1234,56", // ou "1234.56", ou "1.234,56"
     *   ...
     * ]
     */
    public function salvarValores(int $idSemana, array $valoresPorTipo): void
    {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO vendas_semanais (id_loja, id_semana, id_tipo_categoria, valor_venda)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                valor_venda = VALUES(valor_venda)
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($valoresPorTipo as $idTipo => $valorBruto) {

            // Aceita null, string vazia, etc → vira 0
            $valorStr = is_string($valorBruto) ? trim($valorBruto) : (string)$valorBruto;

            if ($valorStr === '') {
                $valor = 0.0;
            } else {
                // Normaliza formato PT-BR -> float
                // "1.234,56" -> "1234.56"
                $valorNorm = str_replace(['.', ','], ['', '.'], $valorStr);

                if (!is_numeric($valorNorm)) {
                    // Se vier algo muito fora do esperado, ignora esse registro
                    continue;
                }

                $valor = (float)$valorNorm;
            }

            if ($valor < 0) {
                $valor = 0.0;
            }

            $stmt->execute([
                $idLoja,
                $idSemana,
                (int)$idTipo,
                $valor
            ]);
        }
    }
}
