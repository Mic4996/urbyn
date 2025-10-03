<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Builder\ProfileSettingsPageBuilder;
use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/settings',
    name: 'settings.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class SettingsController extends AbstractController
{
    #[Route(name: "index", methods: ["POST", "GET"])]
    public function index(CommercialAccount $commercialAccount, Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['isActive'],
            'template' => '@AppBusiness/settings.html.twig',
            'commercial_account' => $commercialAccount
        ]);
    }

    #[Route("/absence-message", name: "absence_message", methods: ["POST", "GET"])]
    public function absenceMessage(CommercialAccount $commercialAccount, Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['absenceMessage'],
            'template' => '@AppBusiness/absence_message.html.twig',
            'commercial_account' => $commercialAccount
        ]);
    }
}
