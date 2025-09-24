<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Trait;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait CommercialAccountAwareTrait
{
    private function getCommercialAccount(string $handle, BusinessContext $businessContext): CommercialAccount
    {
        $commercialAccount = $businessContext->getCommercialAccountByHandle($handle);

        if (!$commercialAccount) {
            throw new NotFoundHttpException('Conta comercial não encontrada.');
        }

        return $commercialAccount;
    }
}
