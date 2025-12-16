<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Compras</h1>

    <a href="?page=compras&action=novo" class="btn btn-primary">
        Nova Compra
    </a>
</div>

<form method="get" class="row g-3 mb-4">
    <input type="hidden" name="page" value="compras">
    <input type="hidden" name="action" value="listar">

    <div class="col-md-4">
        <label class="form-label">Filtrar por semana</label>
        <select name="id_semana" class="form-select" onchange="this.form.submit()">
            <option value="">Todas</option>
            <?php foreach ($semanas as $s): ?>
                <?php
                $id   = (int)$s['id'];
                $ini  = date('d/m/Y', strtotime($s['data_inicio']));
                $fim  = date('d/m/Y', strtotime($s['data_fim']));
                $desc = $s['descricao'] ?: ($ini . ' a ' . $fim);
                $selected = ($idSemana == $id) ? 'selected' : '';
                ?>
                <option value="<?= $id ?>" <?= $selected ?>>
                    <?= $desc ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if (empty($compras)): ?>
    <div class="alert alert-info">
        Nenhuma compra cadastrada para este filtro.
    </div>
<?php else: ?>
    <table class="table table-striped align-middle">
        <thead>
        <tr>
            <th>Data</th>
            <th>Semana</th>
            <th>Fornecedor</th>
            <th class="text-end">Qtd Itens</th>
            <th class="text-end">Total</th>
            <th class="text-end">Ações</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($compras as $c): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($c['data'])) ?></td>
                <td>
                    <?php
                    $ini = date('d/m/Y', strtotime($c['semana_inicio']));
                    $fim = date('d/m/Y', strtotime($c['semana_fim']));
                    echo htmlspecialchars($c['semana_descricao'] ?: ($ini . ' a ' . $fim), ENT_QUOTES, 'UTF-8');
                    ?>
                </td>
                <td><?= htmlspecialchars($c['fornecedor_nome'] ?: $c['fornecedor'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end"><?= (int)$c['qtd_itens'] ?></td>
                <td class="text-end">
                    R$ <?= number_format((float)$c['valor_total'], 2, ',', '.') ?>
                </td>
                <td class="text-end">
                    <a href="?page=compras&action=editar&id=<?= (int)$c['id'] ?>"
                       class="btn btn-sm btn-warning">
                        Editar
                    </a>
                    <a href="?page=compras&action=excluir&id=<?= (int)$c['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Tem certeza que deseja excluir esta compra?');">
                        Excluir
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
