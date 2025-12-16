<?php
require_once __DIR__ . '/../config/config.php';

$page   = $_GET['page']   ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

// Páginas que não exigem login
$publicPages = [
    'auth' => ['login']
];

if (!isset($_SESSION['usuario'])) {
    // Se não logado, só pode acessar login
    if (!isset($publicPages[$page]) || !in_array($action, $publicPages[$page])) {
        header('Location: ?page=auth&action=login');
        exit;
    }
}

try {

    switch ($page) {
        case 'auth':
            $controller = new AuthController();
            break;

        case 'dashboard':
            $controller = new DashboardController();
            break;

        case 'contagens':
            $controller = new ContagensController();
            break;

        case 'produtos':
            $controller = new ProdutosController();
            break;

        case 'categorias':
            $controller = new CategoriasController();
            break;

        case 'categoria_tipos':
            $controller = new CategoriaTiposController();
            break;

        case 'setores':
            $controller = new SetoresController();
            break;

        case 'unidades':
            $controller = new UnidadesController();
            break;

        case 'semanas':
            $controller = new SemanasController();
            break;

        case 'compras':
            $controller = new ComprasController();
            break;

        case 'fornecedores':       // ?? NOVO CASE
            $controller = new FornecedoresController();
            break;
        
        case 'usuarios': // <<< NOVO
            $controller = new UsuariosController();
            break;
			
        case 'relatorios':
            $controller = new RelatoriosController();
            break;

        case 'configuracoes':
            $controller = new ConfiguracoesController();
            break;

        case 'lojas':
            $controller = new LojasController();
            break;

        default:
            $controller = new DashboardController();
            break;
    }

    if (!method_exists($controller, $action)) {
        throw new RuntimeException("Ação inválida: {$action}");
    }

    $controller->$action();

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Erro no sistema</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
