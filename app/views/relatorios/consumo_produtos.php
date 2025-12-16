<h1 class="mb-4">Consumo por Produto (Histórico)</h1>

<form method="get" class="row g-3 mb-4">
    <input type="hidden" name="page" value="relatorios">
    <input type="hidden" name="action" value="consumo_produtos">

    <div class="col-md-3">
        <label class="form-label">Data início</label>
        <input type="date" name="data_inicio" class="form-control"
               value="<?= htmlspecialchars($dataInicio) ?>">
    </div>

    <div class="col-md-3">
        <label class="form-label">Data fim</label>
        <input type="date" name="data_fim" class="form-control"
               value="<?= htmlspecialchars($dataFim) ?>">
    </div>

    <div class="col-md-2">
        <label class="form-label">Setor</label>
        <select name="id_setor" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($setores as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $idSetor == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <label class="form-label">Categoria</label>
        <select name="id_categoria" class="form-select">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $idCategoria == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <label class="form-label">Tipo</label>
        <select name="id_tipo" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $idTipo == $t['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a href="?page=relatorios&action=consumo_produtos" class="btn btn-secondary">Limpar</a>
    </div>
</form>

<?php if (empty($consumos)): ?>
    <div class="alert alert-info">
        Nenhum consumo encontrado para o período/filtros selecionados.
    </div>
<?php else: ?>
    <?php
    $dtIni = strtotime($dataInicio);
    $dtFim = strtotime($dataFim);
    $dias  = max(1, (int)round(($dtFim - $dtIni) / 86400) + 1);
    ?>
    <p class="text-muted">
        Período: <?= date('d/m/Y', $dtIni) ?> a <?= date('d/m/Y', $dtFim) ?> (<?= $dias ?> dias).<br>
        As médias abaixo já trazem: diária, semanal (7 dias) e mensal (~30 dias).
    </p>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
            <tr>
                <th>Produto</th>
                <th>Setor</th>
                <th>Tipo</th>
                <th>Categoria</th>
                <th class="text-center">Unid.</th>
                <th class="text-end">Consumo total</th>
                <th class="text-end">Média/dia</th>
                <th class="text-end">Média/semana</th>
                <th class="text-end">Média/mês</th>
                <th class="text-end">Custo total (R$)</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($consumos as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['produto_nome']) ?></td>
                    <td><?= htmlspecialchars($p['setor_nome']) ?></td>
                    <td><?= htmlspecialchars($p['tipo_nome']) ?></td>
                    <td><?= htmlspecialchars($p['categoria_nome']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($p['unidade']) ?></td>
                    <td class="text-end">
                        <?= number_format($p['consumo_qtd'], 3, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($p['media_dia'], 3, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($p['media_sem'], 3, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($p['media_mes'], 3, ',', '.') ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($p['consumo_custo'], 2, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
