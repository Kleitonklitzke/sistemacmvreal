<?php
$somenteLeitura = $contagem && ($contagem['status'] === 'fechada');
$resumo = $resumo ?? [];

// Nome do setor selecionado
$setorNome = '';
foreach ($setores as $s) {
    if ($s['id'] == $idSetor) {
        $setorNome = $s['nome'];
        break;
    }
}
?>

<h2 class="mb-4"><?= $contagem ? 'Editar Contagem' : 'Nova Contagem' ?></h2>

<form method="post" action="?page=contagens&action=salvar" id="form-contagem">

    <?php if ($contagem): ?>
        <input type="hidden" name="id" value="<?= $contagem['id'] ?>">
    <?php endif; ?>

    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label">Data da contagem</label>
            <input
                type="date"
                name="data"
                id="input-data-cont"
                class="form-control"
                value="<?= htmlspecialchars($contagem['data'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                <?= $somenteLeitura ? 'readonly' : '' ?>
            >
            <div class="text-danger small mt-1 d-none" id="erro-data-semana-cont"></div>
        </div>

        <div class="col-md-4">
            <label class="form-label">Semana</label>
            <select
                name="id_semana"
                id="select-sem-cont"
                class="form-select"
                <?= $somenteLeitura ? 'disabled' : '' ?>
            >
                <?php foreach ($semanas as $s): ?>
                    <?php
                        $inicioISO = $s['data_inicio'];
                        $fimISO    = $s['data_fim'];
                        $inicio    = date('d/m', strtotime($inicioISO));
                        $fim       = date('d/m/Y', strtotime($fimISO));
                        $desc      = htmlspecialchars($s['descricao'] ?? '');
                    ?>
                    <option
                        value="<?= $s['id'] ?>"
                        data-inicio="<?= htmlspecialchars($inicioISO, ENT_QUOTES, 'UTF-8') ?>"
                        data-fim="<?= htmlspecialchars($fimISO, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $s['id'] == $idSemana ? 'selected' : '' ?>
                    >
                        <?= "$inicio a $fim - $desc" ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Setor</label>
            <select
                name="id_setor"
                id="select-set-cont"
                class="form-select"
                <?= $somenteLeitura ? 'disabled' : '' ?>
            >
                <?php foreach ($setores as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $s['id'] == $idSetor ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select" <?= $somenteLeitura ? 'disabled' : '' ?>>
                <option value="aberta"
                    <?= isset($contagem) && $contagem['status'] === 'aberta' ? 'selected' : '' ?>>
                    Aberta
                </option>
                <option value="fechada"
                    <?= isset($contagem) && $contagem['status'] === 'fechada' ? 'selected' : '' ?>>
                    Fechada
                </option>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Observação</label>
        <textarea
            name="observacao"
            class="form-control"
            rows="3"
            <?= $somenteLeitura ? 'readonly' : '' ?>
        ><?= htmlspecialchars($contagem['observacao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <hr>

    <h4 class="mt-3">Itens da contagem (Setor: <?= htmlspecialchars($setorNome) ?>)</h4>

    <?php if (empty($itens)): ?>
        <div class="alert alert-warning mt-3">
            Nenhum produto encontrado para este setor.
        </div>
    <?php else: ?>
        <div class="table-responsive mb-3 mt-3">
            <table class="table align-middle">
                <thead>
                <tr>
                    <th>Produto</th>
                    <th class="text-center">Unid.</th>
                    <th class="text-end">Saldo anterior</th>
                    <th class="text-end">Saldo final</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['produto_nome']) ?></td>

                        <td class="text-center"><?= htmlspecialchars($item['unidade']) ?></td>

                        <td class="text-end">
                            <input
                                type="text"
                                name="saldo_anterior[]"
                                class="form-control text-end"
                                value="<?= number_format($item['saldo_anterior'], 3, ',', '.') ?>"
                                <?= $somenteLeitura ? 'readonly' : '' ?>
                            >
                        </td>

                        <td class="text-end">
                            <input
                                type="text"
                                name="saldo_final[]"
                                class="form-control text-end"
                                value="<?= number_format($item['saldo_final'], 3, ',', '.') ?>"
                                <?= $somenteLeitura ? 'readonly' : '' ?>
                            >
                        </td>

                        <input type="hidden" name="id_produto[]" value="<?= $item['id_produto'] ?>">
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($contagem && !empty($resumo)): ?>
        <hr>
        <h4 class="mt-4">Resumo da contagem (consumo da semana)</h4>

        <div class="table-responsive mb-3 mt-2">
            <table class="table table-sm align-middle">
                <thead>
                <tr>
                    <th>Produto</th>
                    <th class="text-center">Unid.</th>
                    <th class="text-end">Saldo anterior</th>
                    <th class="text-end">Compras (qtd)</th>
                    <th class="text-end">Saldo final</th>
                    <th class="text-end">Consumo (qtd)</th>
                    <th class="text-end">Custo consumo (R$)</th>
                </tr>
                </thead>

                <tbody>
                <?php
                $totalCusto   = 0;
                $totalConsumo = 0;
                ?>
                <?php foreach ($resumo as $r): ?>
                    <?php
                    $totalCusto   += $r['consumo_custo'];
                    $totalConsumo += $r['consumo_qtd'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['produto_nome']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($r['unidade']) ?></td>
                        <td class="text-end"><?= number_format($r['saldo_anterior'], 3, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($r['compras_qtd'], 3, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($r['saldo_final'], 3, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($r['consumo_qtd'], 3, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($r['consumo_custo'], 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

                <tfoot>
                <tr class="fw-bold">
                    <td colspan="5" class="text-end">Totais:</td>
                    <td class="text-end"><?= number_format($totalConsumo, 3, ',', '.') ?></td>
                    <td class="text-end"><?= number_format($totalCusto, 2, ',', '.') ?></td>
                </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>

    <div class="d-flex gap-2">
        <?php if (!$somenteLeitura): ?>
            <button type="submit" class="btn btn-success">Salvar contagem</button>
        <?php endif; ?>

        <a href="?page=contagens&action=listar" class="btn btn-secondary">Voltar</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selSemana   = document.getElementById('select-sem-cont');
    const selSetor    = document.getElementById('select-set-cont');
    const inputData   = document.getElementById('input-data-cont');
    const erroDiv     = document.getElementById('erro-data-semana-cont');
    const form        = document.getElementById('form-contagem');
    const isNova      = <?= $contagem ? 'false' : 'true' ?>;

    // --- Reload ao trocar semana/setor na NOVA contagem (mantém comportamento que já existia) ---
    if (isNova && selSemana && selSetor) {
        function reloadPage() {
            const params = new URLSearchParams();
            params.set('page', 'contagens');
            params.set('action', 'nova');
            params.set('id_semana', selSemana.value);
            params.set('id_setor', selSetor.value);
            window.location = '?' + params.toString();
        }

        selSemana.addEventListener('change', reloadPage);
        selSetor.addEventListener('change', reloadPage);
    }

    // --- Validação de data x semana (frontend) ---
    function validarDataSemanaCont() {
        if (!selSemana || !inputData || !erroDiv) {
            return true;
        }

        const idSemana = selSemana.value;
        const dataStr  = inputData.value;

        if (!idSemana || !dataStr) {
            erroDiv.classList.add('d-none');
            erroDiv.textContent = '';
            inputData.classList.remove('is-invalid');
            return true;
        }

        const optSelected = selSemana.options[selSemana.selectedIndex];
        const inicioISO   = optSelected.getAttribute('data-inicio');
        const fimISO      = optSelected.getAttribute('data-fim');

        if (!inicioISO || !fimISO) {
            erroDiv.classList.add('d-none');
            erroDiv.textContent = '';
            inputData.classList.remove('is-invalid');
            return true;
        }

        const dataCont     = new Date(dataStr + 'T00:00:00');
        const inicioSemana = new Date(inicioISO + 'T00:00:00');
        const fimSemana    = new Date(fimISO + 'T00:00:00');

        if (dataCont < inicioSemana || dataCont > fimSemana) {
            const iniBR = inicioISO.split('-').reverse().join('/');
            const fimBR = fimISO.split('-').reverse().join('/');
            erroDiv.textContent = `A data da contagem precisa estar dentro da semana selecionada (${iniBR} a ${fimBR}).`;
            erroDiv.classList.remove('d-none');
            inputData.classList.add('is-invalid');
            return false;
        }

        erroDiv.classList.add('d-none');
        erroDiv.textContent = '';
        inputData.classList.remove('is-invalid');
        return true;
    }

    if (selSemana) {
        selSemana.addEventListener('change', validarDataSemanaCont);
    }
    if (inputData) {
        inputData.addEventListener('change', validarDataSemanaCont);
        inputData.addEventListener('input', validarDataSemanaCont);
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            // Se estiver em modo somente leitura, não faz nada (não tem botão de salvar mesmo)
            <?php if ($somenteLeitura): ?>
            return true;
            <?php else: ?>
            if (!validarDataSemanaCont()) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
            <?php endif; ?>
        });
    }

    // Validação inicial ao carregar (caso data padrão esteja fora da semana)
    validarDataSemanaCont();
});
</script>
