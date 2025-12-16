	<?php

class CategoriaTiposController extends Controller
{
    public function listar(): void
    {
        requirePermission('cadastros_tipos_categoria');
		$model = new CategoriaTipo();
        $tipos = $model->getAll();

        $this->view->render('categoria_tipos/lista', [
            'pageTitle' => 'Tipos de Categoria',
            'tipos' => $tipos
        ]);
    }

    public function novo(): void
    {
        requirePermission('cadastros_tipos_categoria');
		$this->view->render('categoria_tipos/form', [
            'pageTitle' => 'Novo Tipo de Categoria',
            'tipo' => null
        ]);
    }

    public function editar(): void
    {
        requirePermission('cadastros_tipos_categoria');
		$id = (int)($_GET['id'] ?? 0);

        $model = new CategoriaTipo();
        $tipo = $model->getById($id);

        if (!$tipo) {
            die('Tipo não encontrado.');
        }

        $this->view->render('categoria_tipos/form', [
            'pageTitle' => 'Editar Tipo de Categoria',
            'tipo' => $tipo
        ]);
    }

    public function salvar(): void
    {
       	requirePermission('cadastros_tipos_categoria');
		$id = $_POST['id'] ?? null;
        $nome = trim($_POST['nome'] ?? '');

        if ($nome === '') {
            die('Nome é obrigatório.');
        }

        $model = new CategoriaTipo();

        if ($id) {
            $model->update((int)$id, ['nome' => $nome]);
        } else {
            $model->insert(['nome' => $nome]);
        }

        header('Location: ?page=categoria_tipos&action=listar');
        exit;
    }

 	public function excluir(): void
	{
		requirePermission('cadastros_tipos_categoria');
		$id = (int)($_GET['id'] ?? 0);

		$model = new CategoriaTipo();
		$model->delete($id); // inativar

		header('Location: ?page=categoria_tipos&action=listar');
		exit;
	}

	public function ativar(): void
	{
		requirePermission('cadastros_tipos_categoria');
		$id = (int)($_GET['id'] ?? 0);

		$model = new CategoriaTipo();
		$model->ativar($id);

		header('Location: ?page=categoria_tipos&action=listar');
		exit;
	}

}
