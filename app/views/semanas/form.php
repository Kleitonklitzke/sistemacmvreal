<h1 class="mb-4">
    <?= $semana ? 'Editar Semana' : 'Nova Semana' ?>
</h1>

<form method="post" action="?page=semanas&action=salvar">

    <?php if (!empty($semana['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$semana['id'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Data de início (segunda-feira)</label>
        <input
            type="date"
            name="data_inicio"
            class="form-control"
            value="<?= htmlspecialchars($dataInicioSugestao ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Data de fim (domingo)</label>
        <input
            type="date"
            name="data_fim"
            class="form-control"
            value="<?= htmlspecialchars($dataFimSugestao ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Descrição (opcional)</label>
        <input
            type="text"
            name="descricao"
            class="form-control"
            value="<?= htmlspecialchars($semana['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Ex.: Semana 01/12/2025 a 07/12/2025"
        >
        <div class="form-text">
            Se deixado em branco, o sistema gera uma descrição automática usando o período.
        </div>
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=semanas&action=listar" class="btn btn-secondary">Voltar</a>
</form>
