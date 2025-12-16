<h1 class="mb-4">CMV Mensal por Tipo de Categoria</h1>

<form method="get" class="row g-3 mb-4">
    <input type="hidden" name="page" value="relatorios">
    <input type="hidden" name="action" value="cmv_mensal">

    <div class="col-md-3">
        <label class="form-label">Mês</label>
        <input type="month"
               name="mes"
               class="form-control"
               value="<?= htmlspecialchars($mesSelecionado) ?>"
               onchange="this.form.submit()">
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <span class="text-muted">
            Período: <?= date('d/m/Y', strtotime($dataInicio)) ?>
            a <?= date('d/m/Y', strtotime($dataFim)) ?>
        </span>
    </div>
</form>

<?php
$totais = $relatorio['totais'] ?? ['custo_consumo' => 0, 'venda' => 0, 'cmv_percent' => null];
$linhas = $relatorio['tipos']  ?? [];
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-bg-light h-100">
            <div class="card-body">
                <h5 class="card-title">Vendas do mês</h5>
                <p class="card-text fs-4">
                    R$ <?= number_format($totais['venda'], 2, ',', '.') ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-bg-light h-100">
            <div class="card-body">
                <h5 class="card-title">Custo de consumo</h5>
                <p class="card-text fs-4">
                    R$ <?= number_format($totais['custo_consumo'], 2, ',', '.') ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-bg-dark h-100">
            <div class="card-body">
                <h5 class="card-title">CMV geral do mês</h5>
                <p class="card-text fs-4 mb-0">
                    <?php if (!is_null($totais['cmv_percent'])): ?>
                        <?= number_format($totais['cmv_percent'], 2, ',', '.') ?>%
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table align-middle">
        <thead>
        <tr>
            <th>Tipo de Categoria</th>
            <th class="text-end">Custo consumo (R$)</th>
            <th class="text-end">Vendas (R$)</th>
            <th class="text-end">% CMV</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($linhas)): ?>
            <tr>
                <td colspan="4" class="text-center text-muted">
                    Nenhum dado de CMV para este mês.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($linhas as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['tipo_nome']) ?></td>
                    <td class="text-end">
                        <?= number_format($l['custo_consumo'], 2, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($l['valor_venda'], 2, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?php if (!is_null($l['cmv_percent'])): ?>
                            <?= number_format($l['cmv_percent'], 2, ',', '.') ?>%
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
