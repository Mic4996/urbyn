<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Frontend;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{commercial_handle}')]
class CommercialAccountFrontendController extends AbstractController
{
    #[Route(name: 'index')]
    public function index(CommercialAccount $commercialAccount): Response
    {
        return $this->render('@AppBusiness/frontend/commercial_account/index.html.twig', [
            'commercialAccount' => $commercialAccount,
            'page_title' => 'Painel da Conta Comercial'
        ]);
    }
}
