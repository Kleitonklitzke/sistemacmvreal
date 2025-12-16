<?php

class ProdutosController extends Controller
{
    /**
     * Lista de produtos da loja atual.
     */
    public function listar(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
        $produto  = new Produto();
        $produtos = $produto->getAll(); // Model já filtra por id_loja

        $this->view->render('produtos/lista', [
            'pageTitle' => 'Produtos',
            'produtos'  => $produtos,
        ]);
    }

    /**
     * Formulário para novo produto.
     */
    public function novo(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
        $categoriaModel = new Categoria();
        $setorModel     = new Setor();
        $unidadeModel   = new Unidade();

        $categorias = $categoriaModel->getAll();
        $setores    = $setorModel->getAll();
        $unidades   = $unidadeModel->getAllAtivas();

        $this->view->render('produtos/form', [
            'pageTitle'  => 'Novo Produto',
            'categorias' => $categorias,
            'setores'    => $setores,
            'unidades'   => $unidades,
            'produto'    => null,
        ]);
    }

    /**
     * Formulário para edição de produto existente.
     */
    public function editar(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
		$id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de produto inválido.');
        }

        $produtoModel = new Produto();
        $produto      = $produtoModel->getById($id); // Model já garante id_loja

        if (!$produto) {
            die('Produto não encontrado.');
        }

        $categoriaModel = new Categoria();
        $setorModel     = new Setor();
        $unidadeModel   = new Unidade();

        $categorias = $categoriaModel->getAll();
        $setores    = $setorModel->getAll();
        $unidades   = $unidadeModel->getAllAtivas();

        $this->view->render('produtos/form', [
            'pageTitle'  => 'Editar Produto',
            'categorias' => $categorias,
            'setores'    => $setores,
            'unidades'   => $unidades,
            'produto'    => $produto,
        ]);
    }

    /**
     * Salva um produto (novo ou edição).
     */
    public function salvar(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=produtos&action=listar');
            exit;
        }

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;

        $idCategoria = (int)($_POST['id_categoria'] ?? 0);
        $idSetor     = !empty($_POST['id_setor']) ? (int)$_POST['id_setor'] : null;
        $idUnidade   = !empty($_POST['id_unidade']) ? (int)$_POST['id_unidade'] : null;

        $nome         = trim($_POST['nome']          ?? '');
        $unidadeSigla = trim($_POST['unidade']       ?? '');
        $custoAtual   = (float)str_replace(',', '.', $_POST['custo_atual'] ?? '0');
        $codigoExt    = trim($_POST['codigo_externo'] ?? '');

        if ($nome === '' || $idCategoria <= 0) {
            die('Nome e categoria são obrigatórios.');
        }

        // Se foi selecionada unidade por ID, busca sigla no model
        if ($idUnidade) {
            $unidadeModel = new Unidade();
            $u = $unidadeModel->getById($idUnidade);
            if ($u) {
                $unidadeSigla = $u['nome']; // ou 'sigla' se você tiver esse campo
            }
        }

        $data = [
            'nome'          => $nome,
            'id_categoria'  => $idCategoria,
            'id_setor'      => $idSetor,
            'unidade'       => $unidadeSigla,
            'id_unidade'    => $idUnidade,
            'custo_atual'   => $custoAtual,
            'codigo_externo'=> $codigoExt,
            'ativo'         => isset($_POST['ativo']) ? 1 : 0,
        ];

        $produtoModel = new Produto();

        if ($id === null) {
            // novo
            $produtoModel->insert($data);
        } else {
            // edição – Model já usa idLojaAtual() para garantir loja
            $produtoModel->update($id, $data);
        }

        header('Location: ?page=produtos&action=listar');
        exit;
    }

    /**
     * Desativa um produto (soft delete).
     */
    public function desativar(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
        // requirePermission('produtos_desativar');

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de produto inválido.');
        }

        $produtoModel = new Produto();
        $produtoModel->desativar($id); // implemente no Model se ainda não tiver

        header('Location: ?page=produtos&action=listar');
        exit;
    }

    /**
     * Ativa um produto.
     */
    public function ativar(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
        // requirePermission('produtos_ativar');

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de produto inválido.');
        }

        $produtoModel = new Produto();
        $produtoModel->ativar($id); // implemente no Model se ainda não tiver

        header('Location: ?page=produtos&action=listar');
        exit;
    }

    /**
     * Exclusão definitiva (use com cuidado – normalmente não é usada em produção).
     */
    public function excluir(): void
    {
        requirePermission('cadastros_produtos');
		requireLogin();
        // requirePermission('produtos_excluir');

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de produto inválido.');
        }

        $produtoModel = new Produto();
        $produtoModel->delete($id); // já filtra por loja no Model

        header('Location: ?page=produtos&action=listar');
        exit;
    }
}
