<?php

namespace App\Security\User;

use App\Support\UI\Toast;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class AuthenticationSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    use TargetPathTrait;

    public function __construct(
        private RouterInterface $router,
        private PostAuthenticationRedirectManager $redirectManager,
        private string $appDomain
        ){}

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        /** @var User $user */
        $user = $token->getUser();

        // Adiciona messagem de boas-vindas
        $request->getSession()->getFlashBag()->add(
            Toast::SUCCESS, sprintf("Bem-vindo, %s!", $user->getFirstName())
        );

        $redirect = $this->redirectManager->consume();

        if ($redirect) {
            $redirect = rtrim($this->appDomain, '/') . '/' . ltrim($redirect, '/');
            return new RedirectResponse($redirect);
        }

        // O Symfony salva o caminho original nesta "trap" da sessão
        if ($targetPath = $this->getTargetPath($request->getSession(), 'main')) {
            return new RedirectResponse($targetPath);
        }

         // Redireciona para a página do usuario
         return new RedirectResponse($this->router->generate('app_user.hub'));
    }
}
