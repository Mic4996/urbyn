<?php

namespace App\Security\CSP;

class DefaultContentSecurityPolicy
{
    private string $appDomain;
    private string $appDomainName;

    public function __construct(string $appDomain, string $appDomainName)
    {
        $this->appDomain = $appDomain;
        $this->appDomainName = $appDomainName;
    }

    public function getDefaultDirectives(?string $nonce = null): array
    {
        return [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-$nonce'", $this->appDomain],
            'style-src' => ["'self'", "https://maps.googleapis.com", $this->appDomain, "'nonce-$nonce'"],
            'style-src-elem' => ["'self'", "https://fonts.googleapis.com", $this->appDomain, "'nonce-$nonce'"],
            'img-src' => ["'self'", "https://lh3.googleusercontent.com", "https://maps.googleapis.com", "https://maps.gstatic.com", "data:", $this->appDomain],
            'font-src' => ["'self'", "https://fonts.googleapis.com", "https://fonts.gstatic.com", "https:", "*." . $this->appDomainName],
            'connect-src' => ["'self'", "https://maps.googleapis.com", "*." . $this->appDomainName],
            'manifest-src' => ["'self'", $this->appDomain],
            'frame-src' => ["'self'"], // "'none'"
            'object-src' => ["'self'"], // "'none'"
            'base-uri' => ["'self'"],
            'form-action' => ["'self'", $this->appDomain, "https:", "*." . $this->appDomainName],
        ];
    }
}
