<?php

class RelatoriosController extends Controller
{
    /**
     * CMV semanal por tipo de categoria.
     */
    public function cmv_semana(): void
    {
        requirePermission('relatorios_cmv');
		requireLogin();

        $semanaModel = new Semana();
        $tipoModel   = new CategoriaTipo();
        $vendaModel  = new VendaSemanal();
        $relModel    = new RelatorioCmv();

        $semanas = $semanaModel->getAll();
        $tipos   = $tipoModel->getAllAtivos();

        if (empty($semanas) || empty($tipos)) {
            die('É necessário ter semanas e tipos de categoria cadastrados.');
        }

        // Semana selecionada (GET ou POST)
        $idSemana = isset($_GET['id_semana']) ? (int)$_GET['id_semana'] : null;

        // Salvar vendas por tipo (POST)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idSemanaPost = (int)($_POST['id_semana'] ?? 0);
            if ($idSemanaPost <= 0) {
                die('Semana inválida.');
            }

            // Garante que a semana é da loja atual
            $semana = $semanaModel->getById($idSemanaPost);
            if (!$semana) {
                die('Semana inválida para esta loja.');
            }

            $valores = $_POST['valor_venda'] ?? [];

            $valoresPorTipo = [];
            foreach ($valores as $idTipo => $valor) {
                // Deixa a conversão/normalização de valor a cargo do model
                $valoresPorTipo[(int)$idTipo] = $valor;
            }

            $vendaModel->salvarValores($idSemanaPost, $valoresPorTipo);

            header('Location: ?page=relatorios&action=cmv_semana&id_semana=' . $idSemanaPost);
            exit;
        }

        if (!$idSemana) {
            // sugere semana da data de hoje
            $hoje       = date('Y-m-d');
            $semanaHoje = $semanaModel->findByDate($hoje);
            if ($semanaHoje) {
                $idSemana = (int)$semanaHoje['id'];
            } else {
                $idSemana = (int)$semanas[0]['id'];
            }
        }

        // Garante que a semana é da loja atual
        $semanaSelecionada = $semanaModel->getById($idSemana);
        if (!$semanaSelecionada) {
            // se não for válida para a loja, cai pra primeira semana disponível
            $idSemana = (int)$semanas[0]['id'];
        }

        // CMV calculado
        $relatorio = $relModel->getCmvSemana($idSemana);

        // Vendas já lançadas
        $vendasSemana = $vendaModel->getBySemana($idSemana);

