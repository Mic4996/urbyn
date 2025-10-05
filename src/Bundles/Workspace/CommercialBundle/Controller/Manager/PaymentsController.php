<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/payments', name: 'payments.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class PaymentsController extends AbstractController
{
    public function __construct() {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        return $this->render('@WorkspaceCommercial/payments/index.html.twig', [
            /* 'business' => $business */
        ]);
    }
}