<?php

class RelatorioConsumoProdutos extends Model
{
    /**
     * Retorna consumo por produto no período.
     * Filtros opcionais por setor, categoria, tipo de categoria.
     */
    public function getConsumoProdutos(
        string $dataInicio,
        string $dataFim,
        ?int $idSetor = null,
        ?int $idCategoria = null,
        ?int $idTipoCategoria = null
    ): array {
        
        $idLoja        = idLojaAtual();
        $contagemModel = new Contagem();

        // ============================================================
        // 1) Buscar contagens fechadas no período (filtrando loja!)
        // ============================================================

        $params = [$dataInicio, $dataFim, $idLoja];

        $sql = "
            SELECT c.id, c.id_setor
            FROM contagens c
            WHERE c.status = 'fechada'
              AND c.data BETWEEN ? AND ?
              AND c.id_loja = ?
        ";

        if ($idSetor) {
            $sql .= " AND c.id_setor = ?";
            $params[] = $idSetor;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $contagens = $stmt->fetchAll();

        if (empty($contagens)) {
            return [];
        }

        // ============================================================
        // 2) Mapa de produtos com setor, categoria e tipo — MULTI-LOJA
        // ============================================================

        $stmt = $this->db->prepare("
            SELECT
                p.id,
                p.nome,
                p.unidade,
                p.id_setor,
                s.nome AS setor_nome,

                c.id   AS id_categoria,
                c.nome AS categoria_nome,

                t.id   AS id_tipo,
                t.nome AS tipo_nome

            FROM produtos p
            LEFT JOIN setores s 
                   ON s.id = p.id_setor
                  AND s.id_loja = p.id_loja

            LEFT JOIN categorias_produto c 
                   ON c.id = p.id_categoria
                  AND c.id_loja = p.id_loja

            LEFT JOIN categorias_tipos t
                   ON t.id = c.tipo_resumo
                  AND t.id_loja = c.id_loja

            WHERE p.id_loja = ?
        ");
        $stmt->execute([$idLoja]);
        $rowsMeta = $stmt->fetchAll();

        $metaProd = [];
        foreach ($rowsMeta as $r) {
            $metaProd[(int)$r['id']] = [
                'nome'           => $r['nome'],
                'unidade'        => $r['unidade'],
                'id_setor'       => $r['id_setor'],
                'setor_nome'     => $r['setor_nome'],

                'id_categoria'   => $r['id_categoria'],
                'categoria_nome' => $r['categoria_nome'],

                'id_tipo'        => $r['id_tipo'],
                'tipo_nome'      => $r['tipo_nome'],
            ];
        }

        // ==========================================
        // 3) Acumular consumo por produto no período
        // ==========================================

        $acum = []; // [id_produto => dados]

        foreach ($contagens as $c) {

            $idContagem = (int)$c['id'];
            $resumo     = $contagemModel->getResumoProdutos($idContagem); // já filtra loja

            foreach ($resumo as $r) {
                $idProd = (int)$r['id_produto'];

                if (!isset($metaProd[$idProd])) {
                    continue;
                }

                $meta = $metaProd[$idProd];

                // --------------------------
                // FILTROS opcionais
                // --------------------------

                if ($idSetor && $meta['id_setor'] != $idSetor) {
                    continue;
                }

                if ($idCategoria && $meta['id_categoria'] != $idCategoria) {
                    continue;
                }

                if ($idTipoCategoria && $meta['id_tipo'] != $idTipoCategoria) {
                    continue;
                }

                // -------------------------
                // Acumulação
                // -------------------------

                if (!isset($acum[$idProd])) {
                    $acum[$idProd] = [
                        'id_produto'      => $idProd,
                        'produto_nome'    => $meta['nome'],
                        'unidade'         => $meta['unidade'],
                        'id_setor'        => $meta['id_setor'],
                        'setor_nome'      => $meta['setor_nome'],

                        'id_categoria'    => $meta['id_categoria'],
                        'categoria_nome'  => $meta['categoria_nome'],

                        'id_tipo'         => $meta['id_tipo'],
                        'tipo_nome'       => $meta['tipo_nome'],

                        'consumo_qtd'     => 0.0,
                        'consumo_custo'   => 0.0,
                    ];
                }

                $acum[$idProd]['consumo_qtd']   += (float)$r['consumo_qtd'];
                $acum[$idProd]['consumo_custo'] += (float)$r['consumo_custo'];
            }
        }

        if (empty($acum)) {
            return [];
        }

        // ============================================================
        // 4) Calcular médias diárias, semanais e mensais
        // ============================================================

        $dtIni = strtotime($dataInicio);
        $dtFim = strtotime($dataFim);
        $dias  = max(1, (int)round(($dtFim - $dtIni) / 86400) + 1);

        foreach ($acum as &$p) {

            $qtd = $p['consumo_qtd'];

            $mediaDia = $qtd / $dias;

            $p['media_dia'] = $mediaDia;
            $p['media_sem'] = $mediaDia * 7;
            $p['media_mes'] = $mediaDia * 30;
        }
        unset($p);

        // ============================================================
        // 5) Ordenar por maior custo de consumo (ranking do mais caro)
        // ============================================================

        usort($acum, function ($a, $b) {
            return $b['consumo_custo'] <=> $a['consumo_custo'];
        });

        return $acum;
    }
}
