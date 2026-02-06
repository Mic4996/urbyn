<?php

namespace App\Bundles\Workspace\Commercial\Controller\Client;

use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AccountProfileController extends AbstractController
{
    #[Route(name: 'index')]
    public function index(): Response
    {
        return $this->render('@wpc/client/profile_index.html.twig');
    }
}
