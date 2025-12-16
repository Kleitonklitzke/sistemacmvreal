<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Produtos</h1>

    <a href="?page=produtos&action=novo" class="btn btn-primary">
        Novo Produto
    </a>
</div>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Categoria</th>
            <th>Setor</th>
            <th>Unidade</th>
            <th>Custo Atual</th>
            <th width="180">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($produtos as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['nome']) ?></td>
            <td><?= htmlspecialchars($p['categoria']) ?></td>
            <td><?= htmlspecialchars($p['setor_nome'] ?? '-') ?></td>
            <td><?= htmlspecialchars($p['unidade_sigla'] ?? $p['unidade']) ?></td>
            <td>R$ <?= number_format($p['custo_atual'], 4, ',', '.') ?></td>
            <td>
                <a href="?page=produtos&action=editar&id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                <a href="?page=produtos&action=excluir&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
                   onclick="return confirm('Tem certeza que deseja excluir?')">
                    Excluir
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
