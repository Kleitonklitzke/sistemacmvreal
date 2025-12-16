<?php

class Usuario extends Model
{
	/**
     * Busca usuário pelo login e loja (multi-loja).
     */	
	
	public function findByLoginAndLoja(string $login, int $idLoja): ?array
		{
			$sql = "
				SELECT *
				FROM usuarios
				WHERE login   = ?
				  AND id_loja = ?
				  AND ativo   = 1
				LIMIT 1
			";

			$stmt = $this->db->prepare($sql);
			$stmt->execute([$login, $idLoja]);

			$row = $stmt->fetch();
			return $row ?: null;
		}

    /**
     * Busca super admin pelo login.
     * Usado para login no domínio raiz (painel central).
     */
    public function findSuperByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM usuarios
            WHERE login    = ?
              AND is_super = 1
              AND ativo    = 1
            LIMIT 1
        ");
        $stmt->execute([$login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca usuário por ID (sem filtro de loja).
     * Ideal para uso em telas de super admin.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM usuarios
            WHERE id      = ?
              AND id_loja = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }
	/**
     * Lista usuários da loja atual.
     */
    public function getAllByLoja(): array
    {
        $idLoja = idLojaAtual();

        $sql = "
            SELECT *
            FROM usuarios
            WHERE id_loja = ?
            ORDER BY nome
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }
	
	
    /**
     * Versão segura para uso dentro das lojas:
     * garante que o usuário pertença à loja informada.
     */
    public function getByIdAndLoja(int $id, int $idLoja): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM usuarios
            WHERE id      = ?
              AND id_loja = ?
        ");
        $stmt->execute([$id, $idLoja]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cria um administrador de loja (não super admin).
     * Pode ser usado pelo super admin ao criar uma nova loja.
     *
     * @return int ID do usuário criado
     */
    public function criarAdminLoja(int $idLoja, string $nome, string $login, string $senha): int
    {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO usuarios (id_loja, nome, login, senha_hash, ativo, is_admin, is_super)
            VALUES (?, ?, ?, ?, 1, 1, 0)
        ");
        $stmt->execute([
            $idLoja,
            $nome,
            $login,
            $senhaHash,
        ]);

        return (int)$this->db->lastInsertId();
    }
}
