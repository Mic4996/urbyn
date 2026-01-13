<?php

namespace App\Bundles\Workspace\Commercial\Controller\Client;

use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(name: 'profile.')]
class AccountProfileController extends AbstractController
{
    #[Route(name: 'index')]
    public function index(CommercialAccount $commercialAccount): Response
    {
        return $this->render('@WorkspaceCommercial/client/profile_index.html.twig', [
            'commercial_account' => $commercialAccount
        ]);
    }
}
