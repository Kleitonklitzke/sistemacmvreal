<h1 class="mb-4">
    <?= !empty($fornecedor['id']) ? 'Editar Fornecedor' : 'Novo Fornecedor' ?>
</h1>

<form method="post" action="?page=fornecedores&action=salvar">
    <?php if (!empty($fornecedor['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$fornecedor['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input
            type="text"
            name="nome"
            class="form-control"
            value="<?= htmlspecialchars($fornecedor['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Documento</label>
        <input
            type="text"
            name="documento"
            class="form-control"
            value="<?= htmlspecialchars($fornecedor['documento'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Telefone</label>
        <input
            type="text"
            name="telefone"
            class="form-control"
            value="<?= htmlspecialchars($fornecedor['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Email</label>
        <input
            type="email"
            name="email"
            class="form-control"
            value="<?= htmlspecialchars($fornecedor['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=fornecedores&action=listar" class="btn btn-secondary">Voltar</a>
</form>
