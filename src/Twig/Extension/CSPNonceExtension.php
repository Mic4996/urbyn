<?php

namespace App\Twig\Extension;

use App\Security\CSP\CSPNonceProvider;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class CSPNonceExtension extends AbstractExtension
{
    private CSPNonceProvider $nonceProvider;

    public function __construct(CSPNonceProvider $nonceProvider)
    {
        $this->nonceProvider = $nonceProvider;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('csp_nonce', [$this->nonceProvider, 'getNonce']),
        ];
    }
}
