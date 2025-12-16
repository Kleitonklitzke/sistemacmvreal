<h1 class="mb-4">
    <?= $setor ? "Editar Setor" : "Novo Setor" ?>
</h1>

<form method="post" action="?page=setores&action=salvar">
    <?php if ($setor): ?>
        <input type="hidden" name="id" value="<?= $setor['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input type="text" name="nome" class="form-control"
               value="<?= $setor['nome'] ?? '' ?>" required>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=setores&action=listar" class="btn btn-secondary">Voltar</a>
</form>
