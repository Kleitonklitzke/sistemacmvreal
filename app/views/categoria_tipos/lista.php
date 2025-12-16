<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Tipos de Categoria</h1>

    <a href="?page=categoria_tipos&action=novo" class="btn btn-primary">Novo Tipo</a>
</div>

<?php if (empty($tipos)): ?>
    <div class="alert alert-info">Nenhum tipo cadastrado.</div>
<?php else: ?>
<table class="table table-striped">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Ativo</th>
            <th width="180">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tipos as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['nome']) ?></td>
            <td><?= $t['ativo'] ? 'Sim' : 'Não' ?></td>
           <td>
				<a href="?page=categoria_tipos&action=editar&id=<?= $t['id'] ?>"
				   class="btn btn-warning btn-sm">
					Editar
				</a>

				<?php if ($t['ativo']): ?>
					<a href="?page=categoria_tipos&action=excluir&id=<?= $t['id'] ?>"
					   class="btn btn-danger btn-sm"
					   onclick="return confirm('Inativar este tipo?')">
						Inativar
					</a>
				<?php else: ?>
					<a href="?page=categoria_tipos&action=ativar&id=<?= $t['id'] ?>"
					   class="btn btn-success btn-sm"
					   onclick="return confirm('Reativar este tipo?')">
						Ativar
					</a>
				<?php endif; ?>
			</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
