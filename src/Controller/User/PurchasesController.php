<?php

namespace App\Controller\User;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\PaymentBundle\Service\PaymentStarterService;
use App\Service\PurchasesService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route(path: '/purchases', name: 'purchases.')]
class PurchasesController extends AbstractController
{
    public function __construct(
        private readonly PurchasesService $purchasesService,
        private readonly PaymentStarterService $paymentStarterService,
        private readonly PaymentService $paymentService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $purchases = $this->purchasesService->getPurchases($request);
        return $this->render("user/purchases.html.twig", [
            'purchases' => $purchases['purchases'],
            'pagination' => $purchases['pagination']
        ]);
    }

    #[Route(path: '/{id}', name: 'details', methods: ['GET', 'POST'])]
    public function details(int $id, Request $request): Response
    {
        $order = $this->purchasesService->getOrderDetails($id);
        if (!$order) {
            throw $this->createNotFoundException('O pedido solicitado não foi encontrado ou você não tem permissão para acessá-lo.');
        }

        // Vendedor 
        $seller = $order->getSeller();
        if (!$seller) {
            throw $this->createNotFoundException('Vendedor não encontrado para este pedido.');
        }

        // Obter configuraçoes de pagamentos do vendedor
        $paymentMethodSetting = $seller->getPaymentMethodSetting();
        if (!$paymentMethodSetting) {
            $this->addFlash(Toast::WARNING, 'O vendedor ainda não configurou os métodos de pagamento. Por favor, entre em contato com ele.');
            return $this->redirectToRoute('user.purchases.index');
        }
        
        $form = null;
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentMethod()->isOnline()) {

            if(!$paymentMethodSetting->getEnableOnlinePayment()) {
                $this->addFlash(Toast::WARNING, 'O vendedor desabilitou os métodos de pagamento online. Por favor, entre em contato com ele.');
                return $this->redirectToRoute('user.purchases.index');
            }

            // Obter gateway de pagamento padrão
           /*  $gateway = $paymentMethodSetting->getDefaultOnlinePaymentGateway();
            if (!$gateway) {
                $this->addFlash(Toast::WARNING, 'O vendedor ainda não configurou um gateway de pagamento online. Por favor, entre em contato com ele.');
                return $this->redirectToRoute('user.purchases.index');
            } */

            // Obter conta conectada do vendedor
            /* $connectAccount = $seller->getStripeConnectAccount();
            if (!$connectAccount && !($connectAccount && $connectAccount->isFullyEnabled())) {
                $this->addFlash(Toast::WARNING, 'O vendedor ainda não configurou os pagamentos online. Por favor, entre em contato com ele.');
                return $this->redirectToRoute('user.purchases.index');
            } */

            // Cria o form para iniciar o pagamento
            $form = $this->createForm(PaymentInitFormType::class, ['orderId' => $order->getId()]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                // Pagamento existente
                $payment = $order->getPayment();

                // Se já existir um pagamento válido e não expirado → reutiliza a URL
                if ($payment && $payment->isActive() && $payment->getCheckoutUrl() != null) {
                    return $this->redirect($payment->getCheckoutUrl());
                }

                // Se já foi pago → informa
                if ($payment && $payment->isPaid()) {
                    $this->addFlash(Toast::INFO, 'Este pedido já foi pago.');
                    return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
                }

                // Se falhou → remove o pagamento antigo antes de criar um novo
                if ($payment && $payment->isFailed()) {
                    if (!$this->paymentService->safeDelete($payment)) {
                        // Logger
                        $this->logger->error('[PurchasesController::details] Não foi possível remover o pagamento antigo antes de criar um novo.', [
                            'payment_id' => $payment->getId(),
                        ]);
                        // Flash
                        $this->addFlash(Toast::ERROR, 'Não foi possível iniciar o pagamento. Por favor, tente novamente.');
                        return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
                    }
                }

                // Se o pagamento expirou → remove o pagamento antigo antes de criar um novo
                if ($payment && !$payment->isActive()) {
                    if (!$this->paymentService->safeDelete($payment)) {
                        // Logger
                        $this->logger->error('[PurchasesController::details] Não foi possível remover o pagamento expirado antes de criar um novo.', [
                            'payment_id' => $payment->getId(),
                        ]);
                        // Flash
                        $this->addFlash(Toast::ERROR, 'Não foi possível iniciar o pagamento. Por favor, tente novamente.');
                        return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
                    }
                }

                try {
                
                    // Cria nova sessão de pagamento
                    $paymentCreated = $this->paymentStarterService->startStripeCheckout(
                        connectAccountId: $connectAccount->getAccountId(),
                        successUrl: $this->generateUrl('user.purchases.details', ['id' => $order->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                        cancelUrl: $this->generateUrl('user.purchases.details', ['id' => $order->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                        description: sprintf('Pagamento do pedido #%d', $order->getId()),
                        amount: (int) ($order->getTotal() * 100), // Valor em centavos
                        items: $order->getItems(),
                        contextType: PaymentContextType::ORDER
                    );

                    // Associa o pagamento ao pedido
                    $this->paymentService->addPaymentToOrder($order, $paymentCreated);

                    // Redireciona para o checkout se criado com sucesso
                    if ($paymentCreated->getCheckoutUrl()) {
                        return $this->redirect($paymentCreated->getCheckoutUrl());
                    }

                    $this->addFlash(Toast::ERROR, 'Não foi possível continuar para a URL de checkout. Por favor, tente novamente.');
                
                } catch (\Throwable $e) {
                    $this->logger->error('[PurchasesController::details] Erro ao iniciar pagamento: ' . $e->getMessage(), [
                        'exception' => $e,
                    ]);
                    // Caso contrário, erro genérico
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao iniciar o pagamento. Por favor, tente novamente mais tarde.');
                }
            }
        }

        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'paymentForm' => $form == null ? null : $form->createView(),
        ]);
    }
}