<?php

class LojasController extends Controller
{
    /**
     * Garante que só super admin acesse essas ações.
     */
    private function requerSuperAdmin(): void
    {
        if (!isSuperUser()) {
            die('Acesso negado.');
        }
    }

    public function listar(): void
    {
        $this->requerSuperAdmin();

        $model = new Loja();
        $lojas = $model->getAll();

        // Mensagem de criação de admins (cliente + interno)
        $flashAdmin = $_SESSION['flash_admin_criado'] ?? null;
        unset($_SESSION['flash_admin_criado']);

        $this->view->render('lojas/listar', [
            'pageTitle'  => 'Lojas cadastradas',
            'lojas'      => $lojas,
            'flashAdmin' => $flashAdmin,
        ]);
    }

	public function criar(): void
	{
		$this->requerSuperAdmin();

		$erros = [];
		$dados = [
			'nome'        => '',
			'slug'        => '',
			'cnpj'        => '',
			'cidade'      => '',
			'estado'      => '',
			'ativo'       => 1,
			'criar_admin' => 1,
			'admin_nome'  => '',
			'admin_login' => '',
		];

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {

			$dados['nome']        = trim($_POST['nome']        ?? '');
			$dados['slug']        = trim($_POST['slug']        ?? '');
			$dados['cnpj']        = trim($_POST['cnpj']        ?? '');
			$dados['cidade']      = trim($_POST['cidade']      ?? '');
			$dados['estado']      = strtoupper(trim($_POST['estado'] ?? ''));
			$dados['ativo']       = isset($_POST['ativo']) ? 1 : 0;
			$dados['criar_admin'] = 1; // agora é obrigatório criar admin
			$dados['admin_nome']  = trim($_POST['admin_nome']  ?? '');
			$dados['admin_login'] = trim($_POST['admin_login'] ?? '');
			$admin_senha          = trim($_POST['admin_senha'] ?? '');
			$admin_senha2         = trim($_POST['admin_senha2'] ?? '');

			$lojaModel = new Loja();

			if ($dados['nome'] === '') {
				$erros[] = 'Nome da loja é obrigatório.';
			}

			// Slug: se não vier, gera a partir do nome
			if ($dados['slug'] === '' && $dados['nome'] !== '') {
				$dados['slug'] = $lojaModel->gerarSlug($dados['nome']);
			}

			if ($dados['slug'] === '') {
				$erros[] = 'Slug é obrigatório.';
			} elseif ($lojaModel->slugExists($dados['slug'], null)) {
				$erros[] = 'Já existe uma loja com este slug.';
			}

			// Admin inicial (agora obrigatório)
			if ($dados['admin_nome'] === '') {
				$erros[] = 'Nome do usuário administrador é obrigatório.';
			}
			if ($dados['admin_login'] === '') {
				$erros[] = 'Login do usuário administrador é obrigatório.';
			}
			if ($admin_senha === '' || $admin_senha2 === '') {
				$erros[] = 'Senha e confirmação do administrador são obrigatórias.';
			} elseif ($admin_senha !== $admin_senha2) {
				$erros[] = 'Confirmação da senha do administrador não confere.';
			}

			if (empty($erros)) {
				$db = Database::getInstance();

				try {
					if (!$db->inTransaction()) {
						$db->beginTransaction();
					}

					// 1) Cria a loja
					$idLoja = $lojaModel->insert($dados);

					// 2) Clona permissões da loja modelo (id=1) para a nova loja
					$permModel = new Permissao();
					$permModel->clonarPermissoesBase(1, $idLoja);

					// 3) Cria usuário ADMIN da loja
					$stmtCheck = $db->prepare("
						SELECT COUNT(*)
						  FROM usuarios
						 WHERE id_loja = ?
						   AND login   = ?
					");
					$stmtCheck->execute([$idLoja, $dados['admin_login']]);
					$existe = (int)$stmtCheck->fetchColumn();

					if ($existe > 0) {
						throw new RuntimeException('Já existe usuário com esse login nesta loja.');
					}

					$senhaHashAdmin = password_hash($admin_senha, PASSWORD_BCRYPT);

					$stmtAdmin = $db->prepare("
						INSERT INTO usuarios (
							id_loja, nome, login, senha_hash, ativo, is_admin, is_super
						)
						VALUES (?, ?, ?, ?, 1, 1, 0)
					");
					$stmtAdmin->execute([
						$idLoja,
						$dados['admin_nome'],
						$dados['admin_login'],
						$senhaHashAdmin,
					]);

					$idUsuarioAdmin = (int)$db->lastInsertId();

					// aplica perfil base "admin" para o usuário admin
					$permModel->aplicarPerfilBase($idUsuarioAdmin, $idLoja, 'admin');

					// 4) Cria usuário INTERNO CMVReal (super) para essa loja
					$loginInterno = 'cmv_' . preg_replace('/[^a-z0-9]/', '', strtolower($dados['slug']));
					$senhaInterno = $this->gerarSenhaAleatoria(10);
					$senhaHashInt = password_hash($senhaInterno, PASSWORD_BCRYPT);

					// garante login único na loja
					$stmtCheckInt = $db->prepare("
						SELECT COUNT(*)
						  FROM usuarios
						 WHERE id_loja = ?
						   AND login   = ?
					");
					$stmtCheckInt->execute([$idLoja, $loginInterno]);
					$existeInt = (int)$stmtCheckInt->fetchColumn();

					if ($existeInt > 0) {
						// se já existir, só não cria outro e não mostra no flash
						$loginInterno = null;
						$senhaInterno = null;
					} else {
						$stmtInt = $db->prepare("
							INSERT INTO usuarios (
								id_loja, nome, login, senha_hash, ativo, is_admin, is_super
							)
							VALUES (?, ?, ?, ?, 1, 1, 1)
						");
						$stmtInt->execute([
							$idLoja,
							'Usuário interno CMVReal',
							$loginInterno,
							$senhaHashInt,
						]);
					}

					// 5) grava flash para mostrar na lista
					$_SESSION['flash_loja_criada'] = [
						'loja_nome'     => $dados['nome'],
						'admin_login'   => $dados['admin_login'],
						'admin_senha'   => $admin_senha,
						'interno_login' => $loginInterno,
						'interno_senha' => $senhaInterno,
					];

					$db->commit();

					header('Location: ?page=lojas&action=listar');
					exit;

				} catch (Throwable $e) {
					if ($db->inTransaction()) {
						$db->rollBack();
					}
					$erros[] = 'Erro ao criar loja: ' . $e->getMessage();
				}
			}
		}

		$this->view->render('lojas/criar', [
			'pageTitle' => 'Criar nova loja',
			'loja'      => $dados,
			'erros'     => $erros,
		]);
	}

    public function editar(): void
    {
        $this->requerSuperAdmin();

        if (!isset($_GET['id'])) {
            die('ID de loja não informado.');
        }

        $id    = (int) $_GET['id'];
        $model = new Loja();
        $loja  = $model->getById($id);

        if (!$loja) {
            die('Loja não encontrada.');
        }

        // (edição de loja sem mexer em usuários)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dados = [
                'nome'   => trim($_POST['nome']   ?? ''),
                'slug'   => trim($_POST['slug']   ?? ''),
                'cnpj'   => trim($_POST['cnpj']   ?? ''),
                'cidade' => trim($_POST['cidade'] ?? ''),
                'estado' => strtoupper(trim($_POST['estado'] ?? '')),
                'ativo'  => isset($_POST['ativo']) ? 1 : 0,
            ];

            $model->update($id, $dados);

            header('Location: ?page=lojas&action=listar');
            exit;
        }

        $this->view->render('lojas/editar', [
            'pageTitle' => 'Editar loja',
            'loja'      => $loja,
        ]);
    }

    public function excluir(): void
    {
        $this->requerSuperAdmin();

        if (!isset($_GET['id'])) {
            die('ID de loja não informado.');
        }

        $id    = (int) $_GET['id'];
        $model = new Loja();
        $model->delete($id);

        header('Location: ?page=lojas&action=listar');
        exit;
    }

	/**
	 * Gera uma senha aleatória simples com letras e números.
	 */
	private function gerarSenhaAleatoria(int $tamanho = 8): string
	{
		$chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHIJKMNOPQRSTUVWXYZ23456789';
		$len   = strlen($chars);
		$out   = '';

		for ($i = 0; $i < $tamanho; $i++) {
			$out .= $chars[random_int(0, $len - 1)];
		}

		return $out;
	}


}
