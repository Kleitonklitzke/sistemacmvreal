<?php

class View
{
    /**
     * Renderiza uma view dentro do layout padrão (header + footer)
     *
     * @param string $template ex.: 'dashboard/index'
     * @param array  $data     variáveis que serão usadas na view
     */
    public function render(string $template, array $data = []): void
    {
        $viewFile = APP_PATH . '/views/' . $template . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException("View não encontrada: {$viewFile}");
        }

        // Torna as chaves do array em variáveis
        extract($data);

        // Inclui layout padrão
        require APP_PATH . '/views/layout/header.php';
        require $viewFile;
        require APP_PATH . '/views/layout/footer.php';
    }

    /**
     * Resposta JSON (vamos usar depois nas chamadas Ajax)
     */
    public function json($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
    }
}
