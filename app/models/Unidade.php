<?php

class Unidade extends Model
{
    /**
     * Lista todas as unidades da loja atual.
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM unidades
                WHERE id_loja = ?
                ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Lista apenas unidades ativas da loja atual.
     */
    public function getAllAtivas(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM unidades
                WHERE id_loja = ?
                  AND ativo = 1
                ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Busca unidade pelo ID, garantindo que é da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM unidades
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Insere nova unidade para a loja atual.
     */
    public function insert(array $data): int
    {
        $idLoja = idLojaAtual();

        $sql = "INSERT INTO unidades (id_loja, nome, sigla, ativo)
                VALUES (?, ?, ?, 1)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $data['nome'],
            $data['sigla'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza unidade da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE unidades
                   SET nome = ?, sigla = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['nome'],
            $data['sigla'],
            $id,
            $idLoja
        ]);
    }

    /**
     * Inativa unidade (soft delete).
     */
    public function delete(int $id): bool
    {
        return $this->setAtivo($id, 0);
    }

    /**
     * Reativa unidade.
     */
    public function ativar(int $id): bool
    {
        return $this->setAtivo($id, 1);
    }

    /**
     * Ajusta status ativo/inativo respeitando a loja atual.
     */
    private function setAtivo(int $id, int $ativo): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE unidades
                   SET ativo = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$ativo, $id, $idLoja]);
    }
}
