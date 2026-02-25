<?php

namespace App\EventListener\Security\CSP;

use App\Security\CSP\ContentSecurityPolicyService;
use App\Security\CSP\Policy;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * ContentSecurityPolicyListener
 * 
 * Esta classe é um listener do Symfony que adiciona o cabeçalho HTTP
 * "Content-Security-Policy" (CSP) a todas as respostas HTTP enviadas
 * pelo seu aplicativo. A configuração da CSP ajuda a mitigar riscos
 * de ataques XSS (Cross-Site Scripting) e outras injeções de conteúdo,
 * limitando os recursos que podem ser carregados pelo navegador.
 * 
 * @package App\EventListener
 */
class ContentSecurityPolicyListener
{
    public function __construct(
        private readonly ContentSecurityPolicyService $cspService,
        private readonly string $appDomainName
        ) {}

    /**
     * Gera o nonce e armazena nos atributos da requisição ou na sessão.
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            // Não faz nada se não for a requisição principal
            return;
        }

        // Gera o nonce
        $nonce = base64_encode(random_bytes(16));

        // Armazena o nonce nos atributos da requisição ou na sessão
        $event->getRequest()->getSession()->set('nonce', $nonce);
        $event->getRequest()->attributes->set('nonce', $nonce); // Caso queira acessar via request attributes diretamente
    }

    /**
     * Define o cabeçalho Content-Security-Policy na resposta HTTP.
     */
/*     public function onKernelResponse(ResponseEvent $event): void
    {
        // Obtém a resposta HTTP
        $response = $event->getResponse();

        // Obtém o nonce da sessão
        $nonce = $event->getRequest()->getSession()->get('nonce');

        $directives = [];
        $policyDirectiveIdentifier = $response->headers->get(Policy::POLICIES_KEY);
        if ($policyDirectiveIdentifier) {
            $directives = Policy::get($policyDirectiveIdentifier);
        }

        $policy = $this->cspService->buildPolicy($this->appDomainName, $nonce, $directives);
        $response->headers->set('Content-Security-Policy', $policy);
    } */
public function onKernelResponse(ResponseEvent $event): void
{
    $response = $event->getResponse();
    $nonce = $event->getRequest()->getSession()->get('nonce');
    

    $directives = [];
    $policyDirectiveIdentifier = $response->headers->get(Policy::POLICIES_KEY);
    if ($policyDirectiveIdentifier) {
        $directives = Policy::get($policyDirectiveIdentifier);
    }

    // Geramos a política base
    $policy = $this->cspService->buildPolicy($this->appDomainName, $nonce, $directives);

    // RELAXANDO PARA A META: Adicionamos permissões para o scraper não travar
    // Isso permite que o robô da Meta valide o Urbyn sem ser bloqueado pelo CSP
    $metaAllowList = " https://*.facebook.com https://*.facebook.net https://*.fbcdn.net";
    
    $policy = str_replace("script-src", "script-src" . $metaAllowList, $policy);
    $policy = str_replace("img-src", "img-src" . $metaAllowList, $policy);
    $policy = str_replace("frame-ancestors 'self'", "frame-ancestors 'self' https://*.facebook.com", $policy);

    $response->headers->set('X-Robots-Tag', 'index, follow');
    //$response->headers->set('Content-Security-Policy', $policy);

}
}
