<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Client;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{commercial_handle}')]
class CommercialAccountFrontendController extends AbstractController
{
    #[Route(name: 'index')]
    public function index(CommercialAccount $commercialAccount): Response
    {
        return $this->render('@WorkspaceCommercial/frontend/commercial_account/index.html.twig', [
            'commercialAccount' => $commercialAccount,
            'page_title' => 'Painel da Conta Comercial'
        ]);
    }
}
