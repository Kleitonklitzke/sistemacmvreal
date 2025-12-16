<?php

class CategoriaTipo extends Model
{
    /**
     * Lista todos os tipos de categoria da loja atual (ativos ou não).
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                  FROM categorias_tipos
                 WHERE id_loja = ?
              ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Lista apenas tipos ATIVOS da loja atual.
     */
    public function getAllAtivos(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                  FROM categorias_tipos
                 WHERE id_loja = ?
                   AND ativo  = 1
              ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Busca tipo de categoria pelo ID garantindo que pertence à loja correta.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                  FROM categorias_tipos
                 WHERE id = ? AND id_loja = ?
                 LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Cria um novo tipo de categoria para a loja atual.
     */
    public function insert(array $data): int
    {
        $idLoja = idLojaAtual();
        $nome   = trim($data['nome'] ?? '');

        if ($nome === '') {
            throw new InvalidArgumentException('Nome do tipo de categoria é obrigatório.');
        }

        $sql = "INSERT INTO categorias_tipos (nome, ativo, id_loja)
                VALUES (?, 1, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$nome, $idLoja]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza um tipo de categoria da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();
        $nome   = trim($data['nome'] ?? '');

        if ($nome === '') {
            throw new InvalidArgumentException('Nome do tipo de categoria é obrigatório.');
        }

        $sql = "UPDATE categorias_tipos
                   SET nome = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$nome, $id, $idLoja]);
    }

    /**
     * Inativa um tipo (soft delete).
     */
    public function delete(int $id): bool
    {
        return $this->setAtivo($id, 0);
    }

    /**
     * Reativa um tipo.
     */
    public function ativar(int $id): bool
    {
        return $this->setAtivo($id, 1);
    }

    /**
     * Alterar status ativo/inativo com segurança multi-loja.
     */
    private function setAtivo(int $id, int $ativo): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE categorias_tipos
                   SET ativo = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$ativo, $id, $idLoja]);
    }
}
