<?php

class ContagensController extends Controller
{
    /**
     * Lista contagens por semana e setor.
     */
	public function listar(): void
	{
		requireLogin();
		requirePermission('contagens_gerenciar');

		$semanaModel   = new Semana();
		$setorModel    = new Setor();
		$contagemModel = new Contagem();

		$semanas = $semanaModel->getAll();
		$setores = $setorModel->getAllAtivos();

		// 0 = "Todas" (sem filtro)
		$idSemanaSelecionada = isset($_GET['id_semana']) ? (int)$_GET['id_semana'] : 0;
		$idSetorSelecionado  = isset($_GET['id_setor'])  ? (int)$_GET['id_setor']  : 0;

		// Para o model, usamos null quando for "todas"
		$idSemanaFiltro = $idSemanaSelecionada > 0 ? $idSemanaSelecionada : null;
		$idSetorFiltro  = $idSetorSelecionado  > 0 ? $idSetorSelecionado  : null;

		$contagens = $contagemModel->getAll($idSemanaFiltro, $idSetorFiltro);

		$this->view->render('contagens/lista', [
			'pageTitle' => 'Contagens de Estoque',
			'semanas'   => $semanas,
			'setores'   => $setores,
			// estes são os que a view usa para marcar o <select>
			'idSemana'  => $idSemanaSelecionada,
			'idSetor'   => $idSetorSelecionado,
			'contagens' => $contagens,
		]);
}

    /**
     * Nova contagem (carrega produtos do setor com saldo anterior sugerido).
     */
    public function nova(): void
    {
        requirePermission('contagens_gerenciar');
		requireLogin();

        $semanaModel   = new Semana();
        $setorModel    = new Setor();
        $contagemModel = new Contagem();

        $semanas = $semanaModel->getAll();
        $setores = $setorModel->getAllAtivos();

        $idSemana = isset($_GET['id_semana']) ? (int)$_GET['id_semana'] : null;
        $idSetor  = isset($_GET['id_setor'])  ? (int)$_GET['id_setor']  : null;

        // Sugestões padrão
        if (!$idSemana && !empty($semanas)) {
            $hoje       = date('Y-m-d');
            $semanaHoje = $semanaModel->findByDate($hoje);
            if ($semanaHoje) {
                $idSemana = (int)$semanaHoje['id'];
            } else {
                $idSemana = (int)$semanas[0]['id'];
            }
        }

        if (!$idSetor && !empty($setores)) {
            $idSetor = (int)$setores[0]['id'];
        }

        if (!$idSemana || !$idSetor) {
            die('É necessário ter semanas e setores cadastrados para fazer contagem.');
        }

        // Garante que a semana é da loja atual
        $semanaEscolhida = $semanaModel->getById($idSemana);
        if (!$semanaEscolhida) {
            die('Semana inválida para esta loja.');
        }

        $dataInicioSemana = $semanaEscolhida['data_inicio'];

        // Buscar produtos do setor da LOJA ATUAL (antes estava sem id_loja)
        $db     = Database::getInstance();
        $idLoja = idLojaAtual();

        $stmt = $db->prepare("
            SELECT *
            FROM produtos
            WHERE id_loja = ?
              AND id_setor = ?
            ORDER BY nome
        ");
        $stmt->execute([$idLoja, $idSetor]);
        $produtos = $stmt->fetchAll();

        $itens = [];
        foreach ($produtos as $p) {
            $saldoAnterior = $contagemModel->getSaldoAnteriorProduto(
                (int)$p['id'],
                $idSetor,
                $dataInicioSemana
            );

            $itens[] = [
                'id_produto'     => $p['id'],
                'produto_nome'   => $p['nome'],
                'unidade'        => $p['unidade'] ?? '',
                'saldo_anterior' => $saldoAnterior,
                'saldo_final'    => $saldoAnterior, // sugestão: igual anterior
            ];
        }

        $this->view->render('contagens/form', [
            'pageTitle' => 'Nova Contagem',
            'contagem'  => null,
            'semanas'   => $semanas,
            'setores'   => $setores,
            'idSemana'  => $idSemana,
            'idSetor'   => $idSetor,
            'itens'     => $itens,
            'resumo'    => []   // sem resumo em nova contagem
        ]);
    }

    /**
     * Editar contagem existente.
     */
    public function editar(): void
    {
        requirePermission('contagens_gerenciar');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de contagem inválido.');
        }

        $semanaModel   = new Semana();
        $setorModel    = new Setor();
        $contagemModel = new Contagem();

        $contagem = $contagemModel->getById($id);
        if (!$contagem) {
            die('Contagem não encontrada.');
        }

        $semanas = $semanaModel->getAll();
        $setores = $setorModel->getAllAtivos();
        $itens   = $contagemModel->getItens($id);
        $resumo  = $contagemModel->getResumoProdutos($id);

        $this->view->render('contagens/form', [
            'pageTitle' => 'Editar Contagem',
            'contagem'  => $contagem,
            'semanas'   => $semanas,
            'setores'   => $setores,
            'idSemana'  => $contagem['id_semana'],
            'idSetor'   => $contagem['id_setor'],
            'itens'     => $itens,
            'resumo'    => $resumo
        ]);
    }

