<?php

namespace App\Security\CSP;

use App\Security\CSP\ContentSecurityPolicyBuilder;
use App\Security\CSP\DefaultContentSecurityPolicy;

class ContentSecurityPolicyService
{

    public function __construct(
        private readonly DefaultContentSecurityPolicy $defaultPolicy
    ) {}

    public function buildPolicy(?string $nonce = null, array $customDirectives = []): string
    {
        $default = $this->defaultPolicy->getDefaultDirectives($nonce);
        $merged = [];

/*         foreach ($default as $directive => $values) {
            $merged[$directive] = array_unique(array_merge(
                $values,
                $customDirectives[$directive] ?? []
            ));
        } */
        foreach ($default as $directive => $defaultValues) {
            $customValues = $customDirectives[$directive] ?? [];
        
            // Remove 'nonce-...' se 'unsafe-inline' estiver presente
            if (($directive === 'script-src' || $directive === 'style-src' || $directive === 'style-src-elem') && in_array("'unsafe-inline'", $customValues, true)) {
                $defaultValues = array_filter($defaultValues, fn($val) => !str_starts_with($val, "'nonce-"));
            }
        
            $merged[$directive] = array_unique(array_merge($defaultValues, $customValues));
        }

        // Adiciona diretivas que estão apenas nos custom
        foreach ($customDirectives as $directive => $values) {
            if (!isset($merged[$directive])) {
                $merged[$directive] = $values;
            }
        }

        $builder = new ContentSecurityPolicyBuilder();
        foreach ($merged as $directive => $values) {
            $values = is_array($values) ? $values : [$values];
            $builder->addDirective($directive, $values);
        }

        return $builder->build();
    }
}
