<?php

class SemanasController extends Controller
{
    /**
     * Lista semanas da loja atual.
     */
    public function listar(): void
    {
        requirePermission('cadastros_semanas');
		requireLogin();
        $model   = new Semana();
        $semanas = $model->getAll();

        $this->view->render('semanas/lista', [
            'pageTitle' => 'Semanas de Controle',
            'semanas'   => $semanas,
        ]);
    }

    /**
     * Formulário para nova semana.
     */
    public function nova(): void
    {
        requirePermission('cadastros_semanas');
		requireLogin();

        $semanaModel = new Semana();

        // Sugestão de datas:
        // - se existir última semana, começa no dia seguinte ao fim dela
        // - senão, pega segunda e domingo da semana atual
        $ultima = $semanaModel->getUltimaSemana();

        if ($ultima) {
            $inicioSug = date('Y-m-d', strtotime($ultima['data_fim'] . ' +1 day'));
            $fimSug    = date('Y-m-d', strtotime($inicioSug . ' +6 days'));
        } else {
            // segunda desta semana
            $inicioSug = date('Y-m-d', strtotime('monday this week'));
            // domingo desta semana
            $fimSug    = date('Y-m-d', strtotime('sunday this week'));
        }

        $this->view->render('semanas/form', [
            'pageTitle'          => 'Nova Semana',
            'semana'             => null,
            'dataInicioSugestao' => $inicioSug,
            'dataFimSugestao'    => $fimSug,
        ]);
    }

    /**
     * Formulário para edição de semana existente.
     */
    public function editar(): void
    {
        requirePermission('cadastros_semanas');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID da semana inválido.');
        }

        $semanaModel = new Semana();
        $semana      = $semanaModel->getById($id);

        if (!$semana) {
            die('Semana não encontrada.');
        }

        $this->view->render('semanas/form', [
            'pageTitle'          => 'Editar Semana',
            'semana'             => $semana,
            'dataInicioSugestao' => $semana['data_inicio'],
            'dataFimSugestao'    => $semana['data_fim'],
        ]);
    }

    /**
     * Salva semana (nova ou edição).
     */
    public function salvar(): void
    {
        requirePermission('cadastros_semanas');
		requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=semanas&action=listar');
            exit;
        }

        $id         = $_POST['id'] ?? null;
        $dataInicio = trim($_POST['data_inicio'] ?? '');
        $dataFim    = trim($_POST['data_fim'] ?? '');
        $descricao  = trim($_POST['descricao'] ?? '');

        if ($dataInicio === '' || $dataFim === '') {
            die('Data de início e data de fim são obrigatórias.');
        }

        if (!$this->validarData($dataInicio) || !$this->validarData($dataFim)) {
            die('Datas inválidas.');
        }

        if (strtotime($dataFim) < strtotime($dataInicio)) {
            die('A data de fim não pode ser menor que a data de início.');
        }

        $dados = [
            'data_inicio' => $dataInicio,
            'data_fim'    => $dataFim,
            'descricao'   => $descricao,
        ];

        $semanaModel = new Semana();

        if ($id) {
            $semanaModel->update((int)$id, $dados);
        } else {
            $semanaModel->insert($dados);
        }

        header('Location: ?page=semanas&action=listar');
        exit;
    }

    /**
     * Exclui uma semana.
     */
    public function excluir(): void
    {
        requirePermission('cadastros_semanas');
		requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            die('ID da semana inválido.');
        }

        $semanaModel = new Semana();
        $semana      = $semanaModel->getById($id);

        if (!$semana) {
            die('Semana não encontrada.');
        }

        // Regras extras podem ser adicionadas aqui (ex.: bloquear se tiver compras/contagens).
        $semanaModel->delete($id);

        header('Location: ?page=semanas&action=listar');
        exit;
    }

    /**
     * Helper para validar datas no formato YYYY-MM-DD.
     */
    private function validarData(string $data): bool
    {
        $partes = explode('-', $data);
        if (count($partes) !== 3) {
            return false;
        }

        [$ano, $mes, $dia] = $partes;
        return checkdate((int)$mes, (int)$dia, (int)$ano);
    }
}
