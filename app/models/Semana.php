<?php

class Semana extends Model
{
    /**
     * Lista todas as semanas da loja atual, ordenadas da mais recente para a mais antiga.
     */
    public function getAll(): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id_loja = ?
                ORDER BY data_inicio DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna uma semana específica da loja atual.
     */
    public function getById(int $id): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id = ? AND id_loja = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retorna a última semana cadastrada (mais recente) da loja atual.
     */
    public function getUltimaSemana(): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id_loja = ?
                ORDER BY data_inicio DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Encontra a semana que contém a data informada (data entre inicio e fim).
     */
    public function findByDate(string $data): ?array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id_loja = ?
                  AND data_inicio <= ?
                  AND data_fim >= ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja, $data, $data]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retorna semanas de um determinado mês de referência (AAAA-MM).
     */
    public function getByMonth(string $mesReferencia): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id_loja = ?
                  AND mes_referencia = ?
                ORDER BY data_inicio";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja, $mesReferencia]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna semanas em um intervalo de datas.
     */
    public function getByInterval(string $dataInicio, string $dataFim): array
    {
        $idLoja = idLojaAtual();

        $sql = "SELECT *
                FROM semanas
                WHERE id_loja = ?
                  AND data_inicio BETWEEN ? AND ?
                ORDER BY data_inicio";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja, $dataInicio, $dataFim]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Cria uma nova semana para a loja atual.
     *
     * Espera em $data:
     *  - data_inicio (Y-m-d)
     *  - data_fim    (Y-m-d)
     *  - descricao   (opcional)
     */
    public function insert(array $data): int
    {
        $idLoja      = idLojaAtual();
        $dataInicio  = $data['data_inicio'] ?? null;
        $dataFim     = $data['data_fim'] ?? null;
        $descricao   = $data['descricao'] ?? null;

        if (!$dataInicio || !$dataFim) {
            throw new InvalidArgumentException('Datas de início e fim são obrigatórias.');
        }

        // Gera mes_referencia a partir da data_inicio (AAAA-MM)
        $mesReferencia = substr($dataInicio, 0, 7);

        // Se descrição não informada, gera automática
        if ($descricao === null || $descricao === '') {
            $descricao = $this->gerarDescricaoAutomatico($dataInicio, $dataFim);
        }

        $sql = "INSERT INTO semanas (data_inicio, data_fim, mes_referencia, descricao, id_loja)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dataInicio, $dataFim, $mesReferencia, $descricao, $idLoja]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza semana existente da loja atual.
     */
    public function update(int $id, array $data): bool
    {
        $idLoja      = idLojaAtual();
        $dataInicio  = $data['data_inicio'] ?? null;
        $dataFim     = $data['data_fim'] ?? null;
        $descricao   = $data['descricao'] ?? null;

        if (!$dataInicio || !$dataFim) {
            throw new InvalidArgumentException('Datas de início e fim são obrigatórias.');
        }

        $mesReferencia = substr($dataInicio, 0, 7);

        if ($descricao === null || $descricao === '') {
            $descricao = $this->gerarDescricaoAutomatico($dataInicio, $dataFim);
        }

        $sql = "UPDATE semanas
                SET data_inicio = ?, data_fim = ?, mes_referencia = ?, descricao = ?
                WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$dataInicio, $dataFim, $mesReferencia, $descricao, $id, $idLoja]);
    }

    /**
     * Exclui uma semana da loja atual.
     * (FKs estão com ON DELETE CASCADE nas tabelas de compras, etc.)
     */
    public function delete(int $id): bool
    {
        $idLoja = idLojaAtual();

        $sql = "DELETE FROM semanas
                WHERE id = ? AND id_loja = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $idLoja]);
    }

    /**
     * Gera descrição padrão: "Semana dd/mm/yyyy a dd/mm/yyyy"
     */
    private function gerarDescricaoAutomatico(string $dataInicio, string $dataFim): string
    {
        $ini = date('d/m/Y', strtotime($dataInicio));
        $fim = date('d/m/Y', strtotime($dataFim));

        return "Semana {$ini} a {$fim}";
    }
}