    /**
     * Salvar contagem (nova ou edição).
     */
    public function salvar(): void
    {
        requirePermission('contagens_gerenciar');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=contagens&action=listar');
            exit;
        }

        $idContagem = $_POST['id'] ?? null;
        $idSemana   = (int)($_POST['id_semana'] ?? 0);
        $idSetor    = (int)($_POST['id_setor'] ?? 0);
        $data       = trim($_POST['data'] ?? '');
        $obs        = $_POST['observacao'] ?? '';
        $status     = $_POST['status'] ?? 'aberta';

        if (!$idSemana || !$idSetor) {
            die('Semana e setor são obrigatórios.');
        }

        // Se não vier data, padrão é hoje
        if ($data === '') {
            $data = date('Y-m-d');
        }

        if (!$this->validarData($data)) {
            die('Data da contagem inválida.');
        }

        // Garante que a semana pertence à loja atual e valida a data dentro do intervalo
        $semanaModel = new Semana();
        $semana      = $semanaModel->getById($idSemana);
        if (!$semana) {
            die('Semana inválida para esta loja.');
        }

        $dataContagemTs = strtotime($data);
        $inicioSemanaTs = strtotime($semana['data_inicio']);
        $fimSemanaTs    = strtotime($semana['data_fim']);

        if ($dataContagemTs < $inicioSemanaTs || $dataContagemTs > $fimSemanaTs) {
            $ini = date('d/m/Y', $inicioSemanaTs);
            $fim = date('d/m/Y', $fimSemanaTs);
            die("A data da contagem precisa estar dentro da semana selecionada ({$ini} a {$fim}).");
        }

        $contagemModel = new Contagem();

        $cabecalho = [
            'id_semana'  => $idSemana,
            'id_setor'   => $idSetor,
            'data'       => $data,
            'observacao' => $obs,
            'status'     => $status
        ];

        $idsProdutos    = $_POST['id_produto']      ?? [];
        $saldosAnterior = $_POST['saldo_anterior']  ?? [];
        $saldosFinal    = $_POST['saldo_final']     ?? [];

        if (empty($idsProdutos)) {
            die('Nenhum produto para contagem.');
        }

        if ($idContagem) {
            $contagemModel->updateCabecalho((int)$idContagem, $cabecalho);
            $contagemModel->limparItens((int)$idContagem);
            $id = (int)$idContagem;
        } else {
            $id = $contagemModel->insertCabecalho($cabecalho);
        }

        foreach ($idsProdutos as $idx => $idProduto) {
            $idProduto      = (int)$idProduto;
            $saldoAnt       = (float)str_replace(',', '.', $saldosAnterior[$idx] ?? 0);
            $saldoFinalProd = (float)str_replace(',', '.', $saldosFinal[$idx] ?? 0);

            // Se não tem nada mesmo, ignora
            if ($idProduto && ($saldoAnt != 0 || $saldoFinalProd != 0)) {
                $contagemModel->inserirItem($id, $idProduto, $saldoAnt, $saldoFinalProd);
            }
        }

        header('Location: ?page=contagens&action=listar&id_semana=' . $idSemana . '&id_setor=' . $idSetor);
        exit;
    }

    /**
     * Excluir contagem.
     */
    public function excluir(): void
    {
        requirePermission('contagens_gerenciar');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de contagem inválido.');
        }

        $contagemModel = new Contagem();
        $contagem      = $contagemModel->getById($id);

        if ($contagem) {
            $contagemModel->delete($id);

            $url  = '?page=contagens&action=listar';
            $url .= '&id_semana=' . $contagem['id_semana'];
            $url .= '&id_setor='  . $contagem['id_setor'];
        } else {
            $url = '?page=contagens&action=listar';
        }

        header('Location: ' . $url);
        exit;
    }

    /**
     * Fechar contagem (mudar status).
     */
    public function fechar(): void
    {
        requirePermission('contagens_gerenciar');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID de contagem inválido.');
        }

        $contagemModel = new Contagem();
        $contagem      = $contagemModel->getById($id);

        if (!$contagem) {
            die('Contagem não encontrada.');
        }

        $contagemModel->alterarStatus($id, 'fechada');

        $url  = '?page=contagens&action=listar';
        $url .= '&id_semana=' . $contagem['id_semana'];
        $url .= '&id_setor='  . $contagem['id_setor'];

        header('Location: ' . $url);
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
