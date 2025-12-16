<?php

class UsuariosController extends Controller
{
    /**
     * Garante que apenas quem pode gerenciar usuários (permissão ou super admin)
     * consiga acessar as ações deste controller.
     */
    private function exigePermissaoGerenciar(): void
    {
        if (!hasPermission('usuarios_gerenciar') && !isSuperUser()) {
            die('Você não tem permissão para gerenciar usuários.');
        }
    }

    /**
     * Lista usuários da LOJA atual.
     */
	public function listar(): void
	{
		$this->exigePermissaoGerenciar();

		$db     = Database::getInstance();
		$idLoja = idLojaAtual();

		$sql = "
			SELECT
				id,
				id_loja,
				nome,
				login,
				ativo,
				is_admin,
				is_super,
				criado_em
			FROM usuarios
			WHERE id_loja = ?
		";

		$params = [$idLoja];

		// Se NÃO for super admin logado, esconde usuários is_super = 1 (internos / sistema)
		if (!isSuperUser()) {
			$sql .= " AND is_super = 0";
		}

		$sql .= " ORDER BY nome";

		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$usuarios = $stmt->fetchAll() ?: [];

		$this->view->render('usuarios/lista', [
			'pageTitle' => 'Usuários da Loja',
			'usuarios'  => $usuarios
		]);
	}


    /**
     * Formulário de novo usuário.
     */
    public function novo(): void
    {
        $this->exigePermissaoGerenciar();

        $this->view->render('usuarios/form', [
            'pageTitle'   => 'Novo Usuário',
            'usuario'     => null,
            'erros'       => [],
            'perfil_base' => 'nenhum'
        ]);
    }

