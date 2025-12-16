<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Fornecedores</h1>

    <a href="?page=fornecedores&action=novo" class="btn btn-primary">
        Novo Fornecedor
    </a>
</div>

<?php if (empty($fornecedores)): ?>
    <div class="alert alert-info">
        Nenhum fornecedor cadastrado ainda.
    </div>
<?php else: ?>
    <table class="table table-striped align-middle">
        <thead>
        <tr>
            <th>Nome</th>
            <th>Documento</th>
            <th>Telefone</th>
            <th>Email</th>
            <th>Status</th>
            <th class="text-end">Ações</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($fornecedores as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($f['documento'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($f['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($f['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <?php if ((int)$f['ativo'] === 1): ?>
                        <span class="badge bg-success">Ativo</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Inativo</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <a href="?page=fornecedores&action=editar&id=<?= (int)$f['id'] ?>"
                       class="btn btn-sm btn-warning">
                        Editar
                    </a>

                    <?php if ((int)$f['ativo'] === 1): ?>
                        <a href="?page=fornecedores&action=excluir&id=<?= (int)$f['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Inativar este fornecedor?');">
                            Inativar
                        </a>
                    <?php else: ?>
                        <a href="?page=fornecedores&action=ativar&id=<?= (int)$f['id'] ?>"
                           class="btn btn-sm btn-success">
                            Ativar
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