        $this->view->render('relatorios/cmv_semana', [
            'pageTitle'    => 'CMV Semanal por Tipo de Categoria',
            'semanas'      => $semanas,
            'tipos'        => $tipos,
            'idSemana'     => $idSemana,
            'relatorio'    => $relatorio,
            'vendasSemana' => $vendasSemana
        ]);
    }

    /**
     * CMV mensal por tipo de categoria.
     */
    public function cmv_mensal(): void
    {
        requirePermission('relatorios_cmv');
		requireLogin();

        $semanaModel    = new Semana();
        $relatorioModel = new RelatorioCmv();

        $semanas = $semanaModel->getAll();
        if (empty($semanas)) {
            die('Cadastre semanas para usar o CMV mensal.');
        }

        // input type="month" vem como YYYY-MM
        $mesSelecionado = $_GET['mes'] ?? null;

        if (!$this->validarMesAno($mesSelecionado)) {
            // padrão: mês atual
            $mesSelecionado = date('Y-m');
        }

        // montar data início e fim do mês
        $dataInicio = date('Y-m-01', strtotime($mesSelecionado . '-01'));
        $dataFim    = date('Y-m-t',  strtotime($mesSelecionado . '-01'));

        $relatorio = $relatorioModel->getCmvPeriodo($dataInicio, $dataFim);

        $this->view->render('relatorios/cmv_mensal', [
            'pageTitle'      => 'CMV Mensal por Tipo de Categoria',
            'mesSelecionado' => $mesSelecionado,
            'dataInicio'     => $dataInicio,
            'dataFim'        => $dataFim,
            'relatorio'      => $relatorio
        ]);
    }

    /**
     * Consumo histórico por produto.
     */
    public function consumo_produtos(): void
    {
        requirePermission('relatorios_cmv');
		requireLogin();

        $setorModel = new Setor();
        $catModel   = new Categoria();
        $tipoModel  = new CategoriaTipo();
        $relConsumo = new RelatorioConsumoProdutos();

        $setores    = $setorModel->getAllAtivos();
        $categorias = $catModel->getAll();
        $tipos      = $tipoModel->getAllAtivos();

        // Filtros de período
        $dataInicio = $_GET['data_inicio'] ?? null;
        $dataFim    = $_GET['data_fim'] ?? null;

        if ($dataInicio && !$this->validarData($dataInicio)) {
            $dataInicio = null;
        }
        if ($dataFim && !$this->validarData($dataFim)) {
            $dataFim = null;
        }

        if (!$dataInicio || !$dataFim) {
            // padrão: últimos 30 dias
            $dataFim    = date('Y-m-d');
            $dataInicio = date('Y-m-d', strtotime('-30 days'));
        }

        // Garante que início <= fim
        if (strtotime($dataInicio) > strtotime($dataFim)) {
            // inverte, se usuário mandou trocado
            [$dataInicio, $dataFim] = [$dataFim, $dataInicio];
        }

        $idSetor     = isset($_GET['id_setor']) ? (int)$_GET['id_setor'] : null;
        $idCategoria = isset($_GET['id_categoria']) ? (int)$_GET['id_categoria'] : null;
        $idTipoCat   = isset($_GET['id_tipo']) ? (int)$_GET['id_tipo'] : null;

        $consumos = $relConsumo->getConsumoProdutos(
            $dataInicio,
            $dataFim,
            $idSetor ?: null,
            $idCategoria ?: null,
            $idTipoCat ?: null
        );

        $this->view->render('relatorios/consumo_produtos', [
            'pageTitle'   => 'Consumo por Produto (Histórico)',
            'setores'     => $setores,
            'categorias'  => $categorias,
            'tipos'       => $tipos,
            'dataInicio'  => $dataInicio,
            'dataFim'     => $dataFim,
            'idSetor'     => $idSetor,
            'idCategoria' => $idCategoria,
            'idTipo'      => $idTipoCat,
            'consumos'    => $consumos
        ]);
    }

    /**
     * Relatório de divergências (perdas/ganhos).
     */
    public function divergencias(): void
    {
        requirePermission('relatorios_cmv');
		requireLogin();

        $semanaModel = new Semana();
        $divModel    = new RelatorioDivergencias();

        $semanas = $semanaModel->getAll();
        if (empty($semanas)) {
            die('Cadastre semanas para usar o relatório de divergências.');
        }

        $idSemana = isset($_GET['id_semana']) ? (int)$_GET['id_semana'] : null;

        if (!$idSemana) {
            // Tenta achar a semana da data de hoje
            $hoje       = date('Y-m-d');
            $semanaHoje = $semanaModel->findByDate($hoje);
            if ($semanaHoje) {
                $idSemana = (int)$semanaHoje['id'];
            } else {
                // Se não encontrar, pega a primeira cadastrada
                $idSemana = (int)$semanas[0]['id'];
            }
        }

        // Garante semana válida para loja atual
        $semanaSelecionada = $semanaModel->getById($idSemana);
        if (!$semanaSelecionada) {
            $idSemana = (int)$semanas[0]['id'];
        }

        $resultado = $divModel->analisarSemana($idSemana);

        $this->view->render('relatorios/divergencias', [
            'pageTitle' => 'Relatório de Divergências (Perdas e Ganhos)',
            'semanas'   => $semanas,
            'idSemana'  => $idSemana,
            'dados'     => $resultado
        ]);
    }

    // ================== HELPERS PRIVADOS ==================

    /**
     * Valida data no formato YYYY-MM-DD.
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

    /**
     * Valida mês/ano no formato YYYY-MM.
     */
    private function validarMesAno(?string $mesAno): bool
    {
        if (!$mesAno) {
            return false;
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $mesAno)) {
            return false;
        }

        [$ano, $mes] = explode('-', $mesAno);
        return checkdate((int)$mes, 1, (int)$ano);
    }
}
