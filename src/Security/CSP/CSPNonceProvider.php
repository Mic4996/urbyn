<?php

namespace App\Security\CSP;

use Symfony\Component\HttpFoundation\RequestStack;

class CSPNonceProvider
{
    private RequestStack $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function getNonce(): ?string
    {
        $nonce = $this->requestStack->getSession()->get('nonce');
        return $nonce;
    }
}
