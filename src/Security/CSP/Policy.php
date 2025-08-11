<?php

namespace App\Security\CSP;

class Policy {

    public const POLICIES_KEY = 'csp_policies_key';
    public const CSP_QUILL_JS = 'csp_quill_js';
    public const CSP_STRIPE_JS = 'csp_stripe_js';
    public const CSP_GOOGLE_MAP_JS = 'csp_google_map_js';
    public const CSP_GOOGLE_MAP_IFRAME = 'csp_google_map_iframe';
    public const CSP_ALLOW_INLINE = 'csp_allow_inline';
    public const CSP_CHAT_SUPPORT = 'csp_chat_support';

    public static function get(string $name): array {

        $builder = new ContentSecurityPolicyBuilder();

        switch ($name) {
            case self::CSP_CHAT_SUPPORT:
                $builder
                    ->addDirective('connect-src', ['wss://servidor-chat.fly.dev/ws/support'])
                    ->addDirective('default-src', ["'self'"])
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"]);
                break;
            case self::CSP_ALLOW_INLINE:
                $builder
                    ->addDirective('default-src', ["'self'"])
                    ->addDirective('script-src', [
                        "'self'",
                        "'unsafe-inline'",
                        "'unsafe-eval'"
                    ])
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"])
                    ->addDirective('img-src', [
                        "'self'",
                        'data:'
                    ]);
                break;
            case self::CSP_GOOGLE_MAP_JS:
                $builder
                    ->addDirective('default-src', ["'self'"])
                    ->addDirective('script-src', [
                        "'self'",
                        'https://maps.googleapis.com',
                        'https://maps.gstatic.com',
                        "'unsafe-inline'",
                        "'unsafe-eval'"
                    ])
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"])
                    ->addDirective('style-src-elem', [
                        "'self'",
                        'https://fonts.googleapis.com',
                        "'unsafe-inline'"
                    ])
                    ->addDirective('img-src', [
                        "'self'",
                        'data:'
                    ]);
                break;

            case self::CSP_GOOGLE_MAP_IFRAME:
                $builder
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"])
                    ->addDirective('frame-src', [
                        "'self'",
                        'data:',
                        'https://www.google.com/',
                        'https://maps.google.com/'
                    ]);
                break;
            case self::CSP_STRIPE_JS:
                $builder
                    ->addDirective('default-src', ["'self'"])
                    ->addDirective('script-src', [
                        "'self'",
                        'https://js.stripe.com',
                        'https://js.stripe.com/v3/',
                        "'unsafe-inline'",
                        "'unsafe-eval'"
                    ])
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"])
                    ->addDirective('img-src', [
                        "'self'",
                        'data:'
                    ])
                    // frame-src
                    ->addDirective('frame-src', [
                        "'self'",
                        'https://js.stripe.com',
                        'https://hooks.stripe.com'
                    ]);
                break;
            case self::CSP_QUILL_JS:
                $builder
                    ->addDirective('default-src', ["'self'"])
                    ->addDirective('script-src', [
                        "'self'", "'unsafe-inline'"])
                    ->addDirective('style-src', ["'self'", "'unsafe-inline'"])
                    ->addDirective('style-src-elem', ["'self'", "'unsafe-inline'"])
                    ->addDirective('img-src', [
                        "'self'",
                        'data:'
                    ]);
                break;
                case 'default':
                    default:
                        $builder->addDirective('default-src', ["'self'"]);
                        break;
        }

        return $builder->toArray();
    }
}