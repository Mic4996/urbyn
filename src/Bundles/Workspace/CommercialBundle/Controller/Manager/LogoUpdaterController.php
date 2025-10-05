<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Action\LogoUpdaterAction;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Context\AccessContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;

#[Route(
    '/logo',
    name: 'logo.',
    defaults: [
        'context' => AccessContext::MANAGER,
        '_workspace_profile_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['workspace_profile_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class LogoUpdaterController extends AbstractController
{

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(
        CommercialAccount $commercialAccount,
        Request $request, 
        LogoUpdaterAction $action
        ): Response {
        return $action->build($request, ['commercial_account' => $commercialAccount]);
    }

}
