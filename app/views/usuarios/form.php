<?php
$erros      = $erros ?? [];
$isEdit     = !empty($usuario);
$perfilBase = $perfil_base ?? 'nenhum';
?>

<h1 class="mb-4">
    <?= $isEdit ? 'Editar Usuário' : 'Novo Usuário' ?>
</h1>

<?php if (!empty($erros)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($erros as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="?page=usuarios&action=salvar">

    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$usuario['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input type="text"
               name="nome"
               class="form-control"
               value="<?= htmlspecialchars($usuario['nome'] ?? '') ?>"
               required>
    </div>

    <div class="mb-3">
        <label class="form-label">Login</label>
        <input type="text"
               name="login"
               class="form-control"
               value="<?= htmlspecialchars($usuario['login'] ?? '') ?>"
               required>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">
                <?= $isEdit ? 'Nova senha (opcional)' : 'Senha' ?>
            </label>
            <input type="password"
                   name="senha"
                   class="form-control"
                   <?= $isEdit ? '' : 'required' ?>>
        </div>

        <div class="col-md-6 mb-3">
            <label class="form-label">Confirmar senha</label>
            <input type="password"
                   name="senha2"
                   class="form-control"
                   <?= $isEdit ? '' : 'required' ?>>
        </div>
    </div>

    <?php if (!$isEdit): ?>
		<div class="mb-3">
			<label class="form-label">Perfil base de permissões</label>
			<select name="perfil_base" class="form-select">
				<option value="nenhum" <?= $perfilBase === 'nenhum' ? 'selected' : '' ?>>
					Nenhum (vou marcar permissões manualmente depois)
				</option>
				<option value="admin" <?= $perfilBase === 'admin' ? 'selected' : '' ?>>
					Admin da loja (todas as permissões)
				</option>
				<option value="gerente" <?= $perfilBase === 'gerente' ? 'selected' : '' ?>>
					Gerente (cadastros principais, contagens, compras, relatórios)
				</option>
				<option value="estoque" <?= $perfilBase === 'estoque' ? 'selected' : '' ?>>
					Estoque (contagens, compras e produtos)
				</option>
				<option value="financeiro" <?= $perfilBase === 'financeiro' ? 'selected' : '' ?>>
					Financeiro (relatórios de CMV e consumo)
				</option>
			</select>
			<div class="form-text">
				Escolher um perfil vai <strong>substituir</strong> as permissões atuais deste usuário
				por um conjunto padrão. Depois você ainda pode ajustar manualmente na tela
				de <em>Permissões</em>.
			</div>
		</div>
    <?php endif; ?>

    <div class="mb-3 form-check">
        <input type="checkbox"
               class="form-check-input"
               id="chk-admin"
               name="is_admin"
            <?= !empty($usuario['is_admin']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="chk-admin">
            Usuário administrador desta loja
        </label>
    </div>

    <div class="mb-3 form-check">
        <input type="checkbox"
               class="form-check-input"
               id="chk-ativo"
               name="ativo"
            <?= !isset($usuario['ativo']) || !empty($usuario['ativo']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="chk-ativo">
            Usuário ativo
        </label>
    </div>

    <button type="submit" class="btn btn成功 btn-success">
        Salvar
    </button>
    <a href="?page=usuarios&action=listar" class="btn btn-secondary">
        Voltar
    </a>
</form>
