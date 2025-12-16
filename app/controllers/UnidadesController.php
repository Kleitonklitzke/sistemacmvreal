<?php

class UnidadesController extends Controller
{
    /**
     * Lista todas as unidades da loja atual.
     */
    public function listar(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        $model = new Unidade();
        $unidades = $model->getAll(); // Model já filtra id_loja

        $this->view->render('unidades/lista', [
            'pageTitle' => 'Unidades de Medida',
            'unidades'  => $unidades,
        ]);
    }

    /**
     * Formulário para nova unidade.
     */
    public function novo(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        $this->view->render('unidades/form', [
            'pageTitle' => 'Nova Unidade',
            'unidade'   => null,
        ]);
    }

    /**
     * Formulário para edição de unidade.
     */
    public function editar(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            die('ID da unidade inválido.');
        }

        $model = new Unidade();
        $unidade = $model->getById($id); // já confere loja

        if (!$unidade) {
            die('Unidade não encontrada.');
        }

        $this->view->render('unidades/form', [
            'pageTitle' => 'Editar Unidade',
            'unidade'   => $unidade,
        ]);
    }

    /**
     * Salvar unidade (nova ou edição).
     */
    public function salvar(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=unidades&action=listar');
            exit;
        }

        $id    = $_POST['id'] ?? null;
        $nome  = trim($_POST['nome'] ?? '');
        $sigla = trim($_POST['sigla'] ?? '');
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if ($nome === '' || $sigla === '') {
            die('Nome e sigla são obrigatórios.');
        }

        $data = [
            'nome'  => $nome,
            'sigla' => $sigla,
            'ativo' => $ativo,
        ];

        $model = new Unidade();

        if ($id) {
            $model->update((int)$id, $data);
        } else {
            $model->insert($data);
        }

        header('Location: ?page=unidades&action=listar');
        exit;
    }

    /**
     * Inativar unidade (ativo = 0).
     */
    public function excluir(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            die('ID da unidade inválido.');
        }

        $model = new Unidade();
        $model->delete($id);

        header('Location: ?page=unidades&action=listar');
        exit;
    }

    /**
     * Reativar unidade (ativo = 1).
     */
    public function ativar(): void
    {
        requirePermission('cadastros_unidades');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            die('ID da unidade inválido.');
        }

        $model = new Unidade();
        $model->ativar($id);

        header('Location: ?page=unidades&action=listar');
        exit;
    }
}
