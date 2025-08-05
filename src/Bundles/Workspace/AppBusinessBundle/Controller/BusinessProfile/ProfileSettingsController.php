<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile\ProfileSettingsPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileSettingsController extends AbstractController
{
    #[Route("/settings", name: "settings", methods: ["POST", "GET"])]
    public function settings(Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['isActive'],
            'template' => '@AppBusiness/business_profile/settings.html.twig'
        ]);
    }

    #[Route("/absence-message", name: "absence_message", methods: ["POST", "GET"])]
    public function absenceMessage(Request $request, ProfileSettingsPageBuilder $builder): Response
    {
        return $builder->build($request, [
            'visible_fields' => ['absenceMessage'],
            'template' => '@AppBusiness/business_profile/absence_message.html.twig'
        ]);
    }
}
