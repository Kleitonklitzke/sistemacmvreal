<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Usuários da Loja</h1>

    <a href="?page=usuarios&action=novo" class="btn btn-primary">
        Novo Usuário
    </a>
</div>

<?php if (empty($usuarios)): ?>
    <div class="alert alert-info">
        Nenhum usuário cadastrado para esta loja.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
            <tr>
                <th>Nome</th>
                <th>Login</th>
                <th>Perfil</th>
                <th>Status</th>
                <th>Criado em</th>
                <th width="230">Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($u['nome']) ?>
                        <?php if (!empty($u['is_super'])): ?>
                            <span class="badge bg-dark ms-1">Super</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($u['login']) ?></td>
                    <td>
                        <?php if (!empty($u['is_super'])): ?>
                            <span class="badge bg-dark">Super admin</span>
                        <?php elseif (!empty($u['is_admin'])): ?>
                            <span class="badge bg-primary">Admin loja</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Usuário</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($u['ativo'])): ?>
                            <span class="badge bg-success">Ativo</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($u['criado_em'])): ?>
                            <?= date('d/m/Y H:i', strtotime($u['criado_em'])) ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?page=usuarios&action=editar&id=<?= $u['id'] ?>"
                           class="btn btn-sm btn-warning">
                            Editar
                        </a>

                        <a href="?page=usuarios&action=permissoes&id=<?= $u['id'] ?>"
                           class="btn btn-sm btn-info">
                            Permissões
                        </a>

                        <a href="?page=usuarios&action=toggleAtivo&id=<?= $u['id'] ?>"
                           class="btn btn-sm btn-outline-secondary"
                           onclick="return confirm('Alterar status deste usuário (ativo/inativo)?');">
                            <?= !empty($u['ativo']) ? 'Desativar' : 'Ativar' ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