    /**
     * Formulário de edição de usuário.
     */
    public function editar(): void
    {
        $this->exigePermissaoGerenciar();

        $id     = (int)($_GET['id'] ?? 0);
        $db     = Database::getInstance();
        $idLoja = idLojaAtual();

        $sql = "
            SELECT
                id,
                id_loja,
                nome,
                login,
                ativo,
                is_admin,
                is_super
            FROM usuarios
            WHERE id = ? AND id_loja = ?
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$id, $idLoja]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            die('Usuário não encontrado para esta loja.');
        }

        $this->view->render('usuarios/form', [
            'pageTitle'   => 'Editar Usuário',
            'usuario'     => $usuario,
            'erros'       => [],
            'perfil_base' => 'nenhum'   // não usado em edição
        ]);
    }

    /**
     * Salva (insere/atualiza) usuário da LOJA atual.
     */
	public function salvar(): void
	{
		$this->exigePermissaoGerenciar();

		$db     = Database::getInstance();
		$idLoja = idLojaAtual();

		$id         = isset($_POST['id']) ? (int)$_POST['id'] : null;
		$nome       = trim($_POST['nome']  ?? '');
		$login      = trim($_POST['login'] ?? '');
		$senha      = $_POST['senha']  ?? '';
		$senha2     = $_POST['senha2'] ?? '';
		$isAdmin    = isset($_POST['is_admin']) ? 1 : 0;
		$ativo      = isset($_POST['ativo']) ? 1 : 0;
		$perfilBase = trim($_POST['perfil_base'] ?? 'nenhum'); // << AQUI

		$erros = [];

		if ($nome === '') {
			$erros[] = 'Nome é obrigatório.';
		}
		if ($login === '') {
			$erros[] = 'Login é obrigatório.';
		}

		// Senha obrigatória apenas em novo usuário
		if (!$id && $senha === '') {
			$erros[] = 'Senha é obrigatória para novo usuário.';
		}

		if ($senha !== '' && $senha !== $senha2) {
			$erros[] = 'Confirmação de senha não confere.';
		}

		// Verifica se já existe login igual na mesma loja
		if ($login !== '') {
			if ($id) {
				$sql = "SELECT COUNT(*) FROM usuarios WHERE id_loja = ? AND login = ? AND id <> ?";
				$stmt = $db->prepare($sql);
				$stmt->execute([$idLoja, $login, $id]);
			} else {
				$sql = "SELECT COUNT(*) FROM usuarios WHERE id_loja = ? AND login = ?";
				$stmt = $db->prepare($sql);
				$stmt->execute([$idLoja, $login]);
			}

			$jaExiste = (int)$stmt->fetchColumn();
			if ($jaExiste > 0) {
				$erros[] = 'Já existe um usuário com este login nesta loja.';
			}
		}

		if (!empty($erros)) {
			// Reexibe formulário com erros
			$usuario = $id ? [
				'id'       => $id,
				'id_loja'  => $idLoja,
				'nome'     => $nome,
				'login'    => $login,
				'ativo'    => $ativo,
				'is_admin' => $isAdmin,
			] : null;

			$this->view->render('usuarios/form', [
				'pageTitle'   => $id ? 'Editar Usuário' : 'Novo Usuário',
				'usuario'     => $usuario,
				'erros'       => $erros,
				'perfil_base' => $perfilBase
			]);
			return;
		}

		// INSERT ou UPDATE
		if ($id) {
			// Confere se pertence à loja atual
			$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ? AND id_loja = ?");
			$stmt->execute([$id, $idLoja]);
			$usuario = $stmt->fetch();
			if (!$usuario) {
				die('Usuário não encontrado para esta loja.');
			}

			if ($senha !== '') {
				$senhaHash = password_hash($senha, PASSWORD_BCRYPT);
				$sql = "
					UPDATE usuarios
					   SET nome = ?, login = ?, senha_hash = ?, ativo = ?, is_admin = ?
					 WHERE id = ? AND id_loja = ?
				";
				$params = [$nome, $login, $senhaHash, $ativo, $isAdmin, $id, $idLoja];
			} else {
				$sql = "
					UPDATE usuarios
					   SET nome = ?, login = ?, ativo = ?, is_admin = ?
					 WHERE id = ? AND id_loja = ?
				";
				$params = [$nome, $login, $ativo, $isAdmin, $id, $idLoja];
			}

			$stmt = $db->prepare($sql);
			$stmt->execute($params);

			// Se o usuário editado for o mesmo que está logado, atualiza dados na sessão
			if (!empty($_SESSION['usuario']) && (int)$_SESSION['usuario']['id'] === $id) {
				$_SESSION['usuario']['nome']     = $nome;
				$_SESSION['usuario']['login']    = $login;
				$_SESSION['usuario']['ativo']    = $ativo;
				$_SESSION['usuario']['is_admin'] = (bool)$isAdmin;
			}

		} else {
			// Novo usuário sempre criado para a loja atual e não-super
			$senhaHash = password_hash($senha, PASSWORD_BCRYPT);

			$sql = "
				INSERT INTO usuarios (id_loja, nome, login, senha_hash, ativo, is_admin, is_super)
				VALUES (?, ?, ?, ?, ?, ?, 0)
			";

			$stmt = $db->prepare($sql);
			$stmt->execute([
				$idLoja,
				$nome,
				$login,
				$senhaHash,
				$ativo,
				$isAdmin
			]);

			$id = (int)$db->lastInsertId();
		}

		// >>> AQUI: aplica o perfil base SEMPRE que vier algo diferente de "nenhum"
		if ($id && $perfilBase !== '' && $perfilBase !== 'nenhum') {
			$permModel = new Permissao();
			$permModel->aplicarPerfilBase($id, $idLoja, $perfilBase);
		}

		header('Location: ?page=usuarios&action=listar');
		exit;
	}


    /**
     * Ativa/desativa usuário (toggle campo "ativo").
     */
    public function toggleAtivo(): void
    {
        $this->exigePermissaoGerenciar();

        $id     = (int)($_GET['id'] ?? 0);
        $db     = Database::getInstance();
        $idLoja = idLojaAtual();

        $sql = "SELECT id, ativo FROM usuarios WHERE id = ? AND id_loja = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id, $idLoja]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            die('Usuário não encontrado para esta loja.');
        }

        $novoAtivo = $usuario['ativo'] ? 0 : 1;

        $sql = "UPDATE usuarios SET ativo = ? WHERE id = ? AND id_loja = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$novoAtivo, $id, $idLoja]);

        header('Location: ?page=usuarios&action=listar');
        exit;
    }

    /**
     * Tela de permissões de um usuário.
     */
    public function permissoes(): void
    {
        $this->exigePermissaoGerenciar();

        $idUsuario = (int)($_GET['id'] ?? 0);
        $db        = Database::getInstance();
        $idLoja    = idLojaAtual();

        // Usuário da loja atual
        $stmt = $db->prepare("
            SELECT id, id_loja, nome, login, ativo, is_admin, is_super
            FROM usuarios
            WHERE id = ? AND id_loja = ?
            LIMIT 1
        ");
        $stmt->execute([$idUsuario, $idLoja]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            die('Usuário não encontrado para esta loja.');
        }

        // Todas as permissões da loja
        $stmt = $db->prepare("
            SELECT id, chave, descricao, modulo
            FROM permissoes
            WHERE id_loja = ?
            ORDER BY modulo, descricao
        ");
        $stmt->execute([$idLoja]);
        $permissoes = $stmt->fetchAll() ?: [];

        // Permissões já vinculadas ao usuário
        $stmt = $db->prepare("
            SELECT id_permissao
            FROM usuario_permissoes
            WHERE id_loja = ? AND id_usuario = ?
        ");
        $stmt->execute([$idLoja, $idUsuario]);
        $rowsUserPerm = $stmt->fetchAll() ?: [];
        $userPerms = array_map('intval', array_column($rowsUserPerm, 'id_permissao'));

        $this->view->render('usuarios/permissoes', [
            'pageTitle'  => 'Permissões do Usuário',
            'usuario'    => $usuario,
            'permissoes' => $permissoes,
            'userPerms'  => $userPerms
        ]);
    }

    /**
     * Salva permissões (AJAX) de um usuário da loja atual.
     */
    public function salvarPermissoesAjax(): void
    {
        if (!hasPermission('usuarios_gerenciar') && !isSuperUser()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Sem permissão.']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Método inválido.']);
            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        $db        = Database::getInstance();
        $idLoja    = idLojaAtual();
        $idUsuario = (int)($_POST['id_usuario'] ?? 0);
        $idsPerm   = $_POST['permissoes'] ?? [];

        if (!is_array($idsPerm)) {
            $idsPerm = [];
        }

        // Confere se usuário é da loja atual
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE id = ? AND id_loja = ? LIMIT 1");
        $stmt->execute([$idUsuario, $idLoja]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Usuário não encontrado para esta loja.']);
            return;
        }

        try {
            $db->beginTransaction();

            // Remove permissões antigas
            $stmtDel = $db->prepare("
                DELETE FROM usuario_permissoes
                WHERE id_loja = ? AND id_usuario = ?
            ");
            $stmtDel->execute([$idLoja, $idUsuario]);

            // Insere novas
            if (!empty($idsPerm)) {
                $stmtIns = $db->prepare("
                    INSERT INTO usuario_permissoes (id_loja, id_usuario, id_permissao)
                    VALUES (?, ?, ?)
                ");

                foreach ($idsPerm as $idPerm) {
                    $idPerm = (int)$idPerm;
                    if ($idPerm <= 0) {
                        continue;
                    }
                    $stmtIns->execute([$idLoja, $idUsuario, $idPerm]);
                }
            }

            $db->commit();

            // Se o usuário alterado for o mesmo que está logado,
            // recarrega as permissões na sessão para valer imediatamente
            if (!empty($_SESSION['usuario'])
                && (int)$_SESSION['usuario']['id'] === $idUsuario
                && (int)$_SESSION['usuario']['id_loja'] === $idLoja) {

                $_SESSION['usuario']['permissoes'] = carregarPermissoesUsuario($idUsuario, $idLoja);
            }

            echo json_encode(['success' => true]);

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao salvar permissões.']);
        }
    }
}