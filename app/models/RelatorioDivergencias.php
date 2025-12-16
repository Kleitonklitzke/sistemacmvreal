<?php

   /**
     * Analisa divergências de uma semana (id_semana).
     */
class RelatorioDivergencias extends Model
{
    public function analisarSemana(int $idSemana): array
    {
        $contagemModel = new Contagem();
        $db            = $this->db;

        // 1) Buscar contagens FECHADAS da semana
        $stmt = $db->prepare("
            SELECT id
            FROM contagens
            WHERE id_semana = ?
              AND status = 'fechada'
        ");
        $stmt->execute([$idSemana]);
        $contagens = $stmt->fetchAll();

        if (empty($contagens)) {
            return [];
        }

        // 2) Metadados dos produtos
        $stmt = $db->query("
            SELECT
                p.id,
                p.nome,
                p.unidade,
                s.nome AS setor_nome,
                c.nome AS categoria_nome,
                t.nome AS tipo_nome
            FROM produtos p
            LEFT JOIN setores s            ON s.id = p.id_setor
            LEFT JOIN categorias_produto c ON c.id = p.id_categoria
            LEFT JOIN categorias_tipos t   ON t.id = c.tipo_resumo
        ");
        $metaRows = $stmt->fetchAll();

        $metaProd = [];
        foreach ($metaRows as $r) {
            $metaProd[(int)$r['id']] = [
                'nome'           => $r['nome'],
                'unidade'        => $r['unidade'],
                'setor_nome'     => $r['setor_nome'],
                'categoria_nome' => $r['categoria_nome'],
                'tipo_nome'      => $r['tipo_nome'],
            ];
        }

        // 3) Médias históricas
        $historico = $this->getMediaHistorica(90);

        // 4) Acumular dados da semana
        $acum = [];

        foreach ($contagens as $c) {
            $idContagem = (int)$c['id'];
            $resumo     = $contagemModel->getResumoProdutos($idContagem);

            foreach ($resumo as $r) {
                $idProd = (int)$r['id_produto'];

                if (!isset($acum[$idProd])) {
                    $acum[$idProd] = [
                        'id_produto'    => $idProd,
                        'saldo_inicial' => (float)$r['saldo_anterior'],
                        'saldo_final'   => (float)$r['saldo_final'],
                        'compras_qtd'   => (float)$r['compras_qtd'],
                        'consumo_qtd'   => (float)$r['consumo_qtd'],
                        'consumo_custo' => (float)$r['consumo_custo'],
                    ];
                } else {
                    $acum[$idProd]['compras_qtd']   += (float)$r['compras_qtd'];
                    $acum[$idProd]['consumo_qtd']   += (float)$r['consumo_qtd'];
                    $acum[$idProd]['consumo_custo'] += (float)$r['consumo_custo'];
                    $acum[$idProd]['saldo_final']    = (float)$r['saldo_final'];
                }
            }
        }

        if (empty($acum)) {
            return [];
        }

        $resultado = [];

        foreach ($acum as $idProd => $dados) {
            if (!isset($metaProd[$idProd])) {
                continue;
            }

            $meta     = $metaProd[$idProd];
            $consumo  = $dados['consumo_qtd'];
            $saldoIni = $dados['saldo_inicial'];
            $compras  = $dados['compras_qtd'];
            $saldoFim = $dados['saldo_final'];

            $possivel = $saldoIni + $compras;
            $mediaSem = $historico[$idProd]['media_sem'] ?? null;

            $div        = [];
            $gravidade  = 0;
            $percentual = null;
            $isPerda    = false; // <-- NOVO: marca se é perda real

            // 1) Consumo negativo (ganho de estoque)
            if ($consumo < -0.0001) {
                $div[] = 'Consumo negativo (ganho de estoque não explicado).';
                $gravidade = max($gravidade, 3);
                // ganho, não tratamos como "perda"
            }

            // 2) Saldo final maior que saldo inicial + compras (ganho estranho)
            if ($saldoFim > $possivel + 0.0001) {
                $div[] = 'Saldo final maior que saldo inicial + compras (ganho de estoque não explicado).';
                $gravidade = max($gravidade, 3);
                if ($possivel > 0) {
                    $percentual = (($saldoFim - $possivel) / $possivel) * 100;
                }
                // também é "ganho", não "perda"
            }

            // 3) Consumo maior que o estoque teórico disponível (perda clara)
            if ($consumo > $possivel + 0.0001) {
                $div[] = 'Consumo maior que o estoque disponível (provável perda / ajuste indevido).';
                $gravidade = max($gravidade, 3);
                if ($percentual === null && $possivel > 0) {
                    $percentual = (($consumo - $possivel) / $possivel) * 100;
                }
                $isPerda = true;
            }

            // 4) Compras sem consumo (estoque "sumiu" da semana)
            if ($compras > 0 && $consumo <= 0.001) {
                $div[] = 'Compras realizadas, mas consumo zero ou muito baixo na semana (estoque parado ou perda).';
                $gravidade = max($gravidade, 2);
                if ($percentual === null) {
                    $percentual = 100.0;
                }
                $isPerda = true;
            }

            // 5) Consumo muito acima da média histórica (apenas ALERTA, não soma em "perdas")
            if ($mediaSem && $consumo > ($mediaSem * 3)) {
                $div[] = 'Consumo mais de 3x acima da média histórica.';
                $gravidade = max($gravidade, 3);
                if ($percentual === null && $mediaSem > 0) {
                    $percentual = (($consumo / $mediaSem) * 100) - 100;
                }
            } elseif ($mediaSem && $consumo > ($mediaSem * 2)) {
                $div[] = 'Consumo mais de 2x acima da média histórica.';
                $gravidade = max($gravidade, 2);
                if ($percentual === null && $mediaSem > 0) {
                    $percentual = (($consumo / $mediaSem) * 100) - 100;
                }
            }

            // 6) Consumo muito abaixo da média histórica (alerta também)
            if ($mediaSem && $consumo < ($mediaSem * 0.2)) {
                $div[] = 'Consumo muito abaixo da média histórica.';
                $gravidade = max($gravidade, 1);
                if ($percentual === null && $mediaSem > 0) {
                    $percentual = -((($mediaSem - $consumo) / $mediaSem) * 100);
                }
            }

            if (!is_null($percentual)) {
                $percentual = round($percentual, 2);
            }

            if (!empty($div)) {
                $resultado[] = [
                    'id_produto'     => $idProd,
                    'produto_nome'   => $meta['nome'],
                    'unidade'        => $meta['unidade'],
                    'setor_nome'     => $meta['setor_nome'],
                    'categoria_nome' => $meta['categoria_nome'],
                    'tipo_nome'      => $meta['tipo_nome'],
                    'consumo'        => $consumo,
                    'consumo_custo'  => $dados['consumo_custo'],
                    'saldo_inicial'  => $saldoIni,
                    'compras'        => $compras,
                    'saldo_final'    => $saldoFim,
                    'media_hist'     => $mediaSem,
                    'gravidade'      => $gravidade,
                    'percentual'     => $percentual,
                    'divergencias'   => $div,
                    'is_perda'       => $isPerda, // <-- NOVO
                ];
            }
        }

        usort($resultado, function ($a, $b) {
            return $b['consumo_custo'] <=> $a['consumo_custo'];
        });

        return $resultado;
    }

    // ... getMediaHistorica() igual ...


    /**
     * Média histórica de consumo por produto (últimos $dias)
     */
    private function getMediaHistorica(int $dias): array
    {
        $relCons = new RelatorioConsumoProdutos();

        $dataFim = date('Y-m-d');
        $dataIni = date('Y-m-d', strtotime("-{$dias} days"));

        $lista = $relCons->getConsumoProdutos($dataIni, $dataFim);

        $map = [];
        foreach ($lista as $p) {
            $map[$p['id_produto']] = [
                'media_dia' => $p['media_dia'],
                'media_sem' => $p['media_sem'],
                'media_mes' => $p['media_mes'],
            ];
        }

        return $map;
    }

    /**
     * Soma custo das divergências moderadas ou graves do mês
     */
    public function perdasNoMes(string $anoMes): float
    {
        $semanaModel = new Semana();
        $semanasMes  = $semanaModel->getByMonth($anoMes);

        if (empty($semanasMes)) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($semanasMes as $s) {
            $idSemana = (int)$s['id'];
            $divs     = $this->analisarSemana($idSemana);

            foreach ($divs as $d) {
                // Só considera:
                // - divergências moderadas ou graves (gravidade >= 2)
                // - marcadas como PERDA real (is_perda = true)
                if ($d['gravidade'] >= 2 && !empty($d['is_perda'])) {
                    // custo de consumo sempre positivo para somar como perda
                    $valor = (float)$d['consumo_custo'];
                    if ($valor > 0) {
                        $total += $valor;
                    }
                }
            }
        }

        return $total;
    }


    /**
     * Top N produtos com maiores perdas no mês
     */
    public function topPerdasNoMes(string $anoMes, int $limit = 5): array
    {
        $semanaModel = new Semana();
        $semanasMes  = $semanaModel->getByMonth($anoMes);

        if (empty($semanasMes)) {
            return [];
        }

        $acum = [];

        foreach ($semanasMes as $s) {

            $idSemana = (int)$s['id'];
            $divs     = $this->analisarSemana($idSemana);

		foreach ($divs as $d) {
			// só produtos com PERDA real moderada/ grave
			if ($d['gravidade'] < 2 || empty($d['is_perda'])) {
				continue;
			}

			$idProd = (int)$d['id_produto'];

                if (!isset($acum[$idProd])) {
                    $acum[$idProd] = [
                        'id_produto'    => $idProd,
                        'produto_nome'  => $d['produto_nome'],
                        'consumo_custo' => 0.0,
                        'percentual'    => null,
                    ];
                }

                $acum[$idProd]['consumo_custo'] += abs($d['consumo_custo']);

                if (!is_null($d['percentual'])) {

                    $p = abs($d['percentual']);

                    if (
                        is_null($acum[$idProd]['percentual'])
                        || $p > $acum[$idProd]['percentual']
                    ) {
                        $acum[$idProd]['percentual'] = $d['percentual'];
                    }
                }
            }
        }

        if (empty($acum)) {
            return [];
        }

        usort($acum, function ($a, $b) {
            return $b['consumo_custo'] <=> $a['consumo_custo'];
        });

        return array_slice($acum, 0, $limit);
    }
}
