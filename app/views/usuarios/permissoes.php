<?php
// Agrupa permissões por módulo para exibir em blocos
$porModulo = [];
foreach ($permissoes as $p) {
    $mod = $p['modulo'] ?: 'Geral';
    if (!isset($porModulo[$mod])) {
        $porModulo[$mod] = [];
    }
    $porModulo[$mod][] = $p;
}
?>

<h1 class="mb-3">Permissões do Usuário</h1>

<div class="mb-3">
    <strong>Usuário:</strong>
    <?= htmlspecialchars($usuario['nome']) ?> (<?= htmlspecialchars($usuario['login']) ?>)
    <?php if (!empty($usuario['is_super'])): ?>
        <span class="badge bg-dark ms-2">Super admin</span>
    <?php elseif (!empty($usuario['is_admin'])): ?>
        <span class="badge bg-primary ms-2">Admin loja</span>
    <?php endif; ?>
</div>

<?php if (!empty($usuario['is_super'])): ?>
    <div class="alert alert-info">
        Este usuário é <strong>Super Administrador</strong>.  
        Na prática, ele tem acesso a todas as funcionalidades, mesmo que nada esteja marcado abaixo.
    </div>
<?php endif; ?>

<?php if (empty($permissoes)): ?>
    <div class="alert alert-warning">
        Nenhuma permissão cadastrada para esta loja na tabela <code>permissoes</code>.
    </div>
<?php else: ?>

    <form id="form-permissoes" class="mb-3">
        <input type="hidden" name="id_usuario" value="<?= (int)$usuario['id'] ?>">

        <?php foreach ($porModulo as $modulo => $lista): ?>
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><strong><?= htmlspecialchars($modulo) ?></strong></span>
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-toggle-modulo"
                            data-modulo="<?= htmlspecialchars($modulo) ?>">
                        Marcar / desmarcar todas
                    </button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($lista as $p): ?>
                            <?php $idPerm = (int)$p['id']; ?>
                            <div class="col-md-4 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input perm-ck"
                                           type="checkbox"
                                           name="permissoes[]"
                                           value="<?= $idPerm ?>"
                                           id="perm-<?= $idPerm ?>"
                                           data-modulo="<?= htmlspecialchars($modulo) ?>"
                                        <?= in_array($idPerm, $userPerms, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm-<?= $idPerm ?>">
                                        <strong><?= htmlspecialchars($p['descricao']) ?></strong><br>
                                        <small class="text-muted">
                                            Chave: <?= htmlspecialchars($p['chave']) ?>
                                        </small>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                Salvar permissões
            </button>
            <a href="?page=usuarios&action=listar" class="btn btn-secondary">
                Voltar
            </a>
        </div>
    </form>

    <div id="alert-permissoes" class="alert d-none"></div>

<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form   = document.getElementById('form-permissoes');
    const alertB = document.getElementById('alert-permissoes');

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            alertB.classList.add('d-none');
            alertB.classList.remove('alert-success', 'alert-danger');
            alertB.textContent = '';

            const formData = new FormData(form);

            try {
                const resp = await fetch('?page=usuarios&action=salvarPermissoesAjax', {
                    method: 'POST',
                    body: formData
                });

                const dados = await resp.json();

                if (!resp.ok || dados.error) {
                    alertB.textContent = dados.error || 'Erro ao salvar permissões.';
                    alertB.classList.remove('d-none');
                    alertB.classList.add('alert', 'alert-danger');
                    return;
                }

                alertB.textContent = 'Permissões salvas com sucesso.';
                alertB.classList.remove('d-none');
                alertB.classList.add('alert', 'alert-success');

            } catch (err) {
                alertB.textContent = 'Erro de comunicação com o servidor.';
                alertB.classList.remove('d-none');
                alertB.classList.add('alert', 'alert-danger');
            }
        });
    }

    // Botão "marcar/desmarcar todas" por módulo
    document.querySelectorAll('.btn-toggle-modulo').forEach(btn => {
        btn.addEventListener('click', function () {
            const modulo = this.getAttribute('data-modulo');
            const checks = document.querySelectorAll('.perm-ck[data-modulo="' + modulo + '"]');

            if (!checks.length) return;

            // Se a maioria estiver marcada, desmarca todas; senão, marca todas.
            let marcadas = 0;
            checks.forEach(ch => { if (ch.checked) marcadas++; });

            const marcar = marcadas < checks.length;
            checks.forEach(ch => { ch.checked = marcar; });
        });
    });
});
</script>
