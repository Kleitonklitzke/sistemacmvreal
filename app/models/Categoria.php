<?php

class Categoria extends Model
{
    /**
     * Retorna todas as categorias da loja atual
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                  FROM categorias_produto
                 WHERE id_loja = ?
              ORDER BY nome ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna uma categoria específica da loja atual
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                  FROM categorias_produto
                 WHERE id = ? AND id_loja = ?
                 LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Insere uma nova categoria na loja atual.
     *
     * Espera em $data:
     *  - nome        (string)
     *  - tipo_resumo (int) -> FK para categorias_tipos.id
     */
    public function insert(array $data): int
    {
        $idLoja      = idLojaAtual();
        $nome        = trim($data['nome']        ?? '');
        $tipoResumo  = (int)($data['tipo_resumo'] ?? 0);

        if ($nome === '' || $tipoResumo <= 0) {
            throw new InvalidArgumentException('Nome e tipo_resumo são obrigatórios.');
        }

        $sql = "INSERT INTO categorias_produto (id_loja, nome, tipo_resumo, ativo)
                VALUES (?, ?, ?, 1)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idLoja,
            $nome,
            $tipoResumo,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza categoria garantindo que é da loja atual.
     *
     * Espera em $data:
     *  - nome        (string)
     *  - tipo_resumo (int) -> FK para categorias_tipos.id
     */
    public function update(int $id, array $data): bool
    {
        $idLoja      = idLojaAtual();
        $nome        = trim($data['nome']        ?? '');
        $tipoResumo  = (int)($data['tipo_resumo'] ?? 0);

        if ($nome === '' || $tipoResumo <= 0) {
            throw new InvalidArgumentException('Nome e tipo_resumo são obrigatórios.');
        }

        $sql = "UPDATE categorias_produto
                   SET nome = ?, tipo_resumo = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $nome,
            $tipoResumo,
            $id,
            $idLoja,
        ]);
    }

    /**
     * Inativa categoria (soft delete) – ativo = 0
     */
    public function delete(int $id): bool
    {
        return $this->setAtivo($id, 0);
    }

    /**
     * Reativa categoria – ativo = 1
     */
    public function ativar(int $id): bool
    {
        return $this->setAtivo($id, 1);
    }

    /**
     * Muda o status do campo ativo garantindo segurança multi-loja
     */
    private function setAtivo(int $id, int $ativo): bool
    {
        $idLoja = idLojaAtual();

        $sql = "UPDATE categorias_produto
                   SET ativo = ?
                 WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$ativo, $id, $idLoja]);
    }
}
