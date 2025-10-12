<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\PaymentBundleConfig;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Provider\WorkspaceProfileProvider;
use Stripe\StripeClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse; // Importar RedirectResponse
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface; // Importar UrlGeneratorInterface

#[Route('/payment/test', name: 'payment_test.')]
class PaymentTestController extends AbstractController
{
    private StripeClient $stripeClient;
    private ?WorkspaceProfile $profile = null;

    // Adicione UrlGeneratorInterface para gerar URLs absolutas (necessárias para o Stripe)
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly PaymentBundleConfig $config,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly StripeConnectAccountRepository $connectRepo,
        private readonly UrlGeneratorInterface $urlGenerator // Adicionado para gerar URLs
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
        $this->profile = $this->workspaceProfileProvider->getProfile();
        if (!$this->profile) {
            throw $this->createNotFoundException('Workspace profile not found.');
        }
    }

    #[Route('/create', name: 'create', methods: ['GET'])]
    public function create(): Response
    {
        // Obtém a conta conectada
        $connectAccount = $this->connectRepo->findOneByWorkspaceProfile($this->profile);

        if (!$connectAccount) {
            $this->addFlash('error', 'Conta conectada não encontrada para processar o pagamento.');
            // Substitua 'index' pela sua rota de destino após o erro
            return $this->redirectToRoute('commercial_manager.receivables.index', [
                'workspace_profile_id' => $this->profile->getId(),
            ]);
        }
        
        $connectAccountId = $connectAccount->getAccountId();
        
        // --- Definição das URLs de Redirecionamento ---
        
        // URLs absolutas são obrigatórias para o Stripe Checkout.
        // Use `UrlGeneratorInterface::ABSOLUTE_URL` para garantir isso.
        
        // URL de SUCESSO: Para onde o usuário volta após o pagamento ser concluído.
        $successUrl = "http://localhost:8000/payment/test/success";

        // URL de CANCELAMENTO: Para onde o usuário volta se cancelar ou fechar a página de Checkout.
        $cancelUrl =  "http://localhost:8000/payment/test/cancel";
        
        // --- Criação da Checkout Session ---

        try {
            $session = $this->stripeClient->checkout->sessions->create([
                'mode' => 'payment', // Tipo de sessão: pagamento único
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'brl',
                        'unit_amount' => 1000, // R$10,00 (em centavos)
                        'product_data' => [
                            'name' => 'Pagamento de Teste Urbyn',
                            'description' => 'Serviço de teste para conta conectada',
                        ],
                    ],
                    'quantity' => 1,
                ]],
                
                // Dados para o PaymentIntent subjacente (Destination Charge)
                'payment_intent_data' => [
                    'application_fee_amount' => 100, // taxa da plataforma (R$1,00)
                    'transfer_data' => [
                        'destination' => $connectAccountId,
                    ],
                ],
                
                // URLs de retorno
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);

            // Redireciona o usuário para o Checkout do Stripe
            return new RedirectResponse($session->url);

        } catch (\Throwable $e) {
            // Log e feedback ao usuário
            $this->addFlash('error', 'Erro ao gerar o link de pagamento: ' . $e->getMessage());
            // Substitua 'index' pela sua rota de destino após o erro
            return $this->redirectToRoute('commercial_manager.receivables.index', [
                'workspace_profile_id' => $this->profile->getId(),
            ]);
        }
    }
    
    // NOTA: Você deve criar as rotas 'payment_test.success' e 'payment_test.cancel'
    // no seu Controller para lidar com os retornos do Stripe.
}