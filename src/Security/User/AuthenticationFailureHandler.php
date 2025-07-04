<?php

namespace App\Security\User;

use App\Support\UI\Toast;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AuthenticationFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(private TranslatorInterface $translator, private RouterInterface $router,){}

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $translatedMessage = $this->translator->trans(
            $exception->getMessageKey(), // Obtém a mensagem chave
            $exception->getMessageData(), // Dados adicionais para a tradução, se houver
            'security' // Dominio da tradução (padrão: mensagens de segurança)
        );
    
        // Define a mensagem traduzida no FlashBag
        $request->getSession()->getFlashBag()->add(
            Toast::WARNING,
            $translatedMessage
        );

        return new RedirectResponse($this->router->generate('app_login'));
    }
    
}
