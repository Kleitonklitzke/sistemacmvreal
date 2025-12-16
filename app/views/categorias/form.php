<h1 class="mb-4">
    <?= $categoria ? 'Editar Categoria' : 'Nova Categoria' ?>
</h1>

<form method="post" action="?page=categorias&action=salvar">
    <?php if (!empty($categoria['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$categoria['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input
            type="text"
            name="nome"
            class="form-control"
            value="<?= htmlspecialchars($categoria['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Tipo (para resumo)</label>
        <select name="tipo_resumo" class="form-select" required>
            <option value="">Selecione...</option>

            <?php
            // $tipos vem do controller: CategoriaTipo::getAllAtivos()
            $sel = $categoria['tipo_resumo'] ?? null;

            if (!empty($tipos)):
                foreach ($tipos as $tipo):
                    $idTipo   = (int)$tipo['id'];
                    $nomeTipo = htmlspecialchars($tipo['nome'], ENT_QUOTES, 'UTF-8');
                    $selected = ($sel == $idTipo) ? 'selected' : '';
                    ?>
                    <option value="<?= $idTipo ?>" <?= $selected ?>>
                        <?= $nomeTipo ?>
                    </option>
                <?php
                endforeach;
            endif;
            ?>
        </select>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=categorias&action=listar" class="btn btn-secondary">Voltar</a>
</form>
