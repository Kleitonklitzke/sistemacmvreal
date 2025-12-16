<?php

class CategoriasController extends Controller
{
    public function listar(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        $model = new Categoria();
        $categorias = $model->getAll();

        $this->view->render('categorias/lista', [
            'pageTitle'  => 'Categorias de Produtos',
            'categorias' => $categorias,
        ]);
    }

    public function novo(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        $tipoModel = new CategoriaTipo();
        $tipos = $tipoModel->getAllAtivos();

        $this->view->render('categorias/form', [
            'pageTitle' => 'Nova Categoria',
            'categoria' => null,
            'tipos'     => $tipos,
        ]);
    }

    public function editar(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de categoria inválido.');
        }

        $model     = new Categoria();
        $categoria = $model->getById($id);

        if (!$categoria) {
            die('Categoria não encontrada.');
        }

        $tipoModel = new CategoriaTipo();
        $tipos = $tipoModel->getAllAtivos();

        $this->view->render('categorias/form', [
            'pageTitle' => 'Editar Categoria',
            'categoria' => $categoria,
            'tipos'     => $tipos,
        ]);
    }

    public function salvar(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=categorias&action=listar');
            exit;
        }

        $id     = $_POST['id'] ?? null;
        $nome   = trim($_POST['nome'] ?? '');
        $tipoId = (int)($_POST['tipo_resumo'] ?? 0);

        if ($nome === '' || $tipoId <= 0) {
            die('Nome e tipo são obrigatórios.');
        }

        $data = [
            'nome'        => $nome,
            'tipo_resumo' => $tipoId,
        ];

        $model = new Categoria();

        if ($id) {
            $model->update((int)$id, $data);
        } else {
            $model->insert($data);
        }

        header('Location: ?page=categorias&action=listar');
        exit;
    }

    public function excluir(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de categoria inválido.');
        }

        $model = new Categoria();
        $model->delete($id);

        header('Location: ?page=categorias&action=listar');
        exit;
    }

    public function ativar(): void
    {
        requirePermission('cadastros_categorias');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de categoria inválido.');
        }

        $model = new Categoria();
        $model->ativar($id);

        header('Location: ?page=categorias&action=listar');
        exit;
    	}
}
