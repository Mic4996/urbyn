<?php

namespace App\Controller\Stripe;

use App\Entity\User;
use App\Service\Stripe\StripeCustomerManager;
use App\Service\Stripe\StripeCustomerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/stripe/billing-portal', name: 'stripe_billing_portal_')]
#[IsGranted('ROLE_USER')]
class StripeBillingPortalController extends AbstractController
{
    public function __construct(
        private readonly StripeCustomerManager $stripeCustomerManager,
        private readonly StripeCustomerService $stripeCustomerService,
        private readonly UrlGeneratorInterface $router,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/session/{_returnUrl}', name: 'session', defaults: ['_returnUrl' => 'app_user.subscription'])] // Rota completa: /stripe/billing-portal/session/{_returnUrl}
    public function createSession(string $_returnUrl): Response 
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            // Isso não deveria acontecer com ROLE_USER, mas é uma verificação de segurança
            $this->logger->warning('Tentativa de acessar portal de faturamento sem usuário logado.');
            return $this->redirectToRoute('app_login');
        }

        $stripeCustomerId = $this->stripeCustomerManager->getStripeCustomerId($user);

        if (!$stripeCustomerId) {
            $this->logger->error(sprintf('Usuário %d (%s) não possui um Customer ID Stripe associado. Não é possível criar sessão do portal.', $user->getId(), $user->getEmail()));
            // Redirecionar para uma página de erro ou para o hub do usuário com uma mensagem flash
            $this->addFlash('error', 'Não foi possível acessar o portal de faturamento. Por favor, entre em contato com o suporte.');
            return $this->redirectToRoute('app_me_profile');
        }

        // A URL para onde a Stripe deve redirecionar o usuário após sair do portal
        // Agora, _returnUrl é o nome da rota Twig que foi passada como parâmetro
        $returnUrl = $this->router->generate($_returnUrl, [], UrlGeneratorInterface::ABSOLUTE_URL); // Usa o parâmetro

        $billingPortalSession = $this->stripeCustomerService->createBillingPortalSession($stripeCustomerId, $returnUrl);

        if ($billingPortalSession && $billingPortalSession->url) {
            // Redireciona o usuário para a URL do portal de faturamento da Stripe
            return new RedirectResponse($billingPortalSession->url);
        }

        $this->logger->error(sprintf('Falha ao obter URL da sessão do portal de faturamento para o cliente Stripe "%s".', $stripeCustomerId));
        $this->addFlash('error', 'Não foi possível gerar o link para o portal de faturamento. Tente novamente mais tarde.');
        return $this->redirectToRoute('app_me_profile');
    }
}