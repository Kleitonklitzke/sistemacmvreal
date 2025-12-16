<?php
$erros = $erros ?? [];
$loja  = $loja  ?? [
    'nome'        => '',
    'slug'        => '',
    'cnpj'        => '',
    'cidade'      => '',
    'estado'      => '',
    'ativo'       => 1,
    'admin_nome'  => '',
    'admin_login' => '',
];
?>

<h1 class="mb-4">Criar nova loja</h1>

<?php if (!empty($erros)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($erros as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="?page=lojas&action=criar">

    <div class="mb-3">
        <label class="form-label">Nome da loja</label>
        <input type="text" name="nome" class="form-control"
               value="<?= htmlspecialchars($loja['nome']) ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Slug (subdomínio)</label>
        <input type="text" name="slug" class="form-control"
               value="<?= htmlspecialchars($loja['slug']) ?>">
        <div class="form-text">
            Sem espaços, apenas letras/números e hífens.  
            Ex.: <code>labella</code> → <code>labella.cmvreal.com.br</code>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label">CNPJ</label>
            <input type="text" name="cnpj" class="form-control"
                   value="<?= htmlspecialchars($loja['cnpj']) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Cidade</label>
            <input type="text" name="cidade" class="form-control"
                   value="<?= htmlspecialchars($loja['cidade']) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">UF</label>
            <input type="text" name="estado" class="form-control"
                   maxlength="2"
                   value="<?= htmlspecialchars($loja['estado']) ?>">
        </div>
    </div>

    <div class="form-check mb-4">
        <input type="checkbox" class="form-check-input"
               id="chk-ativo" name="ativo"
            <?= !empty($loja['ativo']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="chk-ativo">
            Loja ativa
        </label>
    </div>

    <hr>

    <h5 class="mb-3">Usuário administrador inicial (obrigatório)</h5>
    <p class="text-muted mb-3">
        Este usuário será o administrador principal da loja.  
        Você poderá criar outros usuários depois.
    </p>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label">Nome do administrador</label>
            <input type="text" name="admin_nome" class="form-control"
                   value="<?= htmlspecialchars($loja['admin_nome']) ?>" required>
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label">Login do administrador</label>
            <input type="text" name="admin_login" class="form-control"
                   value="<?= htmlspecialchars($loja['admin_login']) ?>" required>
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label">Senha</label>
            <input type="password" name="admin_senha" class="form-control" required>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label">Confirmar senha</label>
            <input type="password" name="admin_senha2" class="form-control" required>
        </div>
    </div>

    <button type="submit" class="btn btn-success">
        Criar Loja
    </button>
    <a href="?page=lojas&action=listar" class="btn btn-secondary">
        Voltar
    </a>
</form>
