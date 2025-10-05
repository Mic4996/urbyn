<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Context\AccessContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/payments',
    name: 'payments.',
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
class PaymentsController extends AbstractController
{
    public function __construct() {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $business): Response
    {
        return $this->render('@AppBusiness/payments/index.html.twig', [
            'business' => $business
        ]);
    }
}