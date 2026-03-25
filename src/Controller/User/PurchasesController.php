<?php

namespace App\Controller\User;

use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\Core\Form\Order\OrderCancelType;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Bundles\PaymentBundle\Service\PaymentStarterService;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Exception\UserFacingException;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\OrderBundle\Service\OrderPaymentManager;
use App\Service\PurchasesService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use SebastianBergmann\CodeCoverage\Report\PHP;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/purchases', name: 'purchases.')]
class PurchasesController extends AbstractController
{
    public function __construct(
        private readonly PurchasesService $purchasesService,
        private readonly PaymentStarterService $paymentStarterService,
        private readonly AbstractOrderService $orderService,
        private readonly OrderPaymentManager $paymentManager,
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

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(
        int $id,
        Request $request
    ): Response {
        $order = $this->purchasesService->getOrderDetails($id);
        if (!$order) throw $this->createNotFoundException('Pedido não encontrado.');

        // Verificação de segurança (Owner)
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Validação de regra de negócio
        if (!OrderStatus::isCancelable(ActionSource::CUSTOMER, $order->getStatus())) {
            $this->addFlash(Toast::ERROR, 'Este pedido não pode ser cancelado.');
            return $this->redirectToRoute($order->getClientDetailRoute(), ['id' => $id]);
        }

        // Processamento do Formulário
        $form = $this->createForm(OrderCancelType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $reason = $form->get('reason')->getData() ?? 'Cancelado pelo cliente';
            $details = $form->get('details')->getData();
            if ($details) {
                $reason .= ' - ' . $details;
            }

            try {
                $this->orderService->cancel($order, $reason, ActionSource::CUSTOMER);
                $this->addFlash(Toast::SUCCESS, 'Pedido cancelado com sucesso.');
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Erro ao cancelar o pedido');
                $this->logger->error('Erro ao cancelar pedido pelo cliente', [
                    'order_id' => $order->getId(),
                    'exception' => $e,
                ]);
            }
        } else {
            $this->addFlash(Toast::ERROR, 'Falha ao validar o cancelamento.');
        }

        return $this->redirectToRoute($order->getClientDetailRoute(), ['id' => $id]);
    }

    #[Route(path: '/{id}', name: 'details', methods: ['GET', 'POST'])]
    public function details(int $id, Request $request, LoggerInterface $checkoutLogger): Response
    {
        $order = $this->purchasesService->getOrderDetails($id);
        
        if (!$order) {
            throw $this->createNotFoundException('Pedido não encontrado.');
        }

        $activePayment = null; //$this->orderService->getLatestPayment($order);
        /* if ($activePayment && $activePayment->isPending()) {
            // Se o usuário já iniciou um pagamento e ele ainda é válido
            $checkoutUrl = $activePayment->getCheckoutUrl(); 
            if ($request->query->get('checkoutUrl') || $request->isMethod('POST')) {
                return $this->redirect($checkoutUrl);
            }
        } */

        // Obtém a "Intenção de Pagamento" atual e o histórico
        $paymentIntent = $this->paymentManager->getViewData($order);
        
        //
        $form = null;

        // Verificamos se o pagamento online é pertinente
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentFlow()->isOnline()) {
            
            $form = $this->createForm(PaymentInitFormType::class, ['orderId' => $order->getId()]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {

                    $successUrl = $this->generateUrl('purchases.details', ['id' => $order->getId()], 0);
                    $cancelUrl = $successUrl;

                    $payment = $this->paymentManager->initPayment($order, $successUrl, $cancelUrl);
                    echo $payment->getId() . PHP_EOL;
                    echo $payment->getCheckoutUrl() . PHP_EOL;

                    switch($order->getPaymentMethod()){
                        case PaymentMethod::PIX:
                            $this->addFlash(Toast::SUCCESS, 'Escanei o QR Code para concluir o pagamento.');
                            return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
                            break;
                        default:
                            throw new UserFacingException('Método de pagamento online não suportado.');
                    }

                   /*  if ($payment->getCheckoutUrl()) {
                        return $this->redirect($payment->getCheckoutUrl());
                    }

                    $this->addFlash(Toast::SUCCESS, 'Pagamento iniciado com sucesso. Siga as instruções abaixo.');
                     */
                    /* $url = $this->paymentStarterService->getCheckoutUrlForOrder($order);
                    return $this->redirectToRoute('user.purchases.details', [
                        'id' => $order->getId(),
                        'checkoutUrl' => $url
                    ]); */
                } catch (InvalidPaymentConfigurationException $e) {
                    $this->logger->critical('[Checkout] Configuração inválida', [
                        'order_id' => $order->getId(),
                        'error' => $e->getMessage(),
                    ]);

                    $this->addFlash(
                        Toast::ERROR,
                        'O pagamento online está temporariamente indisponível.'
                    );

                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::WARNING, $e->getMessage());

                } catch (\Exception $e) {
                    // Se for um erro do SDK do Mercado Pago, ele costuma ter a resposta detalhada
                    $details = method_exists($e, 'getApiResponse') ? $e->getApiResponse()->getContent() : 'Sem detalhes extras';

                    $checkoutLogger->error('[Checkout] Erro detalhado do Mercado Pago', [
                        'order_id' => $order->getId(),
                        'error_message' => $e->getMessage(),
                        'details' => $details,
                    ]);
                    $this->addFlash(
                        Toast::ERROR,
                        'Não foi possível processar o pagamento agora. Tente novamente.'
                    );
                }
                
                return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
            }
        }

        $cancelOrderForm = $this->createForm(OrderCancelType::class, null, [
            'is_admin' => false,
            'action' => $this->generateUrl('user.purchases.cancel', ['id' => $order->getId()])
        ]);

        $canCustomerCancel = OrderStatus::isCancelable(ActionSource::CUSTOMER, $order->getStatus());
        // Obter Todos os pagamentos relacionados ao pedido para exibir o histórico
        //$payments = $this->orderService->getAllPayments($order);
        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'currentPayment' => $activePayment,
            'paymentForm' => $form == null ? null : $form->createView(),
            'cancelOrderForm' => $canCustomerCancel ? $cancelOrderForm->createView() : null,
            'canCustomerCancel' => $canCustomerCancel,
            'paymentIntent' => $paymentIntent
            //'payments' => $payments,
        ]);
    }
}