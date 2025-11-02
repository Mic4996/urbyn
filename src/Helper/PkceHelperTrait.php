<?php

namespace App\Helper;

/**
 * Trait para gerar e recuperar valores PKCE (code_verifier / code_challenge).
 *
 * Implementa o padrão RFC 7636 usado em OAuth 2.0 (PKCE) para segurança extra.
 */
trait PkceHelperTrait
{
    /**
     * Gera um code_verifier e o armazena usando SessionKeyStore.
     *
     * @param SessionKeyStore $store
     * @param string $key Chave única (ex: 'mp_code_verifier')
     * @param int $ttl Tempo de vida em segundos
     * @return string O code_challenge (para enviar ao OAuth)
     */
    protected function generatePkcePair(SessionKeyStore $store, string $key, int $ttl = 600): string
    {
        // Gera um code_verifier aleatório conforme RFC 7636
        $codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        // Gera o code_challenge (SHA256 + base64url)
        $codeChallenge = rtrim(strtr(
            base64_encode(hash('sha256', $codeVerifier, true)),
            '+/',
            '-_'
        ), '=');

        // Armazena o code_verifier na sessão com tempo de expiração
        $store->set($key, $codeVerifier, $ttl);

        return $codeChallenge;
    }

    /**
     * Recupera e consome o code_verifier salvo anteriormente.
     *
     * @param SessionKeyStore $store
     * @param string $key
     * @return string|null
     */
    protected function consumePkceVerifier(SessionKeyStore $store, string $key): ?string
    {
        return $store->consume($key);
    }
}
