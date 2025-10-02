<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/payments',
    name: 'payments.',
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