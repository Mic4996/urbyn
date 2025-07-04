<?php

namespace App\EventListener\Security\User;

use App\Security\User\Remember;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

class RememberListener
{
    public function __construct(
        private readonly UserProviderInterface $userProvider,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly Remember $remember,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    /**
     * Adiciona o cookie "remember me" no login bem-sucedido.
     */
    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();
        if (method_exists($user, 'getUserIdentifier')) {
            $this->remember->setRememberCookie($user);
        }
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        // Apenas escute requisições principais (não sub-requisições)
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        // Verificar se o usuário já está autenticado
        if ($this->tokenStorage->getToken() !== null) {
            return; // Usuário já autenticado, não precisa reautenticar
        }

        // Verificar se just_logged_out está definido na sessão
        $session = $request->getSession();
        if ($session && $session->has('just_logged_out')) {
            $session->clear(); // Limpar a sessão
            return; // Não reautenticar após logout
        }

        // Obter o valor do cookie de "remember me"
        $cookieValue = $this->remember->getCookie();
        if (!$cookieValue) {
            return; // Nenhum cookie presente
        }
    
        try {
            // Validar o valor do cookie e obter o ID do usuário
            $userId = $this->remember->validateCookieValue($cookieValue);

            // Carregar o usuário usando o ID
            $user = $this->userProvider->loadUserByIdentifier($userId);
    
            if (!$user) {
                return; // Usuário não encontrado
            }
    
            // Criar um novo token de autenticação
            $token = new UsernamePasswordToken(
                $user,
                'main', // Firewall
                $user->getRoles()
            );
    
            // Armazenar o token no contexto de segurança
            $this->tokenStorage->setToken($token);
    
            // Disparar o evento de login interativo (para outros ouvintes)
            $this->eventDispatcher->dispatch(
                new InteractiveLoginEvent($request, $token),
                InteractiveLoginEvent::class
            );
    
        } catch (UserNotFoundException | \Exception $e) {

            // Caso o cookie seja inválido, remova-o
            $response = new RedirectResponse($this->urlGenerator->generate('app_login'));
            $this->remember->deleteRememberCookie($response);
            // Exemplo: Adiciona um cabeçalho customizado
            $response->headers->set('X-Custom-Header', 'RedirectingToSignIn');
            // Define a resposta no evento
            $event->setResponse($response);

        }
    }
}
