<?php

class Fornecedor extends Model
{
    /**
     * Retorna todos os fornecedores da loja atual (ativos e inativos).
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM fornecedores
            WHERE id_loja = ?
            ORDER BY nome ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna todos os fornecedores ATIVOS da loja atual.
     */
    public function getAllAtivos(): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM fornecedores
            WHERE id_loja = ?
              AND ativo = 1
            ORDER BY nome ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Busca fornecedor por ID garantindo que é da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM fornecedores
            WHERE id = ?
              AND id_loja = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cadastra fornecedor para a loja atual.
     * Espera em $data: nome, documento, telefone, email.
     */
    public function insert(array $data): int
    {
        $idLoja = idLojaAtual();
        $nome   = trim($data['nome'] ?? '');

        if ($nome === '') {
            throw new InvalidArgumentException('Nome do fornecedor é obrigatório.');
        }

        $sql = "
            INSERT INTO fornecedores (id_loja, nome, documento, telefone, email, ativo)
            VALUES (?, ?, ?, ?, ?, 1)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $nome,
            $data['documento'] ?? null,
            $data['telefone']  ?? null,
            $data['email']     ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza fornecedor da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();
        $nome   = trim($data['nome'] ?? '');

        if ($nome === '') {
            throw new InvalidArgumentException('Nome do fornecedor é obrigatório.');
        }

        $sql = "
            UPDATE fornecedores
               SET nome      = ?,
                   documento = ?,
                   telefone  = ?,
                   email     = ?
             WHERE id = ?
               AND id_loja = ?
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $nome,
            $data['documento'] ?? null,
            $data['telefone']  ?? null,
            $data['email']     ?? null,
            $id,
            $idLoja,
        ]);
    }

    /**
     * Inativa fornecedor (soft delete) – ativo = 0.
     */
    public function delete(int $id): bool
    {
        return $this->setAtivo($id, 0);
    }

    /**
     * Reativa fornecedor – ativo = 1.
     */
    public function ativar(int $id): bool
    {
        return $this->setAtivo($id, 1);
    }

    /**
     * Altera status ativo/inativo com segurança multi-loja.
     */
    private function setAtivo(int $id, int $ativo): bool
    {
        $idLoja = idLojaAtual();

        $sql = "
            UPDATE fornecedores
               SET ativo = ?
             WHERE id = ?
               AND id_loja = ?
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$ativo, $id, $idLoja]);
    }
}
