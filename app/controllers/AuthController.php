<?php

class AuthController extends Controller
{
    /**
     * Tela de login + processamento do formulário.
     * - Em GET: exibe o formulário.
     * - Em POST: valida login/senha e cria a sessão do usuário.
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $senha = trim($_POST['senha'] ?? '');

            $erro = null;

            if ($login === '' || $senha === '') {
                $erro = 'Informe login e senha.';
            } else {
                // Loja atual (subdomínio / sessão / fallback)
                $idLoja       = idLojaAtual();
                $usuarioModel = new Usuario();
                $permModel    = new Permissao();

                // Busca usuário pelo login + loja
                $user = $usuarioModel->findByLoginAndLoja($login, $idLoja);

                if ($user && $user['ativo']) {
                    // Verifica senha aceitando bcrypt OU MD5
                    if ($this->verificarSenha($senha, $user['senha_hash'])) {
                        // Carrega permissões do usuário nessa loja
                        $permissoes = $permModel->getPermissoesUsuario((int)$user['id'], $idLoja);

                        // Monta sessão do usuário
                        $_SESSION['usuario'] = [
                            'id'         => (int)$user['id'],
                            'nome'       => $user['nome'],
                            'login'      => $user['login'],
                            'id_loja'    => (int)$user['id_loja'],
                            'is_admin'   => (bool)$user['is_admin'],
                            'is_super'   => !empty($user['is_super']),
                            'permissoes' => $permissoes,
                        ];

                        // Mantém em sincronia com helper idLojaAtual()
                        $_SESSION['id_loja_atual'] = (int)$user['id_loja'];

                        header('Location: ?page=dashboard&action=index');
                        exit;
                    } else {
                        $erro = 'Login ou senha inválidos.';
                    }
                } else {
                    $erro = 'Login ou senha inválidos.';
                }
            }

            // Se chegou aqui, houve erro
            $this->view->render('auth/login', [
                'pageTitle' => 'Login',
                'erro'      => $erro,
            ]);
            return;
        }

        // GET: apenas exibe a tela de login
        $this->view->render('auth/login', [
            'pageTitle' => 'Login',
        ]);
    }

    /**
     * Logout:
     * - limpa a sessão do usuário
     * - destrói a sessão
     * - redireciona para a tela de login
     */
    public function logout(): void
    {
        // Limpa dados específicos do usuário
        unset($_SESSION['usuario']);
        unset($_SESSION['id_loja_atual']);
        unset($_SESSION['loja_selecionada_id']);

        // Destroi a sessão inteira
        session_destroy();

        // Na próxima requisição, o config.php vai dar session_start() de novo
        header('Location: ?page=auth&action=login');
        exit;
    }

    /**
     * Verifica senha aceitando:
     *  - bcrypt (hash iniciando com $2y$ / $2b$ / $2a$)
     *  - md5 (32 caracteres hexadecimais)
     */
    private function verificarSenha(string $senhaDigitada, string $hashBanco): bool
    {
        $hashBanco = trim($hashBanco);

        // 1) Bcrypt
        if (str_starts_with($hashBanco, '$2y$')
            || str_starts_with($hashBanco, '$2b$')
            || str_starts_with($hashBanco, '$2a$')) {
            return password_verify($senhaDigitada, $hashBanco);
        }

        // 2) MD5 (32 caracteres hexadecimais)
        if (strlen($hashBanco) === 32 && ctype_xdigit($hashBanco)) {
            return md5($senhaDigitada) === $hashBanco;
        }

        // 3) Formato desconhecido
        return false;
    }
}
