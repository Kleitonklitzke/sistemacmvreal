<h1 class="h3 mb-3">Nova loja</h1>

<form method="post" action="<?= BASE_URL ?>/?page=lojas&action=salvar">
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Nome da loja *</label>
                <input type="text" name="nome" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">CNPJ</label>
                <input type="text" name="cnpj" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">Cidade</label>
                <input type="text" name="cidade" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">Estado (UF)</label>
                <input type="text" name="estado" class="form-control" maxlength="2">
            </div>
        </div>

        <div class="col-md-6">
            <h5>Usuário admin inicial da loja</h5>

            <div class="mb-3">
                <label class="form-label">Nome do usuário *</label>
                <input type="text" name="admin_nome" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Login *</label>
                <input type="text" name="admin_login" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Senha *</label>
                <input type="password" name="admin_senha" class="form-control" required>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="<?= BASE_URL ?>/?page=lojas&action=listar" class="btn btn-secondary">Cancelar</a>
</form>
