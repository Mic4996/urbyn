<?php

namespace App\Security\CSP;

class ContentSecurityPolicyBuilder
{
    private array $directives = [];

    public function addDirective(string $directive, array $sources): self
    {
        $this->directives[$directive] = $sources;
        return $this;
    }

    public function appendSource(string $directive, string $source): self
    {
        $this->directives[$directive][] = $source;
        return $this;
    }

    public function build(): string
    {
        $parts = [];

        foreach ($this->directives as $directive => $sources) {
            $parts[] = $directive . ' ' . implode(' ', array_unique($sources));
        }

        return implode('; ', $parts);
    }

    /**
     * Retorna as diretivas como array associativo.
     */
    public function toArray(): array
    {
        return $this->directives;
    }
}
