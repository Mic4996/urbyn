<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Security;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountAccessDeniedException;
use App\Bundles\Workspace\AppBusinessBundle\Exception\ResolverParamNotActiveCommercialAccountException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CommercialAccountGuard
{
    public function __construct(
        private readonly Security $security
    ) {}

    public function assertAccessible(
        CommercialAccount $account,
        string $context,
        ?string $redirectRoute = null,
        array $redirectParams = []
    ): void {
        if ($redirectRoute === null) {
            throw new NotFoundHttpException('O perfil comercial não foi encontrado ou não está acessível.');
        }

        /** @var UserInterface|null $user */
        $user = $this->security->getUser();

        // Acesso ao Manager
        if ($context === BusinessContext::MANAGER && (!$user || $account->getUser() !== $user)) {
            throw new CommercialAccountAccessDeniedException(
                $redirectRoute,
                $redirectParams
            );
        }

        // Acesso ao Cliente
        $settings = $account->getSettings();
        if ($context === BusinessContext::CLIENT && (!$settings || !$settings->getIsActive())) {
            $message = $settings?->getAbsenceMessage() ?? 'Este perfil comercial está desativado.';

            throw new ResolverParamNotActiveCommercialAccountException(
                $redirectRoute,
                $redirectParams,
                $message
            );
        }
    }
}
