<?php
// Variáveis vindas do controller
$cmvSemana      = $cmvSemana      ?? null;
$cmvMensal      = $cmvMensal      ?? null;
$vendaSemana    = $vendaSemana    ?? 0;
$custoSemana    = $custoSemana    ?? 0;
$totalVendasMes = $totalVendasMes ?? 0;
$metaGeral      = $metaGeral      ?? 0;
$perdasMes      = $perdasMes      ?? 0;
$limitePerdas   = $limitePerdas   ?? 0;
$alertaPerdas   = $alertaPerdas   ?? false;
$diffCmvSemana  = $diffCmvSemana  ?? null;
$diffCmvMensal  = $diffCmvMensal  ?? null;

// Helpers para classes de cor
function classeCardCmv(?float $cmv, float $meta): string {
    if (is_null($cmv) || $meta <= 0) {
        return 'border-secondary';
    }
    return ($cmv <= $meta) ? 'border-success bg-success-subtle' : 'border-danger bg-danger-subtle';
}

function classeTextoCmv(?float $cmv, float $meta): string {
    if (is_null($cmv) || $meta <= 0) {
        return 'text-secondary';
    }
    return ($cmv <= $meta) ? 'text-success' : 'text-danger';
}

function iconeDiff(?float $diff): string {
    if (is_null($diff)) return 'bi-dash';
    if ($diff > 0.01)  return 'bi-arrow-up';
    if ($diff < -0.01) return 'bi-arrow-down';
    return 'bi-dash';
}

function textoDiff(?float $diff): string {
    if (is_null($diff)) return 'Sem meta definida';
    $valor = number_format(abs($diff), 2, ',', '.');
    if ($diff > 0.01) {
        return "+{$valor} pts acima da meta";
    } elseif ($diff < -0.01) {
        return "{$valor} pts abaixo da meta";
    }
    return "Na meta";
}

function classeTextoDiff(?float $diff): string {
    if (is_null($diff)) return 'text-muted';
    if ($diff > 0.01)  return 'text-danger';
    if ($diff < -0.01) return 'text-success';
    return 'text-primary';
}
?>

<h1 class="mb-4">Dashboard de CMV</h1>

<?php if (empty($semanas)): ?>
    <div class="alert alert-warning">
        Não há semanas cadastradas.  
        Vá em <strong>Cadastros &gt; Semanas</strong> para começar a usar o sistema.
    </div>
