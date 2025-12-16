<?php
$isEdit = !empty($compra['id']);
?>

<h1 class="mb-4">
    <?= $isEdit ? 'Editar Compra' : 'Nova Compra' ?>
</h1>

<form method="post" action="?page=compras&action=salvar" id="form-compra">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$compra['id'] ?>">
    <?php endif; ?>

    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label">Data da compra</label>
            <input
                type="date"
                name="data"
                id="input-data-compra"
                class="form-control"
                value="<?= htmlspecialchars($compra['data'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                required
            >
            <div class="text-danger small mt-1 d-none" id="erro-data-semana"></div>
        </div>

        <div class="col-md-4">
            <label class="form-label">Semana</label>
            <select name="id_semana" id="select-semana" class="form-select" required>
                <option value="">Selecione...</option>
                <?php
                $idSemanaAtual = $compra['id_semana'] ?? null;
                foreach ($semanas as $s):
                    $id  = (int)$s['id'];
                    $iniISO = $s['data_inicio'];
                    $fimISO = $s['data_fim'];
                    $ini = date('d/m/Y', strtotime($iniISO));
                    $fim = date('d/m/Y', strtotime($fimISO));
                    $desc = $s['descricao'] ?: ($ini . ' a ' . $fim);
                    $sel  = ($idSemanaAtual == $id) ? 'selected' : '';
                    ?>
                    <option value="<?= $id ?>"
                            data-inicio="<?= htmlspecialchars($iniISO, ENT_QUOTES, 'UTF-8') ?>"
                            data-fim="<?= htmlspecialchars($fimISO, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $sel ?>>
                        <?= $desc ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-5">
            <label class="form-label">Fornecedor</label>
            <div class="input-group">
                <select name="id_fornecedor" id="select-fornecedor" class="form-select">
                    <option value="">(Opcional) Selecione um fornecedor</option>
                    <?php
                    $idFornecedorAtual = $compra['id_fornecedor'] ?? null;
                    foreach ($fornecedores as $f):
                        $idF   = (int)$f['id'];
                        $nomeF = htmlspecialchars($f['nome'], ENT_QUOTES, 'UTF-8');
                        $sel   = ($idFornecedorAtual == $idF) ? 'selected' : '';
                        ?>
                        <option value="<?= $idF ?>" <?= $sel ?>>
                            <?= $nomeF ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-secondary" id="btn-novo-fornecedor">+</button>
            </div>
            <div class="form-text">
                Cadastre um novo fornecedor rapidamente sem sair desta tela.
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Observações</label>
        <textarea
            name="observacao"
            class="form-control"
            rows="2"
        ><?= htmlspecialchars($compra['observacao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">Itens da compra</h4>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-linha">
            + Adicionar linha
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
            <tr>
                <th style="width: 40%;">Produto</th>
                <th style="width: 15%;">Quantidade</th>
                <th style="width: 20%;">Custo total (R$)</th>
                <th style="width: 15%;">Custo unit. (auto)</th>
                <th style="width: 10%;"></th>
            </tr>
            </thead>
            <tbody id="tabela-itens-compra">
            <?php
            // Prepara linhas com base nos itens existentes ou algumas linhas vazias
            $linhas = [];

            if (!empty($itens)) {
                foreach ($itens as $item) {
                    $linhas[] = [
                        'id_produto'  => $item['id_produto'],
                        'quantidade'  => $item['quantidade'],
                        'custo_total' => $item['custo_total'],
                    ];
                }
            }

            // Garante pelo menos 3 linhas iniciais (pode adicionar mais depois)
            $minLinhas = 3;
            while (count($linhas) < $minLinhas) {
                $linhas[] = [
                    'id_produto'  => null,
                    'quantidade'  => null,
                    'custo_total' => null,
                ];
            }

            foreach ($linhas as $idx => $linha):
                $idProd = $linha['id_produto'];
                $qtd    = $linha['quantidade'];
                $cTotal = $linha['custo_total'];
                $cUnit  = ($qtd && $cTotal) ? $cTotal / $qtd : null;
                ?>
                <tr class="linha-item">
                    <td>
                        <select name="itens[<?= $idx ?>][id_produto]" class="form-select campo-produto">
                            <option value="">Selecione um produto</option>
                            <?php foreach ($produtos as $p): ?>
                                <?php
                                $idP   = (int)$p['id'];
                                $nomeP = htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8');
                                $selP  = ($idProd == $idP) ? 'selected' : '';
                                ?>
                                <option value="<?= $idP ?>" <?= $selP ?>>
                                    <?= $nomeP ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input
                            type="number"
                            step="0.001"
                            min="0"
                            name="itens[<?= $idx ?>][quantidade]"
                            class="form-control campo-qtd"
                            value="<?= $qtd !== null ? htmlspecialchars($qtd, ENT_QUOTES, 'UTF-8') : '' ?>"
                        >
                    </td>
                    <td>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="itens[<?= $idx ?>][custo_total]"
                            class="form-control campo-total"
                            value="<?= $cTotal !== null ? htmlspecialchars($cTotal, ENT_QUOTES, 'UTF-8') : '' ?>"
                        >
                    </td>
                    <td class="campo-unitario text-muted">
                        <?= $cUnit !== null ? 'R$ ' . number_format($cUnit, 2, ',', '.') : '-' ?>
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remover-linha">
                            X
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <button type="submit" class="btn btn-success">
        Salvar Compra
    </button>
    <a href="?page=compras&action=listar" class="btn btn-secondary">
        Voltar
    </a>
</form>

<!-- Modal novo fornecedor -->
<div class="modal fade" id="modalFornecedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-novo-fornecedor">
            <div class="modal-header">
                <h5 class="modal-title">Novo fornecedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nome</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Documento</label>
                    <input type="text" name="documento" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="alert alert-danger d-none" id="erro-fornecedor"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
// ====== Cálculo do custo unitário e adição de linhas ======
function recalcularLinha(tr) {
    const qtdInput   = tr.querySelector('.campo-qtd');
    const totalInput = tr.querySelector('.campo-total');
    const unitCell   = tr.querySelector('.campo-unitario');

    const qtd   = parseFloat(qtdInput && qtdInput.value.replace(',', '.')) || 0;
    const total = parseFloat(totalInput && totalInput.value.replace(',', '.')) || 0;

    if (qtd > 0 && total > 0) {
        const unit = total / qtd;
        unitCell.textContent = 'R$ ' + unit.toFixed(2).replace('.', ',');
    } else {
        unitCell.textContent = '-';
    }
}

// Inicializa listeners nos campos de uma linha
function inicializarListenersLinha(tr) {
    const qtdInput   = tr.querySelector('.campo-qtd');
    const totalInput = tr.querySelector('.campo-total');
    const btnRemover = tr.querySelector('.btn-remover-linha');

    if (qtdInput) {
        qtdInput.addEventListener('input', function () {
            recalcularLinha(tr);
        });
    }
    if (totalInput) {
        totalInput.addEventListener('input', function () {
            recalcularLinha(tr);
        });
    }
    if (btnRemover) {
        btnRemover.addEventListener('click', function () {
            const tbody = document.getElementById('tabela-itens-compra');
            if (tbody.querySelectorAll('tr.linha-item').length > 1) {
                tr.remove();
            } else {
                const selects = tr.querySelectorAll('select');
                const inputs  = tr.querySelectorAll('input');
                selects.forEach(s => s.value = '');
                inputs.forEach(i => i.value = '');
                recalcularLinha(tr);
            }
        });
    }
}

// ====== Validação de data vs semana (frontend) ======
function validarDataSemanaFront() {
    const selectSemana = document.getElementById('select-semana');
    const inputData    = document.getElementById('input-data-compra');
    const erroDiv      = document.getElementById('erro-data-semana');

    if (!selectSemana || !inputData || !erroDiv) {
        return true;
    }

    const idSemana = selectSemana.value;
    const dataCompraStr = inputData.value;

    // Sem semana ou sem data -> não valida (backend ainda cuida disso)
    if (!idSemana || !dataCompraStr) {
        erroDiv.classList.add('d-none');
        erroDiv.textContent = '';
        inputData.classList.remove('is-invalid');
        return true;
    }

    const optSelected = selectSemana.options[selectSemana.selectedIndex];
    const inicioISO = optSelected.getAttribute('data-inicio');
    const fimISO    = optSelected.getAttribute('data-fim');

    if (!inicioISO || !fimISO) {
        erroDiv.classList.add('d-none');
        erroDiv.textContent = '';
        inputData.classList.remove('is-invalid');
        return true;
    }

    const dataCompra   = new Date(dataCompraStr + 'T00:00:00');
    const inicioSemana = new Date(inicioISO + 'T00:00:00');
    const fimSemana    = new Date(fimISO + 'T00:00:00');

    if (dataCompra < inicioSemana || dataCompra > fimSemana) {
        const iniBR = inicioISO.split('-').reverse().join('/');
        const fimBR = fimISO.split('-').reverse().join('/');
        erroDiv.textContent = `A data da compra precisa estar dentro da semana selecionada (${iniBR} a ${fimBR}).`;
        erroDiv.classList.remove('d-none');
        inputData.classList.add('is-invalid');
        return false;
    }

    erroDiv.classList.add('d-none');
    erroDiv.textContent = '';
    inputData.classList.remove('is-invalid');
    return true;
}

document.addEventListener('DOMContentLoaded', function () {
    // Aplica listeners em todas as linhas iniciais
    document.querySelectorAll('#tabela-itens-compra tr.linha-item').forEach(function (tr) {
        inicializarListenersLinha(tr);
        recalcularLinha(tr);
    });

    // Botão para adicionar nova linha
    const btnAddLinha = document.getElementById('btn-add-linha');
    if (btnAddLinha) {
        btnAddLinha.addEventListener('click', function () {
            const tbody  = document.getElementById('tabela-itens-compra');
            const linhas = tbody.querySelectorAll('tr.linha-item');
            const ultima = linhas[linhas.length - 1];
            const nova   = ultima.cloneNode(true);

            // Define próximo índice pelo name
            const algumInput = nova.querySelector('input, select');
            let idxNovo = linhas.length;

            if (algumInput && algumInput.name) {
                const match = algumInput.name.match(/^itens\[(\d+)]/);
                if (match) {
                    idxNovo = parseInt(match[1], 10) + 1;
                }
            }

            // Atualiza names e limpa valores
            nova.querySelectorAll('input, select').forEach(function (el) {
                if (el.name) {
                    el.name = el.name.replace(/itens\[\d+]/, 'itens[' + idxNovo + ']');
                }
                if (el.tagName === 'SELECT') {
                    el.value = '';
                } else {
                    el.value = '';
                }
            });

            const unitCell = nova.querySelector('.campo-unitario');
            if (unitCell) {
                unitCell.textContent = '-';
            }

            tbody.appendChild(nova);
            inicializarListenersLinha(nova);
        });
    }

    // Listeners para validação de data x semana
    const selectSemana = document.getElementById('select-semana');
    const inputData    = document.getElementById('input-data-compra');
    if (selectSemana) {
        selectSemana.addEventListener('change', validarDataSemanaFront);
    }
    if (inputData) {
        inputData.addEventListener('change', validarDataSemanaFront);
        inputData.addEventListener('input', validarDataSemanaFront);
    }

    // Impede submit se a data estiver fora da semana
    const formCompra = document.getElementById('form-compra');
    if (formCompra) {
        formCompra.addEventListener('submit', function (e) {
            if (!validarDataSemanaFront()) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    }

    // ====== Modal de fornecedor (AJAX) ======
    const btnNovoFornecedor   = document.getElementById('btn-novo-fornecedor');
    const modalFornecedorEl   = document.getElementById('modalFornecedor');
    const formFornecedor      = document.getElementById('form-novo-fornecedor');
    const erroFornecedor      = document.getElementById('erro-fornecedor');
    const selectFornecedor    = document.getElementById('select-fornecedor');

    if (btnNovoFornecedor && modalFornecedorEl && formFornecedor && erroFornecedor && selectFornecedor) {
        const modalFornecedor = new bootstrap.Modal(modalFornecedorEl);

        btnNovoFornecedor.addEventListener('click', function () {
            formFornecedor.reset();
            erroFornecedor.classList.add('d-none');
            erroFornecedor.textContent = '';
            modalFornecedor.show();
        });

        formFornecedor.addEventListener('submit', async function (e) {
            e.preventDefault();
            erroFornecedor.classList.add('d-none');
            erroFornecedor.textContent = '';

            const formData = new FormData(formFornecedor);

            try {
                const resp = await fetch('?page=fornecedores&action=salvarAjax', {
                    method: 'POST',
                    body: formData
                });

                const dados = await resp.json();

                if (!resp.ok || dados.error) {
                    erroFornecedor.textContent = dados.error || 'Erro ao salvar fornecedor.';
                    erroFornecedor.classList.remove('d-none');
                    return;
                }

                const opt = document.createElement('option');
                opt.value = dados.id;
                opt.textContent = dados.nome;
                selectFornecedor.appendChild(opt);
                selectFornecedor.value = dados.id;

                modalFornecedor.hide();

            } catch (err) {
                erroFornecedor.textContent = 'Erro de comunicação com o servidor.';
                erroFornecedor.classList.remove('d-none');
            }
        });
    }
});
</script>
