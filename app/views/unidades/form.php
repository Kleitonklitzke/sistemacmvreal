<h1 class="mb-4">
    <?= $unidade ? "Editar Unidade" : "Nova Unidade" ?>
</h1>

<form method="post" action="?page=unidades&action=salvar">
    <?php if ($unidade): ?>
        <input type="hidden" name="id" value="<?= $unidade['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input type="text" name="nome" class="form-control"
               value="<?= $unidade['nome'] ?? '' ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Sigla</label>
        <input type="text" name="sigla" class="form-control"
               value="<?= $unidade['sigla'] ?? '' ?>" required>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=unidades&action=listar" class="btn btn-secondary">Voltar</a>
</form>
