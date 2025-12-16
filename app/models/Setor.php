<?php

class Setor extends Model
{
    /**
     * Lista todos os setores da loja atual.
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM setores
                WHERE id_loja = ?
                ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Lista apenas setores ativos da loja atual.
     */
    public function getAllAtivos(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM setores
                WHERE id_loja = ?
                  AND ativo = 1
                ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Busca setor pelo ID, garantindo que é da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM setores
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Insere novo setor para a loja atual.
     */
    public function insert(array $data): int
    {
        $idLoja = idLojaAtual();

        $sql = "INSERT INTO setores (id_loja, nome, ativo)
                VALUES (?, ?, 1)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $data['nome']
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza setor da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE setores
                   SET nome = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['nome'],
            $id,
            $idLoja
        ]);
    }

    /**
     * Inativar setor (soft delete).
     */
    public function delete(int $id): bool
    {
        return $this->setAtivo($id, 0);
    }

    /**
     * Reativar setor.
     */
    public function ativar(int $id): bool
    {
        return $this->setAtivo($id, 1);
    }

    /**
     * Ajusta status de ativo/inativo, sempre respeitando a loja atual.
     */
    private function setAtivo(int $id, int $ativo): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE setores
                   SET ativo = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$ativo, $id, $idLoja]);
    }
}
