<?php
// src/Action/Security/CancelEmailChangeAction.php

namespace App\Action\Security;

use App\Builder\Contracts\ActionInterface;
use App\Entity\User;
use App\Enum\TokenPurpose;
use App\Enum\UserEmailStatus;
use App\Service\Security\UserTokenManager;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class CancelEmailChangeAction implements ActionInterface
{
    public function __construct(
        private Security $security,
        private UserTokenManager $tokenManager,
        private EntityManagerInterface $em,
        private FlashBagInterface $flashBag,
        private UrlGeneratorInterface $router
    ) {
    }

    public function execute(Request $request, array $options = []): Response
    {
        /** @var User|null $user */
        $user = $this->security->getUser();
        if (!$user) {
            throw new AccessDeniedHttpException('Você precisa estar logado para realizar esta ação.');
        }

        // Verifica se realmente existe uma alteração pendente para ser cancelada
        if ($user->getPendingEmailChange()) {
            
            $this->em->wrapInTransaction(function() use ($user) {
                // Invalida quaisquer tokens de verificação de e-mail existentes
                $this->tokenManager->invalidateExistingTokens($user, TokenPurpose::EMAIL_VERIFICATION);
                
                // Remove o registro de alteração de e-mail pendente
                $pendingChange = $user->getPendingEmailChange();
                $this->em->remove($pendingChange);
                $user->removeEmailChange($pendingChange);

                // Reverte o status do e-mail para CONFIRMED
                $user->setEmailStatus(UserEmailStatus::CONFIRMED);
            });

            $this->flashBag->add(Toast::SUCCESS, 'A sua solicitação de alteração de e-mail foi cancelada com sucesso.');
        } else {
            // Caso o usuário chegue a esta rota sem ter uma alteração pendente
            $this->flashBag->add(Toast::INFO, 'Nenhuma alteração de e-mail pendente para cancelar.');
        }
        
        // Redireciona de volta para a página de perfil
        return new RedirectResponse($this->router->generate('user_profile', ['handle' => $user->getHandle()]));
    }
}