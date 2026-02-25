<?php

namespace App\Security\CSP;

class DefaultContentSecurityPolicy
{
    public static function getDefaultDirectives(string $domain, ?string $nonce = null): array
    {
        return [
            // Fonte padrão de todos os recursos
            'default-src' => ["'self'"],

            // Scripts — permitimos apenas locais e do domínio necessário, sem 'unsafe-inline' se possível
            'script-src' => [
                "'self'",
                $domain,
                "https://maps.googleapis.com",
                "https://maps.gstatic.com",
                "https://cdn.jsdelivr.net",
                "https://js.stripe.com",
                //"https://embed.tawk.to",
                "data:",
                "'unsafe-inline'", // Idealmente remover no futuro
                "'unsafe-eval'"    // Necessário para Google Maps (remover se não for mais usado)
            ],

            // Estilos inline ainda necessários, mas mantidos no mínimo
            'style-src' => [
                "'self'",
                $domain,
                "https://maps.googleapis.com",
                "https://fonts.googleapis.com",
                "'unsafe-inline'" // Usado por Tailwind e Google Fonts; futuramente substituir por nonce/hash
            ],

            // Regras mais rígidas para style-src-elem (carregamento via <link>)
            'style-src-elem' => [
                "'self'",
                "https://fonts.googleapis.com",
                "https://cdn.jsdelivr.net",
                //"https://*.tawk.to",
                "'unsafe-inline'"
            ],

            // Imagens — inclui data: para ícones embutidos e blobs do Maps
            'img-src' => [
                "'self'",
                $domain,
                "https://lh3.googleusercontent.com",
                "https://maps.googleapis.com",
                "https://maps.gstatic.com",
                "https://placehold.co",
                //"https://cdn.jsdelivr.net",
                //"https://*.tawk.to",
                "data:"
            ],

            // Fontes — apenas locais e Google Fonts
            'font-src' => [
                "'self'",
                "https://fonts.gstatic.com",
                //"https://*.tawk.to",
            ],

            // Requisições XHR/fetch
            'connect-src' => [
                "'self'",
                $domain,
                "https://graph.facebook.com",
                "https://www.facebook.com",
                "https://maps.googleapis.com",
                "https://maps.gstatic.com",
                "wss://*.urbyn.com.br",
                //"https://*.tawk.to",
                //"wss://*.tawk.to",
            ],

            // Manifest
            'manifest-src' => ["'self'", $domain],

            // Frames (iframe) — bem restritivo
            'frame-src' => ["'self'", "https://maps.google.com", "https://www.google.com", "https://js.stripe.com"],

            // Objetos — normalmente deve ser 'none'
            'object-src' => ["'none'"],

            // Previne alteração da base URI
            'base-uri' => ["'self'"],

            // Protege ações de formulário
           /*  'form-action' => [
                "'self'",
                $domain
            ], */
            'form-action' => ["'self'", $domain, "https:", "*.urbyn.com.br"],

            // Evita carregamento automático de arquivos perigosos
            'media-src' => ["'self'"],

            // Bloqueia workers externos (pode liberar depois se necessário)
            'worker-src' => ["'self'"],
        ];


/*         return [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-$nonce'", "'unsafe-eval'", "'unsafe-inline'",  $domain],
            'style-src' => ["'self'", "https://maps.googleapis.com", $domain, "'unsafe-eval'", "'unsafe-inline'"],
            'style-src-elem' => ["'self'", "https://fonts.googleapis.com", $domain, "'unsafe-eval'", "'unsafe-inline'"],
            'img-src' => ["'self'", "https://lh3.googleusercontent.com", "https://maps.googleapis.com", "https://maps.gstatic.com", "data:", $domain],
            'font-src' => ["'self'", "https://fonts.googleapis.com", "https://fonts.gstatic.com", "https:", "*.urbyn.com.br"],
            'connect-src' => ["'self'", "https://maps.googleapis.com", "*.urbyn.com.br"],
            'manifest-src' => ["'self'", $domain],
            'frame-src' => ["'self'"], // "'none'"
            'object-src' => ["'self'"], // "'none'"
            'base-uri' => ["'self'"],
            'form-action' => ["'self'", $domain, "https:", "*.urbyn.com.br"],
        ]; */
    }
}
