<?php

class ConfiguracoesController extends Controller
{
    public function cmv(): void
    {
        requirePermission('cadastros_parametros');
		$tipoModel      = new CategoriaTipo();
        $paramModel     = new Parametro();
        $metaTipoModel  = new ParametroCmvTipo();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Meta geral
            $metaGeral = $_POST['meta_geral'] ?? '0';
            $metaGeral = str_replace('.', '', $metaGeral);
            $metaGeral = str_replace(',', '.', $metaGeral);
            $paramModel->set('cmv_meta_geral', $metaGeral);

            // Metas por tipo
            $metasTipos = $_POST['meta_tipo'] ?? [];
            $metaTipoModel->salvarMetas($metasTipos);

            header('Location: ?page=configuracoes&action=cmv&salvo=1');
            exit;
        }

        $tipos      = $tipoModel->getAllAtivos();
        $metasTipos = $metaTipoModel->getMetas();
        $metaGeral  = (float)$paramModel->get('cmv_meta_geral', '0');

        $this->view->render('configuracoes/cmv', [
            'pageTitle' => 'Parâmetros de CMV',
            'tipos'     => $tipos,
            'metasTipos'=> $metasTipos,
            'metaGeral' => $metaGeral,
            'salvo'     => isset($_GET['salvo'])
        ]);
    }
}
