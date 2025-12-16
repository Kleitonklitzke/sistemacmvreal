<?php

class FornecedoresController extends Controller
{
    /**
     * Lista fornecedores da loja atual.
     */
    public function listar(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();	

        $model        = new Fornecedor();
        $fornecedores = $model->getAll();

        $this->view->render('fornecedores/lista', [
            'pageTitle'    => 'Fornecedores',
            'fornecedores' => $fornecedores,
        ]);
    }

    /**
     * Formulário para novo fornecedor (usado caso você crie um menu depois).
     */
    public function novo(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();
        $this->view->render('fornecedores/form', [
            'pageTitle'  => 'Novo Fornecedor',
            'fornecedor' => null,
        ]);
    }

    /**
     * Formulário para edição de fornecedor.
     */
    public function editar(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de fornecedor inválido.');
        }

        $model      = new Fornecedor();
        $fornecedor = $model->getById($id);

        if (!$fornecedor) {
            die('Fornecedor não encontrado.');
        }

        $this->view->render('fornecedores/form', [
            'pageTitle'  => 'Editar Fornecedor',
            'fornecedor' => $fornecedor,
        ]);
    }

    /**
     * Salvar fornecedor (novo ou edição) — fluxo normal de formulário.
     */
    public function salvar(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=fornecedores&action=listar');
            exit;
        }

        $id        = $_POST['id'] ?? null;
        $nome      = trim($_POST['nome'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $telefone  = trim($_POST['telefone'] ?? '');
        $email     = trim($_POST['email'] ?? '');

        if ($nome === '') {
            die('Nome do fornecedor é obrigatório.');
        }

        $data = [
            'nome'      => $nome,
            'documento' => $documento,
            'telefone'  => $telefone,
            'email'     => $email,
        ];

        $model = new Fornecedor();

        if ($id) {
            $model->update((int)$id, $data);
        } else {
            $model->insert($data);
        }

        header('Location: ?page=fornecedores&action=listar');
        exit;
    }

    /**
     * Salvar fornecedor via AJAX (usado pelo modal na tela de compras).
     * Retorna JSON.
     */
    public function salvarAjax(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método inválido.']);
            return;
        }

        $nome      = trim($_POST['nome'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $telefone  = trim($_POST['telefone'] ?? '');
        $email     = trim($_POST['email'] ?? '');

        if ($nome === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Nome do fornecedor é obrigatório.']);
            return;
        }

        $data = [
            'nome'      => $nome,
            'documento' => $documento,
            'telefone'  => $telefone,
            'email'     => $email,
        ];

        $model = new Fornecedor();

        try {
            $id       = $model->insert($data);
            $forn     = $model->getById($id);
            $response = [
                'id'        => $id,
                'nome'      => $forn['nome'] ?? $nome,
                'documento' => $forn['documento'] ?? $documento,
                'telefone'  => $forn['telefone'] ?? $telefone,
                'email'     => $forn['email'] ?? $email,
            ];

            echo json_encode($response);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao salvar fornecedor.']);
        }
    }

    /**
     * Inativar fornecedor (ativo = 0).
     */
    public function excluir(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de fornecedor inválido.');
        }

        $model      = new Fornecedor();
        $fornecedor = $model->getById($id);

        if (!$fornecedor) {
            die('Fornecedor não encontrado.');
        }

        $model->delete($id);

        header('Location: ?page=fornecedores&action=listar');
        exit;
    }

    /**
     * Reativar fornecedor (ativo = 1).
     */
    public function ativar(): void
    {
        requirePermission('cadastros_fornecedores');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de fornecedor inválido.');
        }

        $model      = new Fornecedor();
        $fornecedor = $model->getById($id);

        if (!$fornecedor) {
            die('Fornecedor não encontrado.');
        }

        $model->ativar($id);

        header('Location: ?page=fornecedores&action=listar');
        exit;
    }
}
