<?php

/**
 * Detecta a loja atual pelo subdomínio.
 *
 * Exemplos:
 *  - labella.cmvreal.com.br   => slug = 'labella'
 *  - pizzariax.cmvreal.com.br => slug = 'pizzariax'
 *
 * Retorno:
 *  - int id da loja, se encontrar
 *  - 1 em ambiente local (localhost / 127.0.0.1) como fallback
 *  - null se não for possível detectar (ex.: domínio raiz em produção)
 */
function detectarLojaPeloSubdominio(): ?int
{
    $host = $_SERVER['HTTP_HOST'] ?? '';

    // 1) Ambiente local: usa loja 1 por padrão
    if (str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1')) {
        return 1;
    }

    /**
     * 2) Domínios raiz do sistema (ajuste para o seu domínio real em produção)
     *
     * Exemplo:
     *  - cmvreal.com.br
     *  - www.cmvreal.com.br
     *
     * Esses hosts representam o "painel principal" (super admin),
     * sem uma loja específica atrelada.
     */
    $dominiosRaiz = [
        'cmvreal.com.br',
        'www.cmvreal.com.br',
    ];

    if (in_array($host, $dominiosRaiz, true)) {
        return null;
    }

    // 3) Quebra host em partes para identificar o subdomínio
    $partes = explode('.', $host);

    // Se tiver menos de 3 partes, provavelmente não há subdomínio (ex.: cmvreal.com.br)
    if (count($partes) < 3) {
        return null;
    }

    // Primeiro elemento é o subdomínio (labella, pizzariax, etc.)
    $slug = $partes[0];

    // Evita tratar "www" como subdomínio de loja
    if ($slug === 'www') {
        return null;
    }

    // 4) Busca a loja pelo slug no banco
    $db = Database::getInstance();

    $stmt = $db->prepare("
        SELECT id
        FROM lojas
        WHERE slug  = ?
          AND ativo = 1
        LIMIT 1
    ");
    $stmt->execute([$slug]);

    $row = $stmt->fetch();

    if ($row) {
        return (int)$row['id'];
    }

    // Não encontrou loja com esse slug — em produção é melhor retornar null
    return null;
}
