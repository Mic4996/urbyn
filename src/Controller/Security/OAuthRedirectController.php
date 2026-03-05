<?php

namespace App\Controller\Security;

use App\Security\User\PostAuthenticationRedirectManager;
use App\Service\Security\GoogleAccountManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OAuthRedirectController extends AbstractController
{
    #[Route('/auth/google', name: 'google_redirect')]
    public function redirectToGoogle(
        Request $request,
        PostAuthenticationRedirectManager $redirectManager
    ): RedirectResponse {
        $redirectManager->storeFromRequest($request);

        return $this->redirectToRoute('hwi_oauth_service_redirect', [
            'service' => 'google',
        ]);
    }

    #[Route('/google/connect-redirect', name: 'google_connect_redirect')]
    #[IsGranted('ROLE_USER')]
    public function redirectToGoogleConnect(
        GoogleAccountManager $googleAccountManager,
        UrlGeneratorInterface $urlGenerator
    ): RedirectResponse {
        /** @var User|null $currentUser */
        $currentUser = $this->getUser();

        if ($currentUser && !$currentUser->isEmailConfirmed()) {
            $this->addFlash(
                Toast::ERROR,
                'Por favor, confirme seu e-mail antes de conectar sua conta do Google.'
            );
            return new RedirectResponse($urlGenerator->generate('app_user.profile'));
        }

        if ($googleAccountManager->isConnected($currentUser)) {
            $this->addFlash(
                Toast::INFO,
                'Sua conta do Google já está conectada.'
            );
            return new RedirectResponse($urlGenerator->generate('app_user.preferences', [
                'highlight' => 'googleAccount'
            ]));
        }

        return $this->redirectToRoute('hwi_oauth_connect_service', [
            'service' => 'google',
        ]);
    }

    // google disconnect
    #[Route('/google/disconnect', name: 'google_disconnect')]
    #[IsGranted('ROLE_USER')]
    public function disconnectGoogle(
        GoogleAccountManager $googleAccountManager,
        UrlGeneratorInterface $urlGenerator
    ): RedirectResponse {

        /** @var User|null $currentUser */
        $currentUser = $this->getUser();

        if (!$googleAccountManager->isConnected($currentUser)) {
            $this->addFlash(
                Toast::INFO,
                'Sua conta do Google já está desconectada.'
            );
            return new RedirectResponse($urlGenerator->generate('app_user.preferences', [
                'highlight' => 'googleAccount'
            ]));
        }

        try {
            $googleAccountManager->disconnect($currentUser);
            $this->addFlash(
                Toast::SUCCESS,
                'Conta do Google desconectada com sucesso.'
            );
        } catch (UserFacingException $e) {
            $this->addFlash(
                Toast::ERROR,
                $e->getMessage()
            );
            return new RedirectResponse($urlGenerator->generate('app_user.preferences'));
        }

        return new RedirectResponse($urlGenerator->generate('app_user.preferences', [
            'highlight' => 'googleAccount'
        ]));
    }
}
