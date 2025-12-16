<h1 class="mb-4">Parâmetros de CMV</h1>

<?php if (!empty($salvo)): ?>
    <div class="alert alert-success">Parâmetros salvos com sucesso.</div>
<?php endif; ?>

<form method="post" class="mb-4">

    <div class="card mb-4">
        <div class="card-header">
            Meta geral de CMV
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="col-form-label">Meta geral (%)</label>
                </div>
                <div class="col-auto">
                    <input type="text"
                           name="meta_geral"
                           class="form-control text-end"
                           style="width: 120px;"
                           value="<?= $metaGeral > 0 ? number_format($metaGeral, 2, ',', '.') : '' ?>"
                           placeholder="0,00">
                </div>
                <div class="col-auto">
                    <span class="form-text">
                        Ex.: 35,00 significa CMV alvo de 35% no total.
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            Metas por tipo de categoria
        </div>
        <div class="card-body">
            <?php if (empty($tipos)): ?>
                <div class="alert alert-warning">
                    Nenhum tipo de categoria cadastrado.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Tipo de Categoria</th>
                                <th class="text-end">Meta de CMV (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tipos as $t): ?>
                                <?php
                                    $metaTipo = $metasTipos[$t['id']] ?? 0;
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['nome']) ?></td>
                                    <td class="text-end" style="max-width: 140px;">
                                        <input type="text"
                                               name="meta_tipo[<?= $t['id'] ?>]"
                                               class="form-control text-end"
                                               value="<?= $metaTipo > 0 ? number_format($metaTipo, 2, ',', '.') : '' ?>"
                                               placeholder="0,00">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted mb-0">
                    Dica: coloque metas diferentes para bebidas, comidas, embalagens, etc.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-3">
        <button type="submit" class="btn btn-success">Salvar parâmetros</button>
    </div>
</form>
