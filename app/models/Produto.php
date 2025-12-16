<?php

class Produto extends Model
{
    /**
     * Lista todos os produtos da loja atual
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT 
                p.*,
                c.nome  AS categoria,
                s.nome  AS setor_nome,
                u.sigla AS unidade_sigla
            FROM produtos p
            JOIN categorias_produto c ON c.id = p.id_categoria AND c.id_loja = p.id_loja
            LEFT JOIN setores   s ON s.id = p.id_setor AND s.id_loja = p.id_loja
            LEFT JOIN unidades  u ON u.id = p.id_unidade AND u.id_loja = p.id_loja
            WHERE p.id_loja = ?
            ORDER BY p.nome ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Busca produto por ID, garantindo que seja da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM produtos
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Insere produto novo.
     */
    public function insert(array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "
            INSERT INTO produtos 
                (id_loja, nome, id_categoria, id_setor, unidade, id_unidade, custo_atual, codigo_externo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $idLoja,
            $data['nome'],
            $data['id_categoria'],
            $data['id_setor'],
            $data['unidade'],      // sigla
            $data['id_unidade'],
            $data['custo_atual'],
            $data['codigo_externo']
        ]);
    }

    /**
     * Atualiza produto da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja = idLojaAtual();

        $sql = "
            UPDATE produtos 
               SET nome = ?, id_categoria = ?, id_setor = ?, unidade = ?, id_unidade = ?, 
                   custo_atual = ?, codigo_externo = ?
             WHERE id = ? AND id_loja = ?
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['nome'],
            $data['id_categoria'],
            $data['id_setor'],
            $data['unidade'],
            $data['id_unidade'],
            $data['custo_atual'],
            $data['codigo_externo'],
            $id,
            $idLoja
        ]);
    }

    /**
     * Exclusão segura (somente da loja atual).
     */
    public function delete(int $id): bool
    {
        $idLoja = idLojaAtual();

        $sql = "DELETE FROM produtos WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $idLoja]);
    }
}
