<?php

namespace App\Controller\Pricing;

use App\Service\Subscription\StatusBehaviorRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/pricing-table')]
class PricingTableController extends AbstractController
{
    public function __construct(
        private readonly StatusBehaviorRegistry $statusBehaviorRegistry,
    ) {}

    #[Route(name: 'pricing_table', methods: ['GET'])]
    public function table(): Response
    {
        // Verifica se o usuário tem uma assinatura ativa
        $current = $this->statusBehaviorRegistry->getStatusBehavior();
        if ($current && !$current->shouldShowPricingTable()) {
            return $this->redirectToRoute('app_user.subscription');
        }
        
        return $this->render('pricing/pricing_table.html.twig');
    }
}