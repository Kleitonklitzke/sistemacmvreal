<?php

class RelatorioCmv extends Model
{
    /**
     * Monta CMV da semana, agrupado por tipo de categoria.
     * Retorna um array com 'tipos' e 'totais'.
     */
    public function getCmvSemana(int $idSemana): array
    {
        $idLoja        = idLojaAtual();
        $contagemModel = new Contagem();
        $vendaModel    = new VendaSemanal();

        // 1) Buscar todas as contagens FECHADAS da semana, da loja atual
        $stmt = $this->db->prepare("
            SELECT id
            FROM contagens
            WHERE id_semana = ?
              AND status = 'fechada'
              AND id_loja = ?
        ");
        $stmt->execute([$idSemana, $idLoja]);
        $contagens = $stmt->fetchAll();

        if (empty($contagens)) {
            return [
                'tipos'  => [],
                'totais' => [
                    'custo_consumo' => 0,
                    'venda'         => 0,
                    'cmv_percent'   => null
                ]
            ];
        }

        // 2) Mapear produto -> tipo de categoria (apenas produtos da loja atual)
        $stmt = $this->db->prepare("
            SELECT
                p.id AS id_produto,
                t.id AS id_tipo,
                t.nome AS tipo_nome
            FROM produtos p
            JOIN categorias_produto c 
                  ON c.id = p.id_categoria
                 AND c.id_loja = p.id_loja
            JOIN categorias_tipos t   
                  ON t.id = c.tipo_resumo
                 AND t.id_loja = c.id_loja
            WHERE p.id_loja = ?
        ");
        $stmt->execute([$idLoja]);
        $map = $stmt->fetchAll();

        $produtoTipo = [];
        $tiposInfo   = [];

        foreach ($map as $m) {
            $produtoTipo[(int)$m['id_produto']] = (int)$m['id_tipo'];
            $tiposInfo[(int)$m['id_tipo']]      = $m['tipo_nome'];
        }

        // 3) Acumular custo de consumo por tipo
        $acum = []; // [id_tipo => ['nome' => ..., 'custo_consumo' => ...]]

        foreach ($contagens as $c) {
            $idContagem = (int)$c['id'];
            // Contagem já é filtrada por loja dentro do model Contagem
            $resumoProd = $contagemModel->getResumoProdutos($idContagem);

            foreach ($resumoProd as $r) {
                $idProd = (int)$r['id_produto'];
                if (!isset($produtoTipo[$idProd])) {
                    continue; // produto sem categoria/tipo, ignora
                }

                $idTipo = $produtoTipo[$idProd];
                $nome   = $tiposInfo[$idTipo] ?? 'Sem tipo';

                if (!isset($acum[$idTipo])) {
                    $acum[$idTipo] = [
                        'id_tipo'       => $idTipo,
                        'tipo_nome'     => $nome,
                        'custo_consumo' => 0.0,
                    ];
                }

                $acum[$idTipo]['custo_consumo'] += (float)$r['consumo_custo'];
            }
        }

        // 4) Buscar vendas lançadas na semana (model VendaSemanal também deve filtrar por loja)
        $vendasSemana = $vendaModel->getBySemana($idSemana);

        // 5) Montar array final por tipo (incluindo tipos que só têm venda ou só consumo)
        $tiposResultado = [];

        $idsTipos = array_unique(array_merge(
            array_keys($acum),
            array_keys($vendasSemana)
        ));

        $totalCusto = 0.0;
        $totalVenda = 0.0;

        foreach ($idsTipos as $idTipo) {
            $nomeTipo = $tiposInfo[$idTipo] ?? ($vendasSemana[$idTipo]['nome'] ?? 'Tipo #' . $idTipo);

            $custo = $acum[$idTipo]['custo_consumo'] ?? 0.0;
            $venda = isset($vendasSemana[$idTipo])
                ? (float)$vendasSemana[$idTipo]['valor_venda']
                : 0.0;

            $cmvPercent = ($venda > 0)
                ? ($custo / $venda * 100)
                : null;

            $tiposResultado[] = [
                'id_tipo'       => $idTipo,
                'tipo_nome'     => $nomeTipo,
                'custo_consumo' => $custo,
                'valor_venda'   => $venda,
                'cmv_percent'   => $cmvPercent
            ];

            $totalCusto += $custo;
            $totalVenda += $venda;
        }

        $cmvGeral = ($totalVenda > 0)
            ? ($totalCusto / $totalVenda * 100)
            : null;

        return [
            'tipos'  => $tiposResultado,
            'totais' => [
                'custo_consumo' => $totalCusto,
                'venda'         => $totalVenda,
                'cmv_percent'   => $cmvGeral
            ]
        ];
    }

    /**
     * CMV em um período de datas (data_inicio / data_fim),
     * somando contagens e vendas da loja atual.
     */
    public function getCmvPeriodo(string $dataInicio, string $dataFim): array
    {
        $idLoja        = idLojaAtual();
        $contagemModel = new Contagem();
        $vendaModel    = new VendaSemanal();

        // 1) Todas as contagens FECHADAS no período, da loja atual
        $stmt = $this->db->prepare("
            SELECT id
            FROM contagens
            WHERE status = 'fechada'
              AND data BETWEEN ? AND ?
              AND id_loja = ?
        ");
        $stmt->execute([$dataInicio, $dataFim, $idLoja]);
        $contagens = $stmt->fetchAll();

        if (empty($contagens)) {
            return [
                'tipos'  => [],
                'totais' => [
                    'custo_consumo' => 0,
                    'venda'         => 0,
                    'cmv_percent'   => null
                ]
            ];
        }

        // 2) Mapa produto -> tipo de categoria (somente produtos da loja atual)
        $stmt = $this->db->prepare("
            SELECT
                p.id AS id_produto,
                t.id AS id_tipo,
                t.nome AS tipo_nome
            FROM produtos p
            JOIN categorias_produto c ON c.id = p.id_categoria AND c.id_loja = p.id_loja
            JOIN categorias_tipos  t ON t.id = c.tipo_resumo AND t.id_loja = c.id_loja
            WHERE p.id_loja = ?
        ");
        $stmt->execute([$idLoja]);
        $map = $stmt->fetchAll();

        $produtoTipo = [];
        $tiposInfo   = [];

        foreach ($map as $m) {
            $produtoTipo[$m['id_produto']] = (int)$m['id_tipo'];
            $tiposInfo[(int)$m['id_tipo']] = $m['tipo_nome'];
        }

        // 3) Acumular custo de consumo por tipo (somando todas as contagens do período)
        $acum = []; // [id_tipo => ['id_tipo','tipo_nome','custo_consumo']]

        foreach ($contagens as $c) {
            $idContagem = (int)$c['id'];
            $resumoProd = $contagemModel->getResumoProdutos($idContagem);

            foreach ($resumoProd as $r) {
                $idProd = (int)$r['id_produto'];
                if (!isset($produtoTipo[$idProd])) {
                    continue; // produto sem tipo, ignora
                }

                $idTipo = $produtoTipo[$idProd];
                $nome   = $tiposInfo[$idTipo] ?? 'Sem tipo';

                if (!isset($acum[$idTipo])) {
                    $acum[$idTipo] = [
                        'id_tipo'       => $idTipo,
                        'tipo_nome'     => $nome,
                        'custo_consumo' => 0.0,
                    ];
                }

                $acum[$idTipo]['custo_consumo'] += (float)$r['consumo_custo'];
            }
        }

        // 4) Vendas no período: somar vendas_semanais de semanas dentro do intervalo, da loja atual
        $stmt = $this->db->prepare("
            SELECT
                vs.id_tipo_categoria AS id_tipo,
                SUM(vs.valor_venda) AS valor_venda
            FROM vendas_semanais vs
            JOIN semanas s 
                  ON s.id = vs.id_semana
                 AND s.id_loja = vs.id_loja
            WHERE s.data_inicio BETWEEN ? AND ?
              AND s.id_loja = ?
            GROUP BY vs.id_tipo_categoria
        ");
        $stmt->execute([$dataInicio, $dataFim, $idLoja]);
        $vendasRows = $stmt->fetchAll();

        $vendasPorTipo = [];
        foreach ($vendasRows as $v) {
            $vendasPorTipo[(int)$v['id_tipo']] = (float)$v['valor_venda'];
        }

        // 5) Montar resultado final por tipo
        $tiposResultado = [];
        $idsTipos = array_unique(array_merge(
            array_keys($acum),
            array_keys($vendasPorTipo)
        ));

        $totalCusto = 0.0;
        $totalVenda = 0.0;

        foreach ($idsTipos as $idTipo) {
            $nomeTipo = $tiposInfo[$idTipo] ?? 'Tipo #' . $idTipo;

            $custo = $acum[$idTipo]['custo_consumo'] ?? 0.0;
            $venda = $vendasPorTipo[$idTipo] ?? 0.0;

            $cmvPercent = ($venda > 0)
                ? ($custo / $venda * 100)
                : null;

            $tiposResultado[] = [
                'id_tipo'       => $idTipo,
                'tipo_nome'     => $nomeTipo,
                'custo_consumo' => $custo,
                'valor_venda'   => $venda,
                'cmv_percent'   => $cmvPercent
            ];

            $totalCusto += $custo;
            $totalVenda += $venda;
        }

        $cmvGeral = ($totalVenda > 0)
            ? ($totalCusto / $totalVenda * 100)
            : null;

        return [
            'tipos'  => $tiposResultado,
            'totais' => [
                'custo_consumo' => $totalCusto,
                'venda'         => $totalVenda,
                'cmv_percent'   => $cmvGeral
            ]
        ];
    }
}
