<h1 class="mb-4">
    <?= $produto ? "Editar Produto" : "Novo Produto" ?>
</h1>

<form method="post" action="?page=produtos&action=salvar">

    <?php if ($produto): ?>
        <input type="hidden" name="id" value="<?= $produto['id'] ?>">
        <input type="hidden" name="unidade_original" value="<?= htmlspecialchars($produto['unidade']) ?>">
    <?php else: ?>
        <input type="hidden" name="unidade_original" value="">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nome</label>
        <input type="text" name="nome" class="form-control"
               value="<?= $produto['nome'] ?? '' ?>" required>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <label class="form-label">Categoria</label>
            <div class="input-group">
                <select name="id_categoria" id="select-categoria" class="form-select" required>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($produto && $produto['id_categoria'] == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-secondary" id="btn-nova-categoria">+</button>
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label">Setor</label>
            <div class="input-group">
                <select name="id_setor" id="select-setor" class="form-select">
                    <option value="">(Sem setor)</option>
                    <?php foreach ($setores as $s): ?>
                        <option value="<?= $s['id'] ?>"
                            <?= ($produto && $produto['id_setor'] == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-secondary" id="btn-novo-setor">+</button>
            </div>
            <div class="form-text">
                Usado depois para separar contagens por equipe (cozinha, bar, caixa etc.).
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label">Unidade</label>
            <div class="input-group">
                <select name="id_unidade" id="select-unidade" class="form-select">
                    <option value="">Selecione...</option>
                    <?php foreach ($unidades as $u): ?>
                        <option value="<?= $u['id'] ?>"
                            <?= ($produto && $produto['id_unidade'] == $u['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nome']) ?> (<?= htmlspecialchars($u['sigla']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-secondary" id="btn-nova-unidade">+</button>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Custo atual</label>
        <input type="number" step="0.0001" name="custo_atual" class="form-control"
               value="<?= $produto['custo_atual'] ?? '0.0000' ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Código externo (Stor)</label>
        <input type="text" name="codigo_externo" class="form-control"
               value="<?= $produto['codigo_externo'] ?? '' ?>">
    </div>

    <button type="submit" class="btn btn-success">Salvar</button>
    <a href="?page=produtos&action=listar" class="btn btn-secondary">Voltar</a>
</form>

<!-- Modal nova categoria -->
<div class="modal fade" id="modalCategoria" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="form-nova-categoria">
      <div class="modal-header">
        <h5 class="modal-title">Nova categoria</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" name="nome" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tipo</label>
            <select name="tipo" class="form-select">
                <option value="comida">Comida</option>
                <option value="bebida">Bebida</option>
                <option value="embalagem">Embalagem</option>
                <option value="limpeza">Limpeza</option>
                <option value="outros">Outros</option>
            </select>
        </div>
        <div class="alert alert-danger d-none" id="erro-categoria"></div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="submit" class="btn btn-primary">Salvar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal novo setor -->
<div class="modal fade" id="modalSetor" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="form-novo-setor">
      <div class="modal-header">
        <h5 class="modal-title">Novo setor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Nome do setor</label>
            <input type="text" name="nome" class="form-control" required>
        </div>
        <div class="alert alert-danger d-none" id="erro-setor"></div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Salvar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal nova unidade -->
<div class="modal fade" id="modalUnidade" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="form-nova-unidade">
      <div class="modal-header">
        <h5 class="modal-title">Nova unidade</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" name="nome" class="form-control" placeholder="Ex.: Quilograma" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Sigla</label>
            <input type="text" name="sigla" class="form-control" placeholder="Ex.: kg" required>
        </div>
        <div class="alert alert-danger d-none" id="erro-unidade"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Salvar</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ====== Modal Unidade ======
    const btnNovaUnidade = document.getElementById('btn-nova-unidade');
    const modalUnidadeEl = document.getElementById('modalUnidade');
    const modalUnidade = new bootstrap.Modal(modalUnidadeEl);
    const formUnidade = document.getElementById('form-nova-unidade');
    const erroUnidade = document.getElementById('erro-unidade');
    const selectUnidade = document.getElementById('select-unidade');

    if (btnNovaUnidade) {
        btnNovaUnidade.addEventListener('click', () => {
            formUnidade.reset();
            erroUnidade.classList.add('d-none');
            erroUnidade.textContent = '';
            modalUnidade.show();
        });
    }

    formUnidade.addEventListener('submit', async function (e) {
        e.preventDefault();
        erroUnidade.classList.add('d-none');
        erroUnidade.textContent = '';

        const formData = new FormData(formUnidade);

        try {
            const resp = await fetch('?page=produtos&action=salvarUnidadeAjax', {
                method: 'POST',
                body: formData
            });

            const dados = await resp.json();

            if (!resp.ok || dados.error) {
                erroUnidade.textContent = dados.error || 'Erro ao salvar unidade.';
                erroUnidade.classList.remove('d-none');
                return;
            }

            const opt = document.createElement('option');
            opt.value = dados.id;
            opt.textContent = `${dados.nome} (${dados.sigla})`;
            selectUnidade.appendChild(opt);
            selectUnidade.value = dados.id;

            modalUnidade.hide();

        } catch (err) {
            erroUnidade.textContent = 'Erro de comunicação com o servidor.';
            erroUnidade.classList.remove('d-none');
        }
    });

    // ====== Modal Categoria ======
    const btnNovaCategoria = document.getElementById('btn-nova-categoria');
    const modalCategoriaEl = document.getElementById('modalCategoria');
    const modalCategoria = new bootstrap.Modal(modalCategoriaEl);
    const formCategoria = document.getElementById('form-nova-categoria');
    const erroCategoria = document.getElementById('erro-categoria');
    const selectCategoria = document.getElementById('select-categoria');

    if (btnNovaCategoria) {
        btnNovaCategoria.addEventListener('click', () => {
            formCategoria.reset();
            erroCategoria.classList.add('d-none');
            erroCategoria.textContent = '';
            modalCategoria.show();
        });
    }

    formCategoria.addEventListener('submit', async function (e) {
        e.preventDefault();
        erroCategoria.classList.add('d-none');
        erroCategoria.textContent = '';

        const formData = new FormData(formCategoria);

        try {
            const resp = await fetch('?page=produtos&action=salvarCategoriaAjax', {
                method: 'POST',
                body: formData
            });

            const dados = await resp.json();

            if (!resp.ok || dados.error) {
                erroCategoria.textContent = dados.error || 'Erro ao salvar categoria.';
                erroCategoria.classList.remove('d-none');
                return;
            }

            const opt = document.createElement('option');
            opt.value = dados.id;
            opt.textContent = dados.nome;

            selectCategoria.appendChild(opt);
            selectCategoria.value = dados.id;

            modalCategoria.hide();

        } catch (err) {
            erroCategoria.textContent = 'Erro de comunicação com o servidor.';
            erroCategoria.classList.remove('d-none');
        }
    });

    // ====== Modal Setor ======
    const btnNovoSetor = document.getElementById('btn-novo-setor');
    const modalSetorEl = document.getElementById('modalSetor');
    const modalSetor = new bootstrap.Modal(modalSetorEl);
    const formSetor = document.getElementById('form-novo-setor');
    const erroSetor = document.getElementById('erro-setor');
    const selectSetor = document.getElementById('select-setor');

    if (btnNovoSetor) {
        btnNovoSetor.addEventListener('click', () => {
            formSetor.reset();
            erroSetor.classList.add('d-none');
            erroSetor.textContent = '';
            modalSetor.show();
        });
    }

    formSetor.addEventListener('submit', async function (e) {
        e.preventDefault();
        erroSetor.classList.add('d-none');
        erroSetor.textContent = '';

        const formData = new FormData(formSetor);

        try {
            const resp = await fetch('?page=produtos&action=salvarSetorAjax', {
                method: 'POST',
                body: formData
            });

            const dados = await resp.json();

            if (!resp.ok || dados.error) {
                erroSetor.textContent = dados.error || 'Erro ao salvar setor.';
                erroSetor.classList.remove('d-none');
                return;
            }

            const opt = document.createElement('option');
            opt.value = dados.id;
            opt.textContent = dados.nome;

            selectSetor.appendChild(opt);
            selectSetor.value = dados.id;

            modalSetor.hide();

        } catch (err) {
            erroSetor.textContent = 'Erro de comunicação com o servidor.';
            erroSetor.classList.remove('d-none');
        }
    });
});
</script>