<?php else: ?>

    <!-- Seleção de semana -->
    <form method="get" class="mb-4">
        <input type="hidden" name="page" value="dashboard">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Semana</label>
                <select name="id_semana" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($semanas as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"
                            <?= ((int)$s['id'] === (int)$idSemana) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['descricao'] ?? '') ?>
                            (<?= date('d/m', strtotime($s['data_inicio'])) ?>
                             a <?= date('d/m', strtotime($s['data_fim'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </form>

    <!-- Linha 1: CMV semanal / mensal / meta -->
    <div class="row g-3 mb-4">

        <!-- CMV da semana -->
        <div class="col-md-4">
            <div class="card <?= classeCardCmv($cmvSemana, $metaGeral) ?>">
                <div class="card-body">
                    <h5 class="card-title mb-1">CMV da semana selecionada</h5>
                    <p class="text-muted mb-2">
                        Custo de consumo dividido pelo total de vendas da semana.
                    </p>

                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="fs-3 fw-bold <?= classeTextoCmv($cmvSemana, $metaGeral) ?>">
                            <?= is_null($cmvSemana)
                                ? '--'
                                : number_format($cmvSemana, 2, ',', '.') . '%' ?>
                        </span>
                        <?php if ($metaGeral > 0): ?>
                            <span class="badge bg-secondary">
                                Meta: <?= number_format($metaGeral, 2, ',', '.') ?>%
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="<?= classeTextoDiff($diffCmvSemana) ?>">
                        <i class="bi <?= iconeDiff($diffCmvSemana) ?>"></i>
                        <?= htmlspecialchars(textoDiff($diffCmvSemana)) ?>
                    </div>

                    <hr class="my-2">

                    <div class="small text-muted">
                        Vendas na semana:
                        <strong>R$ <?= number_format($vendaSemana, 2, ',', '.') ?></strong><br>
                        Custo de consumo:
                        <strong>R$ <?= number_format($custoSemana, 2, ',', '.') ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- CMV do mês -->
        <div class="col-md-4">
            <div class="card <?= classeCardCmv($cmvMensal, $metaGeral) ?>">
                <div class="card-body">
                    <h5 class="card-title mb-1">CMV acumulado no mês</h5>
                    <p class="text-muted mb-2">
                        Considera todas as semanas do mês atual.
                    </p>

                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="fs-3 fw-bold <?= classeTextoCmv($cmvMensal, $metaGeral) ?>">
                            <?= is_null($cmvMensal)
                                ? '--'
                                : number_format($cmvMensal, 2, ',', '.') . '%' ?>
                        </span>
                        <?php if ($metaGeral > 0): ?>
                            <span class="badge bg-secondary">
                                Meta: <?= number_format($metaGeral, 2, ',', '.') ?>%
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="<?= classeTextoDiff($diffCmvMensal) ?>">
                        <i class="bi <?= iconeDiff($diffCmvMensal) ?>"></i>
                        <?= htmlspecialchars(textoDiff($diffCmvMensal)) ?>
                    </div>

                    <hr class="my-2">

                    <div class="small text-muted">
                        Vendas no mês:
                        <strong>R$ <?= number_format($totalVendasMes, 2, ',', '.') ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Perdas / divergências no mês -->
        <div class="col-md-4">
            <div class="card <?= $alertaPerdas ? 'border-danger bg-danger-subtle' : 'border-warning bg-warning-subtle' ?>">
                <div class="card-body">
                    <h5 class="card-title mb-1">Perdas / divergências críticas no mês</h5>
                    <p class="text-muted mb-2">
                        Somatório apenas de situações classificadas como perda real de estoque,
                        não inclui consumo normal.
                    </p>

                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="fs-3 fw-bold <?= $alertaPerdas ? 'text-danger' : 'text-dark' ?>">
                            R$ <?= number_format($perdasMes, 2, ',', '.') ?>
                        </span>
                        <?php if ($limitePerdas > 0): ?>
                            <span class="badge <?= $alertaPerdas ? 'bg-danger' : 'bg-secondary' ?>">
                                Limite alerta: R$ <?= number_format($limitePerdas, 2, ',', '.') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($limitePerdas > 0): ?>
                        <div class="small <?= $alertaPerdas ? 'text-danger fw-semibold' : 'text-muted' ?>">
                            <?php if ($alertaPerdas): ?>
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                Perdas acima do limite definido.
                            <?php else: ?>
                                Dentro do limite configurado.
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="small text-muted">
                            Defina um limite em <strong>Cadastros &gt; Parâmetros</strong>
                            para ativar o alerta automático.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Linha 2: Tabela por tipo + Top perdas -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">CMV por tipo de categoria (semana selecionada)</h5>

                    <?php if (empty($linhas)): ?>
                        <p class="text-muted mb-0">
                            Nenhum dado de CMV por tipo para esta semana ainda.
                        </p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle">
                                <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th class="text-end">Venda (R$)</th>
                                    <th class="text-end">Custo (R$)</th>
                                    <th class="text-end">CMV (%)</th>
                                    <th class="text-end">Meta (%)</th>
                                    <th class="text-end">Diferença</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($linhas as $l): ?>
                                    <?php
                                    $cmv     = $l['cmv_percent'] ?? null;
                                    $meta    = $l['meta_percent'] ?? null;
                                    $diff    = $l['diff_percent'] ?? null;
                                    $classeC = '';
                                    if (!is_null($cmv) && !is_null($meta)) {
                                        $classeC = ($cmv <= $meta) ? 'text-success' : 'text-danger';
                                    }
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($l['tipo_nome']) ?></td>
                                        <td class="text-end">
                                            <?= number_format($l['valor_venda'], 2, ',', '.') ?>
                                        </td>
                                        <td class="text-end">
                                            <?= number_format($l['custo_consumo'], 2, ',', '.') ?>
                                        </td>
                                        <td class="text-end <?= $classeC ?>">
                                            <?= is_null($cmv)
                                                ? '--'
                                                : number_format($cmv, 2, ',', '.') . '%' ?>
                                        </td>
                                        <td class="text-end">
                                            <?= is_null($meta)
                                                ? '--'
                                                : number_format($meta, 2, ',', '.') . '%' ?>
                                        </td>
                                        <td class="text-end <?= $classeC ?>">
                                            <?php if (!is_null($diff)): ?>
                                                <?= ($diff > 0 ? '+' : '') .
                                                    number_format($diff, 2, ',', '.') . ' pts' ?>
                                            <?php else: ?>
                                                --
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top perdas -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">Top produtos com perdas no mês</h5>
                    <p class="text-muted small">
                        Baseado apenas em divergências classificadas como perda real
                        (não inclui aumento normal de consumo).
                    </p>

                    <?php if (empty($topPerdas)): ?>
                        <p class="text-muted mb-0">
                            Nenhum produto com perda relevante neste mês até o momento.
                        </p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($topPerdas as $p): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold">
                                            <?= htmlspecialchars($p['produto_nome']) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <?= htmlspecialchars($p['tipo_nome'] ?? '') ?>
                                            <?php if (!empty($p['setor_nome'])): ?>
                                                · Setor: <?= htmlspecialchars($p['setor_nome']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-danger">
                                            R$ <?= number_format($p['perda_custo'], 2, ',', '.') ?>
                                        </div>
                                        <?php if (isset($p['consumo_extra']) && $p['consumo_extra'] > 0): ?>
                                            <div class="small text-muted">
                                                Consumo extra:
                                                <?= number_format($p['consumo_extra'], 3, ',', '.') ?>
                                                <?= htmlspecialchars($p['unidade'] ?? '') ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Linha 3: Gráfico histórico -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Histórico de CMV nas últimas semanas</h5>
            <p class="text-muted small">
                Ajuda a enxergar a tendência geral: se o CMV está estabilizando,
                melhorando ou piorando ao longo do tempo.
            </p>
            <canvas id="cmvHistoricoChart" height="100"></canvas>
        </div>
    </div>

    <script>
        (function() {
            const ctx = document.getElementById('cmvHistoricoChart');
            if (!ctx) return;

            const labels   = <?= json_encode($labelsSemanas ?? []) ?>;
            const valores  = <?= json_encode($valoresCmv    ?? []) ?>;
            const metaGeral = <?= json_encode($metaGeral) ?>;

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'CMV (%)',
                            data: valores,
                            tension: 0.3,
                            borderWidth: 2,
                            pointRadius: 4
                        },
                        ...(metaGeral > 0 ? [{
                            label: 'Meta geral',
                            data: labels.map(() => metaGeral),
                            borderDash: [5, 5],
                            borderWidth: 1,
                            pointRadius: 0
                        }] : [])
                    ]
                },
                options: {
                    responsive: true,
                    interaction: { mode: 'index', intersect: false },
                    stacked: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) {
                                    if (ctx.dataset.label === 'CMV (%)') {
                                        return ctx.dataset.label + ': ' +
                                            (ctx.parsed.y !== null
                                                ? ctx.parsed.y.toFixed(2) + '%'
                                                : '--');
                                    }
                                    if (ctx.dataset.label === 'Meta geral') {
                                        return 'Meta geral: ' + metaGeral.toFixed(2) + '%';
                                    }
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    }
                }
            });
        })();
    </script>

<?php endif; ?>
