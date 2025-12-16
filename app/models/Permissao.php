<?php

class Permissao extends Model
{
    /**
     * Retorna as chaves de permissão de um usuário em uma loja.
     * Ex.: ['dashboard_ver', 'contagens_criar', ...]
     */
    public function getPermissoesUsuario(int $idUsuario, int $idLoja): array
    {
        $sql = "
            SELECT p.chave
            FROM usuario_permissoes up
            JOIN permissoes p
              ON p.id = up.id_permissao
            WHERE up.id_usuario = ?
              AND up.id_loja    = ?
            ORDER BY p.chave
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idUsuario, $idLoja]);
        $rows = $stmt->fetchAll();

        return array_column($rows, 'chave');
    }

    /**
     * Lista todas as permissões cadastradas para a loja atual (ou para uma loja específica).
     */
    public function getAllByLoja(?int $idLoja = null): array
    {
        $idLoja = $idLoja ?? idLojaAtual();

        $sql = "
            SELECT *
            FROM permissoes
            WHERE id_loja = ?
            ORDER BY modulo, descricao
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLoja]);

        return $stmt->fetchAll();
    }

    /**
     * Dado um array de CHAVES (strings), retorna um mapa chave => id.
     * Usado para salvar usuario_permissoes.
     */
    public function mapChavesParaIds(array $chaves, int $idLoja): array
    {
        if (empty($chaves)) {
            return [];
        }

        // Monta placeholders (?, ?, ?, ...)
        $placeholders = implode(',', array_fill(0, count($chaves), '?'));

        $params = $chaves;
        array_unshift($params, $idLoja); // primeiro parâmetro é id_loja

        $sql = "
            SELECT id, chave
            FROM permissoes
            WHERE id_loja = ?
              AND chave IN ($placeholders)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['chave']] = (int)$r['id'];
        }

        return $map;
    }

    /**
     * Clona todas as permissões da loja origem para a loja destino.
     *
     * NÃO abre/fecha transação aqui – ela é controlada por quem chama
     * (ex.: LojasController->criar()).
     */
    public function clonarPermissoesBase(int $idLojaOrigem, int $idLojaDestino): void
    {
        if ($idLojaOrigem === $idLojaDestino) {
            return;
        }

        // limpa permissões existentes na loja destino
        $stmtDel = $this->db->prepare("
            DELETE FROM permissoes
            WHERE id_loja = ?
        ");
        $stmtDel->execute([$idLojaDestino]);

        // clona da loja origem para a nova loja
        $stmtIns = $this->db->prepare("
            INSERT INTO permissoes (id_loja, chave, descricao, modulo)
            SELECT ?, chave, descricao, modulo
              FROM permissoes
             WHERE id_loja = ?
        ");
        $stmtIns->execute([$idLojaDestino, $idLojaOrigem]);
    }

    /**
     * Aplica um "perfil base" de permissões a um usuário novo.
     *
     * É chamada em UsuariosController->salvar() quando um usuário é criado
     * e o campo perfil_base for diferente de "nenhum".
     *
     * @param int    $idUsuario  ID do usuário recém-criado
     * @param int    $idLoja     Loja em que o usuário foi criado
     * @param string $perfilBase Identificador do perfil (ex: 'admin', 'gerente', ...)
     */
    public function aplicarPerfilBase(int $idUsuario, int $idLoja, string $perfilBase): void
    {
        // normaliza o nome do perfil vindo do form
        $perfilBase = strtolower(trim($perfilBase));

        /**
         * Perfis válidos hoje:
         *  - admin
         *  - gerente
         *  - estoque
         *  - financeiro
         *
         * As chaves abaixo PRECISAM bater com a coluna `chave`
         * da tabela `permissoes`.
         */
        $perfis = [
            // Admin da loja: praticamente tudo (exceto super admin global)
            'admin' => [
                'cadastros_ver',
                'cadastros_produtos',
                'cadastros_fornecedores',
                'cadastros_categorias',
                'cadastros_tipos_categoria',
                'cadastros_setores',
                'cadastros_unidades',
                'cadastros_semanas',
                'cadastros_parametros',

                'compras_gerenciar',
                'contagens_gerenciar',

                'relatorios_ver',
                'relatorios_cmv',
                'relatorios_diverg',
                'relatorios_consumo_produtos',

                'usuarios_gerenciar',
            ],

            // Gerente: cadastros principais + contagens + compras + relatórios de CMV
            'gerente' => [
                'cadastros_ver',
                'cadastros_produtos',
                'cadastros_fornecedores',
                'cadastros_categorias',
                'cadastros_tipos_categoria',
                'cadastros_setores',
                'cadastros_unidades',
                'cadastros_semanas',

                'compras_gerenciar',
                'contagens_gerenciar',

                'relatorios_ver',
                'relatorios_cmv',
            ],

            // Estoque: foco em produtos, compras e contagens
            'estoque' => [
                'cadastros_ver',
                'cadastros_produtos',
                'cadastros_fornecedores',

                'compras_gerenciar',
                'contagens_gerenciar',
            ],

            // Financeiro: só relatórios
            'financeiro' => [
                'relatorios_ver',
                'relatorios_cmv',
                'relatorios_consumo_produtos',
                'relatorios_diverg',
            ],
        ];

        // Se perfil for "nenhum" ou algo desconhecido, não faz nada
        if (empty($perfis[$perfilBase])) {
            return;
        }

        $chavesPerfil = $perfis[$perfilBase];

        // Converte as chaves em IDs de permissões da tabela `permissoes`
        $mapChaveId = $this->mapChavesParaIds($chavesPerfil, $idLoja);
        if (empty($mapChaveId)) {
            // Nenhuma permissão encontrada pra essas chaves
            return;
        }

        $db = Database::getInstance();

        // Limpa permissões antigas desse usuário na loja
        $stmtDel = $db->prepare("
            DELETE FROM usuario_permissoes
            WHERE id_loja = ? AND id_usuario = ?
        ");
        $stmtDel->execute([$idLoja, $idUsuario]);

        // Insere as permissões do perfil selecionado
        $stmtIns = $db->prepare("
            INSERT INTO usuario_permissoes (id_loja, id_usuario, id_permissao)
            VALUES (?, ?, ?)
        ");

        foreach ($mapChaveId as $idPermissao) {
            $stmtIns->execute([$idLoja, $idUsuario, $idPermissao]);
        }
    }
}
