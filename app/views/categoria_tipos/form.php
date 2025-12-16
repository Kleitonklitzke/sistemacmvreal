<h1 class="mb-4">
    <?= $tipo ? "Editar Tipo de Categoria" : "Novo Tipo de Categoria" ?>
</h1>

<form method="post" action="?page=categoria_tipos&action=salvar">
    <?php if ($tipo): ?>
        <input type="hidden" name="id" value="<?= $tipo['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input type="text" name="nome" class="form-control"
               value="<?= $tipo['nome'] ?? '' ?>" required>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=categoria_tipos&action=listar" class="btn btn-secondary">Voltar</a>
</form>
