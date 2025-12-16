<?php

class SetoresController extends Controller
{
    /**
     * Lista todos os setores da loja atual.
     */
    public function listar(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        $model   = new Setor();
        $setores = $model->getAll(); // já filtra por id_loja

        $this->view->render('setores/lista', [
            'pageTitle' => 'Setores de Estoque',
            'setores'   => $setores,
        ]);
    }

    /**
     * Formulário para criação de novo setor.
     */
    public function novo(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        $this->view->render('setores/form', [
            'pageTitle' => 'Novo Setor',
            'setor'     => null,
        ]);
    }

    /**
     * Formulário para edição de setor existente.
     */
    public function editar(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de setor inválido.');
        }

        $model = new Setor();
        $setor = $model->getById($id); // garante id_loja = loja atual

        if (!$setor) {
            die('Setor não encontrado.');
        }

        $this->view->render('setores/form', [
            'pageTitle' => 'Editar Setor',
            'setor'     => $setor,
        ]);
    }

    /**
     * Salvar setor (novo ou edição).
     */
    public function salvar(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=setores&action=listar');
            exit;
        }

        $id   = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
        $nome = trim($_POST['nome'] ?? '');

        if ($nome === '') {
            die('Nome do setor é obrigatório.');
        }

        $data = [
            'nome' => $nome,
        ];

        $model = new Setor();

        if ($id === null) {
            // Criação
            $model->insert($data);
        } else {
            // Edição — Model já verifica id_loja internamente
            $model->update($id, $data);
        }

        header('Location: ?page=setores&action=listar');
        exit;
    }

    /**
     * Soft delete (inativar) setor.
     * Usa Setor::delete($id) que já faz setAtivo($id, 0).
     */
    public function excluir(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de setor inválido.');
        }

        $model = new Setor();
        $model->delete($id); // soft delete (ativo = 0)

        header('Location: ?page=setores&action=listar');
        exit;
    }

    /**
     * Reativar setor (ativo = 1).
     */
    public function ativar(): void
    {
        requirePermission('cadastros_setores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de setor inválido.');
        }

        $model = new Setor();
        $model->ativar($id); // setAtivo($id, 1)

        header('Location: ?page=setores&action=listar');
        exit;
    }
}
