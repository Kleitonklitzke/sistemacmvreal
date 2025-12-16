<?php

class ParametroCmvTipo extends Model
{
    /**
     * Retorna as metas de CMV da loja atual
     */
    public function getMetas(): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT id_tipo_categoria, meta_percent
            FROM parametros_cmv_tipos
            WHERE id_loja = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['id_tipo_categoria']] = (float)$r['meta_percent'];
        }

        return $map;
    }

    /**
     * Salva metas de CMV por tipo de categoria para a loja atual
     */
    public function salvarMetas(array $metas): void
    {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO parametros_cmv_tipos (id_loja, id_tipo_categoria, meta_percent)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE meta_percent = VALUES(meta_percent)
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($metas as $idTipo => $valor) {
            // converte "35,5" -> 35.5
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
            $valor = (float)$valor;
            if ($valor < 0) $valor = 0;

            $stmt->execute([$idLoja, (int)$idTipo, $valor]);
        }
    }
}
