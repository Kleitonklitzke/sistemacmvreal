<?php
// $lojas vem do controller

$flash = $_SESSION['flash_loja_criada'] ?? null;
if ($flash) {
    unset($_SESSION['flash_loja_criada']);
}
?>

<h1 class="mb-4">Lojas cadastradas</h1>

<?php if ($flash): ?>
    <div class="alert alert-success">
        <strong>Loja criada com sucesso!</strong><br>
        Loja: <strong><?= htmlspecialchars($flash['loja_nome'] ?? '') ?></strong><br>
        <?php if (!empty($flash['admin_login'])): ?>
            Login admin: <code><?= htmlspecialchars($flash['admin_login']) ?></code><br>
        <?php endif; ?>
        <?php if (!empty($flash['admin_senha'])): ?>
            Senha: <code><?= htmlspecialchars($flash['admin_senha']) ?></code><br>
        <?php endif; ?>

        <?php if (!empty($flash['interno_login']) && !empty($flash['interno_senha'])): ?>
            <hr class="my-2">
            <small>
                <strong>Usuário interno CMVReal (suporte):</strong><br>
                Login interno: <code><?= htmlspecialchars($flash['interno_login']) ?></code><br>
                Senha interna: <code><?= htmlspecialchars($flash['interno_senha']) ?></code><br>
                <em>Guarde essas credenciais apenas para uso da CMVReal (suporte).</em>
            </small>
        <?php endif; ?>
    </div>
<?php endif; ?>

<a href="?page=lojas&action=criar" class="btn btn-primary mb-3">
    <i class="bi bi-plus-circle"></i> Criar nova loja
</a>

<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Slug</th>
            <th>Cidade</th>
            <th>UF</th>
            <th>Ativa?</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($lojas)): ?>
        <tr><td colspan="7">Nenhuma loja cadastrada.</td></tr>
    <?php else: ?>
        <?php foreach ($lojas as $loja): ?>
            <tr>
                <td><?= (int)$loja['id'] ?></td>
                <td><?= htmlspecialchars($loja['nome']) ?></td>
                <td><?= htmlspecialchars($loja['slug']) ?></td>
                <td><?= htmlspecialchars($loja['cidade']) ?></td>
                <td><?= htmlspecialchars($loja['estado']) ?></td>
                <td><?= !empty($loja['ativo']) ? 'Sim' : 'Não' ?></td>
                <td>
                    <a href="?page=lojas&action=editar&id=<?= (int)$loja['id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                    <a href="?page=lojas&action=excluir&id=<?= (int)$loja['id'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Tem certeza que deseja excluir esta loja?');">
                       Excluir
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
