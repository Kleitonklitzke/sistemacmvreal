<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Semanas de Controle</h1>

    <a href="?page=semanas&action=nova" class="btn btn-primary">
        Nova Semana
    </a>
</div>

<?php if (empty($semanas)): ?>
    <div class="alert alert-info">
        Nenhuma semana cadastrada ainda. Clique em <strong>Nova Semana</strong> para começar.
    </div>
<?php else: ?>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Período</th>
                <th>Mês referência</th>
                <th>Descrição</th>
                <th class="text-end">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($semanas as $s): ?>
            <tr>
                <td>
                    <?php
                    $ini = date('d/m/Y', strtotime($s['data_inicio']));
                    $fim = date('d/m/Y', strtotime($s['data_fim']));
                    echo $ini . ' a ' . $fim;
                    ?>
                </td>
                <td><?= htmlspecialchars($s['mes_referencia'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($s['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end">
                    <a href="?page=semanas&action=editar&id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-warning">
                        Editar
                    </a>
                    <a href="?page=semanas&action=excluir&id=<?= (int)$s['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Tem certeza que deseja excluir esta semana?')">
                        Excluir
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
