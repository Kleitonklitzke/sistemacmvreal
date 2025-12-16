<h1 class="mb-4">CMV Semanal por Tipo de Categoria</h1>

<form method="get" class="row g-3 mb-4">
    <input type="hidden" name="page" value="relatorios">
    <input type="hidden" name="action" value="cmv_semana">

    <div class="col-md-4">
        <label class="form-label">Semana</label>
        <select name="id_semana" class="form-select" onchange="this.form.submit()">
            <?php foreach ($semanas as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $s['id'] == $idSemana ? 'selected' : '' ?>>
                    <?= date('d/m', strtotime($s['data_inicio'])) ?>
                    a
                    <?= date('d/m/Y', strtotime($s['data_fim'])) ?>
                    - <?= htmlspecialchars($s['descricao'] ?? '') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<form method="post" class="mb-4">
    <input type="hidden" name="id_semana" value="<?= $idSemana ?>">

    <div class="table-responsive mb-3">
        <table class="table align-middle">
            <thead>
            <tr>
                <th>Tipo de Categoria</th>
                <th class="text-end">Custo de consumo (R$)</th>
                <th class="text-end">Vendas (R$)</th>
                <th class="text-end">% CMV</th>
            </tr>
            </thead>
            <tbody>
            <?php
            $linhas = $relatorio['tipos'] ?? [];

            // Garante que todos os tipos apareçam, mesmo sem consumo
            $tiposPorId = [];
            foreach ($tipos as $t) {
                $tiposPorId[$t['id']] = $t['nome'];
            }

            // reindexa resultado por id_tipo
            $resultadoPorTipo = [];
            foreach ($linhas as $linha) {
                $resultadoPorTipo[$linha['id_tipo']] = $linha;
            }
            ?>

            <?php foreach ($tiposPorId as $idTipo => $nomeTipo): ?>
                <?php
                $linha    = $resultadoPorTipo[$idTipo] ?? null;
                $custo    = $linha['custo_consumo'] ?? 0;
                $cmvPct   = $linha['cmv_percent'] ?? null;
                $vendaReg = $vendasSemana[$idTipo]['valor_venda'] ?? 0;
                ?>
                <tr>
                    <td><?= htmlspecialchars($nomeTipo) ?></td>
                    <td class="text-end">
                        <?= number_format($custo, 2, ',', '.') ?>
                    </td>
                    <td class="text-end" style="max-width: 160px;">
                        <input type="text"
                               name="valor_venda[<?= $idTipo ?>]"
                               class="form-control text-end"
                               value="<?= $vendaReg > 0 ? number_format($vendaReg, 2, ',', '.') : '' ?>"
                               placeholder="0,00">
                    </td>
                    <td class="text-end">
                        <?php if (!is_null($cmvPct)): ?>
                            <?= number_format($cmvPct, 2, ',', '.') ?>%
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>

            <?php
            $totais = $relatorio['totais'] ?? [
                'custo_consumo' => 0,
                'venda'         => 0,
                'cmv_percent'   => null
            ];
            ?>
            <tfoot>
            <tr class="fw-bold">
                <td class="text-end">TOTAL</td>
                <td class="text-end">
                    <?= number_format($totais['custo_consumo'], 2, ',', '.') ?>
                </td>
                <td class="text-end">
                    <?= number_format($totais['venda'], 2, ',', '.') ?>
                </td>
                <td class="text-end">
                    <?php if (!is_null($totais['cmv_percent'])): ?>
                        <?= number_format($totais['cmv_percent'], 2, ',', '.') ?>%
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
            </tfoot>
        </table>
    </div>

    <button type="submit" class="btn btn-success">
        Salvar vendas da semana
    </button>
</form>

<p class="text-muted">
    Dica: preencha os valores de venda por tipo de categoria e salve.  
    O sistema recalcula automaticamente o % CMV para cada linha e o total geral.
</p>
