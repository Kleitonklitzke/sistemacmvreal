<?php

class DashboardController extends Controller
{
    public function index(): void
    {
        $semanaModel    = new Semana();
        $relatorioCmv   = new RelatorioCmv();
        $paramModel     = new Parametro();
        $metaTipoModel  = new ParametroCmvTipo();
        $tipoModel      = new CategoriaTipo();
        $divModel       = new RelatorioDivergencias();

        // ðŸ”¹ Busca todas as semanas da loja
        $semanas = $semanaModel->getAll();

        // ðŸ”¹ Se nÃ£o houver nenhuma semana, manda para a tela de semanas
        if (empty($semanas)) {
            header('Location: ' . BASE_URL . '/index.php?page=semanas&action=listar');
            exit;
        }

        // Semana selecionada
        $idSemana = isset($_GET['id_semana']) ? (int)$_GET['id_semana'] : null;
        if (!$idSemana) {
            $hoje       = date('Y-m-d');
            $semanaHoje = $semanaModel->findByDate($hoje);
            if ($semanaHoje) {
                $idSemana = (int)$semanaHoje['id'];
            } else {
                $idSemana = (int)$semanas[0]['id'];
            }
        }

        // CMV da semana atual
        $relSemana  = $relatorioCmv->getCmvSemana($idSemana);
        $totaisSem  = $relSemana['totais'] ?? ['custo_consumo' => 0, 'venda' => 0, 'cmv_percent' => null];
        $cmvSemana  = $totaisSem['cmv_percent'];
        $vendaSemana= $totaisSem['venda'];
        $custoSemana= $totaisSem['custo_consumo'];

        // CMV do mÃªs atual
        $mesAtual   = date('Y-m');
        $dataIniMes = date('Y-m-01');
        $dataFimMes = date('Y-m-t');
        $relMes     = $relatorioCmv->getCmvPeriodo($dataIniMes, $dataFimMes);
        $totaisMes  = $relMes['totais'] ?? ['custo_consumo' => 0, 'venda' => 0, 'cmv_percent' => null];
        $cmvMensal  = $totaisMes['cmv_percent'];
        $totalVendasMes = $totaisMes['venda'];

        // Metas
        $metaGeralStr = $paramModel->get('cmv_meta_geral', '0');
        $metaGeral    = (float)$metaGeralStr;
		$metasPorTipo = $metaTipoModel->getMetas();
        $tiposAtivos  = $tipoModel->getAllAtivos();
		// Diferença da meta (semana e mês) em pontos percentuais
		$diffCmvSemana = (!is_null($cmvSemana) && $metaGeral > 0)
			? $cmvSemana - $metaGeral
			: null;

		$diffCmvMensal = (!is_null($cmvMensal) && $metaGeral > 0)
			? $cmvMensal - $metaGeral
			: null;

		$diffCmvSemana = (!is_null($cmvSemana) && $metaGeral > 0)
			? $cmvSemana - $metaGeral
			: null;

		$diffCmvMensal = (!is_null($cmvMensal) && $metaGeral > 0)
			? $cmvMensal - $metaGeral
			: null;
        // CMV por tipo na semana selecionada (para tabela)
        $linhasSemana      = $relSemana['tipos'] ?? [];
        $resultadoPorTipo  = [];
        foreach ($linhasSemana as $linha) {
            $resultadoPorTipo[$linha['id_tipo']] = $linha;
        }

        $linhasTabela = [];
        foreach ($tiposAtivos as $t) {
            $idTipo = (int)$t['id'];
            $nome   = $t['nome'];

            $dados = $resultadoPorTipo[$idTipo] ?? null;

            $custo    = $dados['custo_consumo'] ?? 0;
            $venda    = $dados['valor_venda']   ?? 0;
            $cmv      = $dados['cmv_percent']   ?? null;
            $metaTipo = $metasPorTipo[$idTipo]  ?? null;
            $diff     = (!is_null($cmv) && !is_null($metaTipo))
                        ? $cmv - $metaTipo
                        : null;

            $linhasTabela[] = [
                'id_tipo'       => $idTipo,
                'tipo_nome'     => $nome,
                'custo_consumo' => $custo,
                'valor_venda'   => $venda,
                'cmv_percent'   => $cmv,
                'meta_percent'  => $metaTipo,
                'diff_percent'  => $diff,
            ];
        }

        // Perdas no mÃªs
        $perdasMes    = $divModel->perdasNoMes($mesAtual);
        $limitePerdas = (float)$paramModel->get('limite_alerta_perdas', '0');
        $alertaPerdas = ($limitePerdas > 0 && $perdasMes > $limitePerdas);

        // Top 5 produtos com maiores perdas no mÃªs
        $topPerdas = $divModel->topPerdasNoMes($mesAtual, 5);

        // Histórico CMV últimas 8 semanas para gráfico
		// Queremos do mais antigo -> mais recente (esquerda ? direita)
		$labelsSemanas = [];
		$valoresCmv    = [];

		if (!empty($semanas)) {
			// $semanas provavelmente vem em ordem DESC (mais recente primeiro).
			// Vamos inverter para ficar cronológico:
			$semanasOrdenadas = array_reverse($semanas);

			// Pega só as 8 últimas, mantendo a ordem cronológica
			$semanasHistorico = array_slice(
				$semanasOrdenadas,
				max(0, count($semanasOrdenadas) - 8)
			);

			foreach ($semanasHistorico as $s) {
				$rel = $relatorioCmv->getCmvSemana((int)$s['id']);
				$tot = $rel['totais'] ?? ['cmv_percent' => null];

				$labelsSemanas[] = date('d/m', strtotime($s['data_inicio']));
				$valoresCmv[]    = $tot['cmv_percent'];
			}
		}


        $this->view->render('dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'semanas'        => $semanas,
            'idSemana'       => $idSemana,

            'totaisSem'      => $totaisSem,
            'cmvSemana'      => $cmvSemana,
            'vendaSemana'    => $vendaSemana,
            'custoSemana'    => $custoSemana,

            'totaisMes'      => $totaisMes,
            'cmvMensal'      => $cmvMensal,
            'totalVendasMes' => $totalVendasMes,

            'metaGeral'      => $metaGeral,
            'linhas'         => $linhasTabela,
			'diffCmvSemana'   => $diffCmvSemana,
			'diffCmvMensal'   => $diffCmvMensal,

            'perdasMes'      => $perdasMes,
            'limitePerdas'   => $limitePerdas,
            'alertaPerdas'   => $alertaPerdas,

            'topPerdas'      => $topPerdas,
            'labelsSemanas'  => $labelsSemanas,
            'valoresCmv'     => $valoresCmv,
			
		    'metaGeral'       => $metaGeral,
    		'diffCmvSemana'   => $diffCmvSemana,
    		'diffCmvMensal'   => $diffCmvMensal,
        ]);
    }
}
