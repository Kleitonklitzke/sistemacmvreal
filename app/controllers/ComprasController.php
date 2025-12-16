<?php

class ComprasController extends Controller
{
    /**
     * Lista compras da loja atual, opcionalmente filtradas por semana.
     * GET opcional: ?id_semana=XX
     */
    public function listar(): void
    {
        requirePermission('compras_gerenciar');
		requireLogin();
        $idSemana = isset($_GET['id_semana']) && $_GET['id_semana'] !== ''
            ? (int)$_GET['id_semana']
            : null;

        $compraModel = new Compra();
        $semanaModel = new Semana();

        $compras = $compraModel->getAll($idSemana);
        $semanas = $semanaModel->getAll();

        $this->view->render('compras/lista', [
            'pageTitle' => 'Compras',
            'compras'   => $compras,
            'semanas'   => $semanas,
            'idSemana'  => $idSemana,
        ]);
    }

    /**
     * Formulário de nova compra.
     */
    public function novo(): void
    {
        requirePermission('compras_gerenciar');
		requireLogin();

        $semanaModel     = new Semana();
        $fornecedorModel = new Fornecedor();
        $produtoModel    = new Produto();

        $semanas      = $semanaModel->getAll();
        $fornecedores = $fornecedorModel->getAllAtivos();
        $produtos     = $produtoModel->getAll(); // assume que já filtra por loja

        $this->view->render('compras/form', [
            'pageTitle'    => 'Nova Compra',
            'compra'       => null,
            'itens'        => [],
            'semanas'      => $semanas,
            'fornecedores' => $fornecedores,
            'produtos'     => $produtos,
        ]);
    }

    /**
     * Formulário de edição de compra existente.
     */
    public function editar(): void
    {
        requirePermission('compras_gerenciar');
		requireLogin();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de compra inválido.');
        }

        $compraModel     = new Compra();
        $semanaModel     = new Semana();
        $fornecedorModel = new Fornecedor();
        $produtoModel    = new Produto();

        $compra = $compraModel->getById($id);
        if (!$compra) {
            die('Compra não encontrada.');
        }

        $itens        = $compraModel->getItens($id);
        $semanas      = $semanaModel->getAll();
        $fornecedores = $fornecedorModel->getAllAtivos();
        $produtos     = $produtoModel->getAll();

        $this->view->render('compras/form', [
            'pageTitle'    => 'Editar Compra',
            'compra'       => $compra,
            'itens'        => $itens,
            'semanas'      => $semanas,
            'fornecedores' => $fornecedores,
            'produtos'     => $produtos,
        ]);
    }

    /**
     * Salva compra (nova ou edição), incluindo itens.
     *
     * Espera no POST:
     *  - id (opcional)
     *  - id_semana
     *  - id_fornecedor
     *  - data
     *  - observacao
     *  - itens[][id_produto]
     *  - itens[][quantidade]
     *  - itens[][custo_total]
     */
    public function salvar(): void
    {
        requirePermission('compras_gerenciar');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=compras&action=listar');
            exit;
        }

        $idCompra     = $_POST['id'] ?? null;
        $idSemana     = (int)($_POST['id_semana'] ?? 0);
        $idFornecedor = (int)($_POST['id_fornecedor'] ?? 0);
        $data         = trim($_POST['data'] ?? '');
        $observacao   = trim($_POST['observacao'] ?? '');

        if ($idSemana <= 0 || $data === '') {
            die('Semana e data da compra são obrigatórias.');
        }

        // Validação de data simples (YYYY-MM-DD)
        if (!$this->validarData($data)) {
            die('Data da compra inválida.');
        }

        $semanaModel     = new Semana();
        $fornecedorModel = new Fornecedor();
        $compraModel     = new Compra();

        // Garante que a semana pertence à loja atual
        $semana = $semanaModel->getById($idSemana);
        if (!$semana) {
            die('Semana inválida para esta loja.');
        }

        // ⚠️ NOVO: valida se a data da compra está dentro do intervalo da semana
        $dataCompraTs = strtotime($data);
        $inicioSemanaTs = strtotime($semana['data_inicio']);
        $fimSemanaTs    = strtotime($semana['data_fim']);

        if ($dataCompraTs < $inicioSemanaTs || $dataCompraTs > $fimSemanaTs) {
            $ini = date('d/m/Y', $inicioSemanaTs);
            $fim = date('d/m/Y', $fimSemanaTs);
            die("A data da compra precisa estar dentro da semana selecionada ({$ini} a {$fim}).");
        }

        // Fornecedor é opcional, mas se informado, precisa existir e pertencer à loja
        $fornecedorNome = '';
        if ($idFornecedor > 0) {
            $fornecedor = $fornecedorModel->getById($idFornecedor);
            if (!$fornecedor) {
                die('Fornecedor inválido para esta loja.');
            }
            $fornecedorNome = $fornecedor['nome'] ?? '';
        }

        $cabecalho = [
            'id_semana'       => $idSemana,
            'id_fornecedor'   => $idFornecedor > 0 ? $idFornecedor : null,
            'data'            => $data,
            'fornecedor_nome' => $fornecedorNome,
            'observacao'      => $observacao,
        ];

        // 1) Salva cabeçalho
        if ($idCompra) {
            $idCompra = (int)$idCompra;

            $compra = $compraModel->getById($idCompra);
            if (!$compra) {
                die('Compra não encontrada para edição.');
            }

            $compraModel->updateCabecalho($idCompra, $cabecalho);
            // Limpa itens antigos para regravar
            $compraModel->limparItens($idCompra);
        } else {
            $idCompra = $compraModel->insertCabecalho($cabecalho);
        }

        // 2) Salva itens
        $itens = $_POST['itens'] ?? [];

        if (is_array($itens)) {
            $produtoModel = new Produto();

            foreach ($itens as $item) {
                $idProduto   = isset($item['id_produto']) ? (int)$item['id_produto'] : 0;
                $quantidade  = isset($item['quantidade']) ? (float)str_replace(',', '.', $item['quantidade']) : 0.0;
                $custoTotal  = isset($item['custo_total']) ? (float)str_replace(',', '.', $item['custo_total']) : 0.0;

                if ($idProduto <= 0 || $quantidade <= 0 || $custoTotal <= 0) {
                    continue; // ignora linhas incompletas
                }

                // Segurança extra: garante que o produto é da loja atual
                $produto = $produtoModel->getById($idProduto);
                if (!$produto) {
                    continue; // ignora produtos inválidos / de outra loja
                }

                $compraModel->inserirItem($idCompra, $idProduto, $quantidade, $custoTotal);
            }
        }

        header('Location: ?page=compras&action=listar');
        exit;
    }

    /**
     * Exclui uma compra (cabeçalho + itens).
     */
    public function excluir(): void
    {
        requirePermission('compras_gerenciar');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de compra inválido.');
        }

        $compraModel = new Compra();
        $compra      = $compraModel->getById($id);

        if (!$compra) {
            die('Compra não encontrada.');
        }

        // Se o banco não tiver ON DELETE CASCADE nos itens, poderíamos limpar itens explicitamente:
        // $compraModel->limparItens($id);

        $compraModel->delete($id);

        header('Location: ?page=compras&action=listar');
        exit;
    }

    /**
     * Helper para validar data YYYY-MM-DD.
     */
    private function validarData(string $data): bool
    {
        $partes = explode('-', $data);
        if (count($partes) !== 3) {
            return false;
        }

        [$ano, $mes, $dia] = $partes;
        return checkdate((int)$mes, (int)$dia, (int)$ano);
    }
}
