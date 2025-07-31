<?php

namespace App\Bundles\Workspace\AppBusinessBundle\EventListener;

use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use App\Enum\UserRole;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
class CommercialAccountNotFoundExceptionListener
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AccessDecisionManagerInterface $accessDecisionManager
    ) {}

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        // Só age se a exceção for CommercialAccountNotFoundException
        if (!$exception instanceof CommercialAccountNotFoundException) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();

        // Redireciona apenas se houver um usuário logado e ele tiver a role BUSINESS_MANAGER
        // (ou a role que dá direito a ter um perfil comercial)
        if ($user && $user instanceof \App\Entity\User && $this->accessDecisionManager->decide($this->tokenStorage->getToken(), [UserRole::BUSINESS_MANAGER->value])) {
            $this->router->generate('app_business.profile_create_wizard_start'); // Rota para o wizard de criação
            $response = new RedirectResponse($this->router->generate('app_business.profile_create_wizard_start'));
            $event->setResponse($response);
        } else {
            // Se não há usuário logado ou ele não tem a role correta,
            // podemos deixar a exceção ser tratada normalmente (ex: 404 Not Found)
        }
    }
}