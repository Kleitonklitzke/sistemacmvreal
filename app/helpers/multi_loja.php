<?php

/**
 * Helper opcional para retornar dados de loja da sessão.
 *
 * Neste momento, NÃO redefinimos idLojaAtual() aqui para evitar conflito
 * com app/helpers/auth.php, que é onde toda a lógica de loja atual está.
 *
 * Se no futuro você quiser guardar mais informações da loja em sessão
 * (nome, cidade, etc.), pode usar essa função.
 */
function lojaAtual(): ?array
{
    return $_SESSION['loja_atual'] ?? null;
}
