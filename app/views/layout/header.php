<?php
// Se o controller enviar $pageTitle, usa, senão usa padrão
$pageTitle = $pageTitle ?? 'CMV Pizzaria';
$u = usuarioLogado();
// Define o nome que aparece na navbar
$nomeLojaMenu = 'CMV Pizzaria';

if ($u) {
    try {
        $lojaModel = new Loja();
        $loja = $lojaModel->getById(idLojaAtual());

        if ($loja) {
            if (!empty($loja['slug'])) {
                $nomeLojaMenu = ucfirst($loja['slug']);
            } elseif (!empty($loja['nome'])) {
                $nomeLojaMenu = $loja['nome'];
            }
        }
    } catch (Throwable $e) {
        // se der erro, mantém o default
    }
}

// Se tiver usuário logado, já calcula alguns flags de menu
$canMenuRelatorios = false;
$canMenuCadastros  = false;

if ($u) {
    // Menu Relatórios: qualquer permissão de relatórios já habilita o menu
    $canMenuRelatorios =
        hasPermission('relatorios_ver') ||
        hasPermission('relatorios_cmv') ||
        hasPermission('relatorios_diverg') ||
        hasPermission('relatorios_consumo_produtos') ||
        !empty($u['is_admin']) ||
        isSuperUser();

    // Menu Cadastros: qualquer permissão de cadastro já habilita o menu
    $canMenuCadastros =
        hasPermission('cadastros_produtos') ||
        hasPermission('cadastros_fornecedores') ||
        hasPermission('cadastros_categorias') ||
        hasPermission('cadastros_tipos_categoria') ||
        hasPermission('cadastros_setores') ||
        hasPermission('cadastros_unidades') ||
        hasPermission('cadastros_semanas') ||
        hasPermission('cadastros_parametros') ||
        hasPermission('usuarios_gerenciar') ||
        !empty($u['is_admin']) ||
        isSuperUser();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <!-- Seu CSS principal (usando BASE_URL) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">

    <!-- Chart.js dentro do head -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>

<?php if ($u): ?>	
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">

        <!-- LOGO + NOME DO SISTEMA (CANTO ESQUERDO) -->
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/?page=dashboard">
            <img src="<?= BASE_URL ?>/assets/img/logo_cmv.png"
                 alt="CMV Pizzaria"
                 height="40"
                 class="me-2">
            <span><?= htmlspecialchars($nomeLojaMenu) ?></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div id="navbarMain" class="collapse navbar-collapse">
            <!-- Menu da esquerda -->
            <ul class="navbar-nav me-auto">
				<li class="nav-item">
					<a class="nav-link" href="<?= BASE_URL ?>/?page=dashboard">Dashboard</a>
				</li>

				<?php if (hasPermission('contagens_gerenciar')): ?>
					<li class="nav-item">
						<a class="nav-link" href="<?= BASE_URL ?>/?page=contagens&action=listar">
							Contagens
						</a>
					</li>
				<?php endif; ?>

				<?php if (hasPermission('compras_gerenciar')): ?>
					<li class="nav-item">
						<a class="nav-link" href="<?= BASE_URL ?>/?page=compras&action=listar">
							Compras
						</a>	
					</li>
				<?php endif; ?>

                <?php if ($canMenuRelatorios): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Relatórios</a>
                        <ul class="dropdown-menu">
                            <?php if (hasPermission('relatorios_cmv')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=relatorios&action=cmv_semana">
                                        CMV Semana
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=relatorios&action=cmv_mensal">
                                        CMV Mensal
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('relatorios_diverg')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=relatorios&action=divergencias">
                                        Perdas e Ganhos
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('relatorios_consumo_produtos')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=relatorios&action=consumo_produtos">
                                        Consumo de Produtos
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($canMenuCadastros): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Cadastros</a>
                        <ul class="dropdown-menu">

                            <?php if (hasPermission('cadastros_produtos')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=produtos&action=listar">
                                        Produtos
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_fornecedores')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=fornecedores&action=listar">
                                        Fornecedores
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_categorias')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=categorias&action=listar">
                                        Categorias
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_tipos_categoria')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=categoria_tipos&action=listar">
                                        Tipos de Categoria
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_setores')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=setores&action=listar">
                                        Setores
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_unidades')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=unidades&action=listar">
                                        Unidades
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_semanas')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=semanas&action=listar">
                                        Semanas
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('cadastros_parametros')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=configuracoes&action=cmv">
                                        Parâmetros
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermission('usuarios_gerenciar')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>/?page=usuarios&action=listar">
                                        Usuários
                                    </a>
                                </li>
                            <?php endif; ?>

                        </ul>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Menu da direita (Admin + usuário) -->
            <ul class="navbar-nav ms-auto">
                <?php if (isSuperUser()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            Admin do Sistema
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/?page=lojas&action=listar">
                                    Lojas
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle"></i>
                        <?= htmlspecialchars($u['nome']) ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/?page=auth&action=logout" class="btn btn-outline-light btn-sm">
                        Sair
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="container mb-4">
