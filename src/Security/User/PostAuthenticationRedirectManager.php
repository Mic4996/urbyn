<?php
namespace App\Security\User;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class PostAuthenticationRedirectManager
{
    private const SESSION_KEY = 'redirect_after_auth';
    private SessionInterface $session;

    public function __construct(RequestStack $requestStack)
    {
        $this->session = $requestStack->getSession();
    }

    /**
     * Salva a URL de redirecionamento na sessão se for relativa (começa com "/").
     */
    public function storeFromRequest(Request $request): void
    {
        $redirect = $request->query->get('redirect');

        if ($redirect && str_starts_with($redirect, '/')) {
            $this->session->set(self::SESSION_KEY, $redirect);
        }
    }

    /**
     * Salva diretamente uma URL de redirecionamento na sessão se for relativa (começa com "/").
     */
    public function store(string $url): void
    {
        if (str_starts_with($url, '/')) {
            $this->session->set(self::SESSION_KEY, $url);
        }
    }

    /**
     * Recupera e limpa a URL de redirecionamento.
     */
    public function consume(): ?string
    {
        $redirect = $this->session->get(self::SESSION_KEY);
        $this->session->remove(self::SESSION_KEY);

        return (is_string($redirect) && str_starts_with($redirect, '/')) ? $redirect : null;
    }

    /**
     * Verifica se existe uma URL de redirecionamento válida salva.
     */
    public function hasRedirect(): bool
    {
        $redirect = $this->session->get(self::SESSION_KEY);
        return is_string($redirect) && str_starts_with($redirect, '/');
    }
}
