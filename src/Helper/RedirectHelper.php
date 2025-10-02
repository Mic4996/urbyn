<?php

namespace App\Helper;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class RedirectHelper
{
    private const SESSION_KEY = 'redirect_after';
    private SessionInterface $session;

    public function __construct(RequestStack $requestStack)
    {
        $this->session = $requestStack->getSession();
    }

    /**
     * Salva a URL de redirecionamento na sessão.
     * Pode receber uma Request ou uma string com a URL.
     * @param Request|string $data
     * @return void
     */
    public function save(Request|string $data): void
    {
        $url = null;
        if ($data instanceof Request) {
            $url = $data->query->get('redirect') ?? $data->request->get('redirect');
        } else {
            $url = $data;
        }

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
