<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Builder\ProfileSettingsPageBuilder;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class SettingsController extends AbstractController
{
    #[Route(name: "index", methods: ["POST", "GET"])]
    public function index(WorkspaceProfileInterface $profile, Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['isActive'],
            'template' => '@WorkspaceCommercial/settings.html.twig',
            'commercial_account' => $profile
        ]);
    }

    #[Route("/absence-message", name: "absence_message", methods: ["POST", "GET"])]
    public function absenceMessage(WorkspaceProfileInterface $profile, Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['absenceMessage'],
            'template' => '@WorkspaceCommercial/absence_message.html.twig',
            'commercial_account' => $profile
        ]);
    }
}
