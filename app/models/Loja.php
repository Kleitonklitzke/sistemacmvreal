<?php

class Loja extends Model
{
    /**
     * Lista todas as lojas.
     */
    public function getAll(): array
    {
        $sql = "SELECT * FROM lojas ORDER BY nome";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Busca loja por ID.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lojas WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca loja pelo slug.
     */
    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lojas WHERE slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Verifica se já existe loja com este slug.
     * Se $ignoreId for informado, ignora esse ID (útil no editar).
     */
    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        if ($ignoreId) {
            $sql = "SELECT COUNT(*) FROM lojas WHERE slug = ? AND id <> ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $sql = "SELECT COUNT(*) FROM lojas WHERE slug = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$slug]);
        }

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Insere uma nova loja. Retorna o ID gerado.
     */
    public function insert(array $data): int
    {
        $sql = "
            INSERT INTO lojas (nome, slug, cnpj, cidade, estado, ativo)
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['nome'],
            $data['slug'],
            $data['cnpj']   ?? null,
            $data['cidade'] ?? null,
            $data['estado'] ?? null,
            isset($data['ativo']) ? (int)$data['ativo'] : 1,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza dados da loja.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE lojas
               SET nome   = ?,
                   slug   = ?,
                   cnpj   = ?,
                   cidade = ?,
                   estado = ?,
                   ativo  = ?
             WHERE id = ?
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['nome'],
            $data['slug'],
            $data['cnpj']   ?? null,
            $data['cidade'] ?? null,
            $data['estado'] ?? null,
            isset($data['ativo']) ? (int)$data['ativo'] : 1,
            $id,
        ]);
    }

    /**
     * Exclui a loja (cuidado com FKs – pode falhar se existirem dados ligados).
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM lojas WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Gera um slug "bonitinho" a partir do nome.
     * Ex.: "Labella Pizzaria" => "labella-pizzaria"
     */
    public function gerarSlug(string $nome): string
    {
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $nome);
        if ($slug === false) {
            $slug = $nome;
        }

        $slug = strtolower($slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'loja';
        }

        return $slug;
    }
}
