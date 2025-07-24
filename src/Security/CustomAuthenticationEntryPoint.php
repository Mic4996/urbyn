<?php

namespace App\Security;

use App\Security\User\Remember;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

class CustomAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly UserProviderInterface $userProvider,
        private readonly TokenStorageInterface $tokenStorage, 
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly Remember $remember,
        private readonly RouterInterface $router,
        private readonly ?LoggerInterface $logger = null
    ) {}

    public function start(Request $request, ?\Throwable $authException = null): Response
    {
        $cookieValue = $this->remember->getCookie();

        if (!$cookieValue) {
            return $this->redirectToLogin();
        }

        try {
            return $this->authenticateUser($cookieValue, $request);
        } catch (UserNotFoundException | \Exception $e) {
            return $this->handleInvalidCookie($e);
        }
    }

    private function authenticateUser(string $cookieValue, Request $request): Response
    {
        $identifier = $this->remember->validateCookieValue($cookieValue);
        $user = $this->userProvider->loadUserByIdentifier($identifier);

        if (!$user) {
            return $this->redirectToLogin();
        }

        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
        $this->tokenStorage->setToken($token);

        $this->eventDispatcher->dispatch(
            new InteractiveLoginEvent($request, $token),
            InteractiveLoginEvent::class
        );

        return new Response('<meta http-equiv="refresh" content="0">', Response::HTTP_OK);
    }

    private function handleInvalidCookie(\Throwable $e): RedirectResponse
    {
        if ($this->logger) {
            $this->logger->error('Erro na autenticação via Remember Me: ' . $e->getMessage());
        }

        $response = $this->redirectToLogin();
        $this->remember->deleteRememberCookie($response);

        return $response;
    }

    private function redirectToLogin(): RedirectResponse
    {
        return new RedirectResponse($this->router->generate("app_login"));
    }
}
