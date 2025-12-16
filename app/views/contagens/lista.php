<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Contagens de Estoque</h1>

    <a href="?page=contagens&action=nova&id_semana=<?= $idSemana ?>&id_setor=<?= $idSetor ?>" 
       class="btn btn-primary">
        Nova Contagem
    </a>
</div>

<form id="form-filtros-contagens" class="row g-3 mb-3" method="get" action="">
    <!-- mantém o roteamento -->
    <input type="hidden" name="page" value="contagens">
    <input type="hidden" name="action" value="listar">

    <div class="col-md-4">
        <label class="form-label">Semana</label>
        <select
            name="id_semana"
            class="form-select"
            onchange="this.form.submit()"
        >
            <option value="0" <?= (int)$idSemana === 0 ? 'selected' : '' ?>>
                Todas as semanas
            </option>
            <?php foreach ($semanas as $s): ?>
                <option value="<?= (int)$s['id'] ?>"
                    <?= (int)$idSemana === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['descricao']) ?>
                    (<?= date('d/m', strtotime($s['data_inicio'])) ?>
                    a
                    <?= date('d/m', strtotime($s['data_fim'])) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Setor</label>
        <select
            name="id_setor"
            class="form-select"
            onchange="this.form.submit()"
        >
            <option value="0" <?= (int)$idSetor === 0 ? 'selected' : '' ?>>
                Todos os setores
            </option>
            <?php foreach ($setores as $st): ?>
                <option value="<?= (int)$st['id'] ?>"
                    <?= (int)$idSetor === (int)$st['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($st['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

</form>


<?php if (empty($contagens)): ?>

    <div class="alert alert-info">
        Nenhuma contagem encontrada para os filtros selecionados.
    </div>

<?php else: ?>

    <table class="table table-striped align-middle">
        <thead>
        <tr>
            <th>Data</th>
            <th>Semana</th>
            <th>Setor</th>
            <th>Status</th>
            <th width="220">Ações</th>
        </tr>
        </thead>

        <tbody>
        <?php foreach ($contagens as $c): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($c['data'])) ?></td>

                <td>
                    <?= date('d/m', strtotime($c['data_inicio'])) ?>
                    a
                    <?= date('d/m/Y', strtotime($c['data_fim'])) ?>
                    -
                    <?= htmlspecialchars($c['semana_descricao'] ?? '') ?>
                </td>

                <td><?= htmlspecialchars($c['setor_nome']) ?></td>

                <td>
                    <?php if ($c['status'] === 'fechada'): ?>
                        <span class="badge bg-success">Fechada</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Aberta</span>
                    <?php endif; ?>
                </td>

                <td class="text-end">
                    <?php if ($c['status'] === 'fechada'): ?>
                        
                        <a href="?page=contagens&action=editar&id=<?= $c['id'] ?>" 
                           class="btn btn-sm btn-secondary">
                            Ver
                        </a>

                    <?php else: ?>

                        <a href="?page=contagens&action=editar&id=<?= $c['id'] ?>" 
                           class="btn btn-sm btn-warning">
                            Editar
                        </a>

                        <a href="?page=contagens&action=fechar&id=<?= $c['id'] ?>"
                           class="btn btn-sm btn-success"
                           onclick="return confirm('Fechar esta contagem? Depois não será possível editar.')">
                            Fechar
                        </a>

                        <a href="?page=contagens&action=excluir&id=<?= $c['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Excluir esta contagem definitivamente?')">
                            Excluir
                        </a>

                    <?php endif; ?>
                </td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>
