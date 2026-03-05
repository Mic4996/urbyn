<?php

namespace App\Controller\_User;

use App\Builder\User\UserSubscriptionPageBuilder;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserSubscriptionController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        #[Target('manual_signature_sync.limiter')]
        private readonly RateLimiterFactoryInterface $manualSignatureSync
    ) {}

    #[Route("/me/subscription", name:"app_user.subscription", methods:["GET"])]
    public function subscription(
        Request $request, 
        UserSubscriptionPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }

    #[Route('/me/subscription/sync-manual', name: 'app_user.subscription.sync_manual')]
    public function syncManual(): Response
    {
        $user = $this->getUser();
        $limiter = $this->manualSignatureSync->create($user->getUserIdentifier());
        if (false === $limiter->consume()->isAccepted()) {
            $this->addFlash(Toast::WARNING, 'Você solicitou a sincronização muitas vezes. Por favor, aguarde um pouco antes de tentar novamente.');
            return $this->redirectToRoute('app_user.subscription');
        }

        try {
            // Tenta sincronizar os dados direto da API do Stripe
            $this->subscriptionService->syncFromStripeByCustomer($user);
            $this->addFlash(Toast::INFO, 'Sincronização concluída! Veja o novo status da sua assinatura.');
            
        } catch (\Exception $e) {
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao tentar sincronizar sua assinatura. Tente novamente em alguns minutos.');
        }

        // Caso não encontre nada ou dê erro, volta para a tabela de preços
        return $this->redirectToRoute('pricing_table');
    }
}