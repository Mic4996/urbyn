<?php

namespace App\Helper;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Armazena valores temporários na sessão (ex: code_verifier, state, tokens temporários).
 * Pode ser usada em fluxos OAuth, callbacks externos, ou outros redirecionamentos seguros.
 */
class SessionKeyStore
{
    private SessionInterface $session;
    private const PREFIX = 'app.secure_keys.';

    public function __construct(RequestStack $requestStack)
    {
        $this->session = $requestStack->getSession();
    }

    /**
     * Define uma chave temporária.
     * 
     * @param string $key
     * @param mixed $value
     * @param int|null $ttl Segundos até expirar (opcional)
     */
    public function set(string $key, mixed $value, ?int $ttl = null): void
    {
        $data = ['value' => $value];
        if ($ttl) {
            $data['expires_at'] = time() + $ttl;
        }

        $this->session->set(self::PREFIX . $key, $data);
    }

    /**
     * Recupera uma chave (sem removê-la).
     */
    public function get(string $key): mixed
    {
        $data = $this->session->get(self::PREFIX . $key);
        if (!$data) {
            return null;
        }

        if (isset($data['expires_at']) && time() > $data['expires_at']) {
            $this->remove($key);
            return null;
        }

        return $data['value'] ?? null;
    }

    /**
     * Recupera e remove a chave (útil para uso único, como code_verifier).
     */
    public function consume(string $key): mixed
    {
        $value = $this->get($key);
        $this->remove($key);
        return $value;
    }

    /**
     * Remove uma chave manualmente.
     */
    public function remove(string $key): void
    {
        $this->session->remove(self::PREFIX . $key);
    }

    /**
     * Verifica se uma chave existe e ainda é válida.
     */
    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }
}
