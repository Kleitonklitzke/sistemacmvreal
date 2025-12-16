<?php

/**
 * Retorna o usuário logado (array) ou null se não houver.
 */
function usuarioLogado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/**
 * Verifica se há usuário logado.
 */
function usuarioEstaLogado(): bool
{
    return !empty($_SESSION['usuario']);
}

/**
 * Exige que o usuário esteja logado.
 */
function requireLogin(): void
{
    if (!usuarioEstaLogado()) {
        header('Location: ?page=auth&action=login');
        exit;
    }
}

/**
 * Verifica se o usuário logado é super admin global.
 *
 * Campo na tabela `usuarios`:
 *   - is_super TINYINT(1), 1 = super admin, 0 = usuário comum
 */
function isSuperUser(): bool
{
    $u = usuarioLogado();
    return !empty($u['is_super']);
}

/**
 * ID de loja selecionada pelo super admin no painel.
 *
 * Quando o super admin escolhe uma loja no painel de lojas,
 * gravamos em $_SESSION['loja_selecionada_id'].
 */
function lojaSelecionadaPeloSuper(): ?int
{
    if (!isSuperUser()) {
        return null;
    }

    if (empty($_SESSION['loja_selecionada_id'])) {
        return null;
    }

    return (int)$_SESSION['loja_selecionada_id'];
}

/**
 * Carrega permissões do usuário no banco e joga em sessão (cache simples).
 *
 * IMPORTANTE:
 *  - O model Permissao deve ter o método:
 *      getPermissoesUsuario(int $idUsuario, int $idLoja): array
 *    retornando um array de *chaves* de permissão (ex: ['dashboard_ver', 'contagens_criar'])
 */
function carregarPermissoesUsuario(int $idUsuario, int $idLoja): array
{
    $permModel = new Permissao();
    $perms = $permModel->getPermissoesUsuario($idUsuario, $idLoja);

    // atualiza sessão para evitar consultas repetidas
    if (!empty($_SESSION['usuario']) && (int)$_SESSION['usuario']['id'] === $idUsuario) {
        $_SESSION['usuario']['permissoes'] = $perms;
    }

    return $perms;
}

/**
 * Verifica se o usuário possui uma determinada permissão.
 *
 * Regras:
 *   - Se não estiver logado, retorna false.
 *   - Super admin (is_super = 1) ou admin (is_admin = 1) SEMPRE têm todas as permissões.
 *   - Usuário comum: usa array $_SESSION['usuario']['permissoes'].
 *     Se estiver vazio, carrega do banco (lazy load).
 */
function hasPermission(string $chave): bool
{
    if (empty($_SESSION['usuario'])) {
        return false;
    }

    $user = $_SESSION['usuario'];

    // super user e admin sempre têm acesso
    if (!empty($user['is_super']) || !empty($user['is_admin'])) {
        return true;
    }

    $idUsuario = (int)$user['id'];
    $idLoja    = idLojaAtual();

    // Se já tiver cache em sessão, usa
    if (!empty($user['permissoes']) && is_array($user['permissoes'])) {
        return in_array($chave, $user['permissoes'], true);
    }

    // Senão, recarrega do banco
    $perms = carregarPermissoesUsuario($idUsuario, $idLoja);

    return in_array($chave, $perms, true);
}

/**
 * Exige uma permissão específica.
 *
 * Exemplo de uso num controller:
 *   requirePermission('produtos_editar');
 */
function requirePermission(string $chave): void
{
    if (!hasPermission($chave)) {
        http_response_code(403);
        die('Acesso negado: permissão insuficiente.');
    }
}

/**
 * Retorna o id_loja atual do contexto.
 *
 * Regras:
 *  1) Se já estiver em $_SESSION['id_loja_atual'], usa.
 *  2) Se vier ?id_loja=... na URL (numérico), usa e grava na sessão.
 *  3) Se vier ?loja=slug na URL, busca a loja pelo slug, usa e grava na sessão.
 *  4) Se nada disso, tenta detectar pelo subdomínio (produção).
 *  5) Se ainda assim não tiver, fallback para loja 1.
 */
function idLojaAtual(): int
{
    // 1) Se já tivermos decidido a loja nesta sessão, usa
    if (!empty($_SESSION['id_loja_atual'])) {
        return (int)$_SESSION['id_loja_atual'];
    }

    // 2) Forçar por ID via URL (?id_loja=2) – ÚTIL EM DESENVOLVIMENTO
    if (isset($_GET['id_loja']) && ctype_digit((string)$_GET['id_loja'])) {
        $id = (int)$_GET['id_loja'];
        if ($id > 0) {
            $_SESSION['id_loja_atual'] = $id;
            return $id;
        }
    }

    // 3) Forçar por SLUG via URL (?loja=labella ou ?loja=kleiton)
    if (!empty($_GET['loja'])) {
        $slug = preg_replace('/[^a-z0-9\-]/i', '', (string)$_GET['loja']);
        if ($slug !== '') {
            $lojaModel = new Loja();
            $loja      = $lojaModel->getBySlug($slug);
            if ($loja) {
                $id = (int)$loja['id'];
                $_SESSION['id_loja_atual'] = $id;
                return $id;
            }
        }
    }

    // 4) Tentativa padrão: detectar pelo subdomínio (produção)
    $id = 0;
    if (function_exists('detectarLojaPeloSubdominio')) {
        $id = (int)detectarLojaPeloSubdominio();
    }

    // 5) Fallback: loja 1
    if ($id <= 0) {
        $id = 1;
    }

    $_SESSION['id_loja_atual'] = $id;
    return $id;
}
