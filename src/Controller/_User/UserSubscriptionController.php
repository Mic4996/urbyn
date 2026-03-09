<?php

namespace App\Controller\_User;

use App\Builder\User\UserSubscriptionPageBuilder;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use App\Entity\User;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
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
        private readonly RateLimiterFactoryInterface $manualSignatureSync,
        private readonly LoggerInterface $logger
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
        /** @var User|null $user */
        $user = $this->getUser();
        
        $limiter = $this->manualSignatureSync->create($user->getUserIdentifier());
        if (false === $limiter->consume()->isAccepted()) {
            $this->addFlash(Toast::WARNING, 'Você solicitou a sincronização muitas vezes. Aguarde um pouco.');
            return $this->redirectToRoute('app_user.subscription');
        }

        try {
            $this->subscriptionService->syncFromStripeByCustomer($user);
            $this->addFlash(Toast::SUCCESS, 'Sincronização concluída! Sua assinatura foi atualizada.');
            
            return $this->redirectToRoute('app_user.subscription');

        } catch (\LogicException $e) {
            if ($e->getMessage() === "MISSING_CUSTOMER_ID") {
                $this->addFlash(
                    Toast::INFO, 
                    'Não encontramos um vínculo com o Stripe. Se você já assinou usando <strong>' . $user->getEmail() . '</strong>, tente conectar sua conta nas preferências.'
                );
                return $this->redirectToRoute('app_user.preferences');
            }

            if ($e->getMessage() === "NO_SUBSCRIPTION_FOUND") {
                $this->addFlash(Toast::WARNING, 'Nenhuma assinatura foi encontrada para sua conta no Stripe.');
            }
        } catch (\Exception $e) {
            $this->logger->error("Erro na sincronização manual: " . $e->getMessage());
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro técnico na comunicação com o Stripe.');
        }

        return $this->redirectToRoute('pricing_table');
    }
}