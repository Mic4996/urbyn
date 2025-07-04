<?php

namespace App\EventListener\Security\User;

use App\Entity\User;
use App\Security\User\Remember;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LogoutListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Remember $remember
        ){}

    public function onLogout(LogoutEvent $event)
    {
        $token = $event->getToken();
        if ($token) {
            if ($token->getUser() instanceof User && $token->getUser()->getGoogleAccount()?->getGoogleId()) {
                // Obtenha o refresh token do usuário ou o access token
                $refreshToken = $token->getUser()->getGoogleAccount()?->getGoogleRefreshToken();
                if ($refreshToken) {
                    // URL da API de revogação do Google
                    $revocationUrl = 'https://oauth2.googleapis.com/revoke?token=' . $refreshToken;

                    // Requisição de revogação do token
                    $this->httpClient->request('POST', $revocationUrl);
                }
            }
        }

        // Obtenha o request e o response do evento
        $response = new RedirectResponse(
            $this->urlGenerator->generate('app_login')
        );

        $this->remember->deleteRememberCookie($response);
        // Define a resposta no evento
        $event->setResponse($response);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }
}
