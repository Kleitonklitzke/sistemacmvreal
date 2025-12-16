<h1 class="mb-4">
    <i class="bi bi-exclamation-triangle"></i>
    Relatório de Perdas e Ganhos – Divergências
</h1>

<form method="get" class="row g-3 mb-4">
    <input type="hidden" name="page" value="relatorios">
    <input type="hidden" name="action" value="divergencias">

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

<?php if (empty($dados)): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill"></i>
        Nenhuma divergência encontrada nesta semana. Tudo certo com o estoque ??
    </div>
<?php else: ?>

    <?php
    $qtdGrave = count(array_filter($dados, fn($d) => $d['gravidade'] >= 3));
    $qtdMod   = count(array_filter($dados, fn($d) => $d['gravidade'] == 2));
    $qtdLeve  = count(array_filter($dados, fn($d) => $d['gravidade'] == 1));
    ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-record-fill text-danger fs-2 me-2"></i>
                    <div>
                        <div class="text-muted small">Divergências graves</div>
                        <div class="fs-4"><?= $qtdGrave ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-record-fill text-warning fs-2 me-2"></i>
                    <div>
                        <div class="text-muted small">Divergências moderadas</div>
                        <div class="fs-4"><?= $qtdMod ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-record-fill text-info fs-2 me-2"></i>
                    <div>
                        <div class="text-muted small">Divergências leves</div>
                        <div class="fs-4"><?= $qtdLeve ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="text-muted">
        As linhas estão ordenadas pelos produtos com maior impacto em <strong>R$</strong> primeiro.
        Use este relatório para revisar contagens, compras e possíveis perdas.
    </p>

    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-light">
            <tr>
                <th>Produto</th>
                <th class="text-center">Gravidade</th>
                <th class="text-end">Saldo inicial</th>
                <th class="text-end">Compras</th>
                <th class="text-end">Saldo final</th>
                <th class="text-end">Consumo</th>
                <th class="text-end">Média hist. semana</th>
                <th class="text-end">% divergência</th>
                <th class="text-end">Impacto (R$)</th>
                <th>Detalhes</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($dados as $d): ?>
                <?php
                // classe da linha conforme gravidade
                $rowClass   = '';
                $badgeClass = '';
                $badgeText  = '';

                switch ($d['gravidade']) {
                    case 3:
                        $rowClass   = 'table-danger';
                        $badgeClass = 'bg-danger';
                        $badgeText  = 'Grave';
                        break;
                    case 2:
                        $rowClass   = 'table-warning';
                        $badgeClass = 'bg-warning text-dark';
                        $badgeText  = 'Moderada';
                        break;
                    case 1:
                        $rowClass   = 'table-info';
                        $badgeClass = 'bg-info text-dark';
                        $badgeText  = 'Leve';
                        break;
                    default:
                        $rowClass   = '';
                        $badgeClass = 'bg-secondary';
                        $badgeText  = 'Info';
                        break;
                }
                ?>
                <tr class="<?= $rowClass ?>">
                    <td>
                        <strong><?= htmlspecialchars($d['produto_nome']) ?></strong><br>
                        <small class="text-muted">
                            Setor: <?= htmlspecialchars($d['setor_nome'] ?? '-') ?> |
                            Tipo: <?= htmlspecialchars($d['tipo_nome'] ?? '-') ?> |
                            Categoria: <?= htmlspecialchars($d['categoria_nome'] ?? '-') ?>
                        </small>
                    </td>
                    <td class="text-center">
                        <span class="badge <?= $badgeClass ?>">
                            <?php if ($d['gravidade'] == 3): ?>
                                <i class="bi bi-exclamation-octagon-fill"></i>
                            <?php elseif ($d['gravidade'] == 2): ?>
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            <?php else: ?>
                                <i class="bi bi-info-circle-fill"></i>
                            <?php endif; ?>
                            <?= $badgeText ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <?= number_format($d['saldo_inicial'], 3, ',', '.') . ' ' . htmlspecialchars($d['unidade']) ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($d['compras'], 3, ',', '.') . ' ' . htmlspecialchars($d['unidade']) ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($d['saldo_final'], 3, ',', '.') . ' ' . htmlspecialchars($d['unidade']) ?>
                    </td>
                    <td class="text-end">
                        <?= number_format($d['consumo'], 3, ',', '.') . ' ' . htmlspecialchars($d['unidade']) ?>
                    </td>
                    <td class="text-end">
                        <?php if ($d['media_hist']): ?>
                            <?= number_format($d['media_hist'], 3, ',', '.') . ' ' . htmlspecialchars($d['unidade']) ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if (!is_null($d['percentual'])): ?>
                            <?= ($d['percentual'] >= 0 ? '+' : '') . number_format($d['percentual'], 2, ',', '.') ?>%
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-danger fw-bold">
                        R$ <?= number_format($d['consumo_custo'], 2, ',', '.') ?>
                    </td>
                    <td>
                        <ul class="mb-0 small">
                            <?php foreach ($d['divergencias'] as $msg): ?>
                                <li><?= htmlspecialchars($msg) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
