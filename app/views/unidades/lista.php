<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Unidades de Medida</h1>

    <a href="?page=unidades&action=novo" class="btn btn-primary">
        Nova Unidade
    </a>
</div>

<?php if (empty($unidades)): ?>
    <div class="alert alert-info">Nenhuma unidade cadastrada.</div>
<?php else: ?>
<table class="table table-striped align-middle">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Sigla</th>
            <th>Ativo</th>
            <th width="180">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($unidades as $u): ?>
        <tr>
            <td><?= htmlspecialchars($u['nome']) ?></td>
            <td><?= htmlspecialchars($u['sigla']) ?></td>
            <td><?= ($u['ativo'] ? 'Sim' : 'Não') ?></td>
            <td>
				<a href="?page=unidades&action=editar&id=<?= $u['id'] ?>" class="btn btn-sm btn-warning">
					Editar
				</a>

				<?php if ($u['ativo']): ?>
					<a href="?page=unidades&action=excluir&id=<?= $u['id'] ?>"
					   class="btn btn-sm btn-danger"
					   onclick="return confirm('Inativar esta unidade?')">
						Inativar
					</a>
				<?php else: ?>
					<a href="?page=unidades&action=ativar&id=<?= $u['id'] ?>"
					   class="btn btn-sm btn-success"
					   onclick="return confirm('Reativar esta unidade?')">
						Ativar
					</a>
				<?php endif; ?>
			</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
