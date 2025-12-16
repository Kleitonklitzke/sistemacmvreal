<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Categorias de Produtos</h1>

    <a href="?page=categorias&action=novo" class="btn btn-primary">
        Nova Categoria
    </a>
</div>

<?php if (empty($categorias)): ?>
    <div class="alert alert-info">Nenhuma categoria cadastrada.</div>
<?php else: ?>
<table class="table table-striped align-middle">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Tipo</th>
            <th>Ativo</th>
            <th width="180">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($categorias as $c): ?>
        <tr>
            <td><?= htmlspecialchars($c['nome']) ?></td>
            <td><?= htmlspecialchars($c['tipo_resumo']) ?></td>
            <td><?= ($c['ativo'] ? 'Sim' : 'Não') ?></td>
            <td>
				<a href="?page=categorias&action=editar&id=<?= $c['id'] ?>" class="btn btn-sm btn-warning">
					Editar
				</a>

				<?php if ($c['ativo']): ?>
					<a href="?page=categorias&action=excluir&id=<?= $c['id'] ?>"
					   class="btn btn-sm btn-danger"
					   onclick="return confirm('Inativar esta categoria?')">
						Inativar
					</a>
				<?php else: ?>
					<a href="?page=categorias&action=ativar&id=<?= $c['id'] ?>"
					   class="btn btn-sm btn-success"
					   onclick="return confirm('Reativar esta categoria?')">
						Ativar
					</a>
				<?php endif; ?>
			</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
