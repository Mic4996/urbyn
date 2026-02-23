<?php

namespace App\Bundles\Workspace\Commercial\Controller\Client;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Workspace\Commercial\Service\ProfileSidebarProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AddressesController extends AbstractController
{
    public function __construct(
        private readonly ProfileSidebarProvider $sidebarProvider
    ) {}

    #[Route('/unidades', name: 'addresses', methods: ['GET'])]
    public function __invoke(WorkspaceProfile $profile): Response
    {
        return $this->render('@wpc/client/addresses.html.twig', [
            'profile'   => $profile,
            'addresses' => $profile->getAddresses(),
            'sidebar'   => $this->sidebarProvider->getSidebarData($profile),
        ]);
    }
}