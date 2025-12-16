<?php

class Parametro extends Model
{
    /**
     * Obtém o valor de um parâmetro da loja atual
     */
    public function get(string $chave, ?string $default = null): ?string
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT valor
                FROM parametros
                WHERE chave = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$chave, $idLoja]);

        $row = $stmt->fetch();

        return $row ? $row['valor'] : $default;
    }

    /**
     * Define ou atualiza o valor de um parâmetro para a loja atual
     */
    public function set(string $chave, string $valor): void
    {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO parametros (id_loja, chave, valor)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE valor = VALUES(valor)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja, $chave, $valor]);
    }
}
