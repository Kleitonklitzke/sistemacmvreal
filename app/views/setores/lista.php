<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Setores de Estoque</h1>

    <a href="?page=setores&action=novo" class="btn btn-primary">
        Novo Setor
    </a>
</div>

<?php if (empty($setores)): ?>
    <div class="alert alert-info">Nenhum setor cadastrado.</div>
<?php else: ?>
<table class="table table-striped align-middle">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Ativo</th>
            <th width="180">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($setores as $s): ?>
        <tr>
            <td><?= htmlspecialchars($s['nome']) ?></td>
            <td><?= ($s['ativo'] ? 'Sim' : 'Não') ?></td>
           <td>
				<a href="?page=setores&action=editar&id=<?= $s['id'] ?>" class="btn btn-sm btn-warning">
					Editar
				</a>

				<?php if ($s['ativo']): ?>
					<a href="?page=setores&action=excluir&id=<?= $s['id'] ?>"
					   class="btn btn-sm btn-danger"
					   onclick="return confirm('Inativar este setor?')">
						Inativar
					</a>
				<?php else: ?>
					<a href="?page=setores&action=ativar&id=<?= $s['id'] ?>"
					   class="btn btn-sm btn-success"
					   onclick="return confirm('Reativar este setor?')">
						Ativar
					</a>
				<?php endif; ?>
			</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
