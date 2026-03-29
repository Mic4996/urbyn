<?php

namespace App\Controller\User;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\Core\Form\Order\OrderCancelType;
use App\Bundles\Core\Form\Order\OrderPaymentUpdateType;
use App\Bundles\Core\Service\Workspace\CheckoutPolicy;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Exception\UserFacingException;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\OrderBundle\Service\OrderPaymentManager;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Bundles\Plugins\Booking\Policy\OrderEditPolicy;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Enum\OrderChangeField;
use App\Service\PurchasesService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/purchases', name: 'purchases.')]
class PurchasesController extends AbstractController
{
    public function __construct(
        private readonly PurchasesService $purchasesService,
        private readonly AbstractOrderService $orderService,
        private readonly OrderPaymentManager $paymentManager,
        private readonly OrderEditPolicy $editPolicy,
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
    public function details(int $id, Request $request, CheckoutPolicy $checkoutPolicy, LoggerInterface $checkoutLogger): Response
    {
        $order = $this->purchasesService->getOrderDetails($id);

        if (!$order) {
            throw $this->createNotFoundException('Pedido não encontrado.');
        }

        /** @var User|null $user */
        $user = $this->getUser();
        $userIden = $user?->getIdentification();

        // Vendedor
        $seller = $order->getSeller();

        // Obtém a "Intenção de Pagamento" atual e o histórico
        $paymentIntent = $this->paymentManager->getViewData($order);
        $form = null;

        // Verificamos se o pagamento online é pertinente
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentMethod()->isOnline()) {

            $form = $this->createForm(PaymentInitFormType::class, ['orderId' => $order->getId()]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {

                    $successUrl = $this->generateUrl('purchases.details', ['id' => $order->getId()], 0);
                    $cancelUrl = $successUrl;

                    if (!$userIden || !$userIden->canTransact()) {
                        throw new UserFacingException("Encontramos um problema com sua identificação. Por favor, verifique o status da mesma em seu perfil.");
                    }

                    $payer = new Payer(
                        $userIden->getFullName(),
                        $user->getEmail(),
                        $userIden->getDocumentCpf(),
                        'CPF'
                    );
                    $payer->setAddress($user->getAddress());

                    $payment = $this->paymentManager->initPayment($order, $payer, $successUrl, $cancelUrl);

                    // Se o pagamento exigir redirecionamento externo (Cartão MP ou Stripe)
                    if ($payment->getCheckoutUrl() && ($order->getPaymentMethod()->isCreditCard() || $payment->getGateway()->isStripe())) {
                        return $this->redirect($payment->getCheckoutUrl());
                    }

                    // Para métodos que mostram dados na própria tela (PIX/Boleto)
                    $this->addFlash(Toast::SUCCESS, $this->getSuccessMessageForMethod($order->getPaymentMethod()));

                    return $this->redirectToRoute('purchases.details', ['id' => $order->getId()]);
                } catch (InvalidPaymentConfigurationException $e) {
                    $checkoutLogger->critical('[Checkout] Configuração inválida', [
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

                    $checkoutLogger->error('[Checkout] Erro detalhado da integração', [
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

        // Pagamento
        $allowedFields = $this->editPolicy->getAllowedFields($order);
        $paymentForm = $this->createPaymentFlowForm($order, $seller, $checkoutPolicy, $allowedFields);
        if ($paymentForm){
            if ($this->processEditForm(
                $request,
                $paymentForm,
                fn($data) =>
                $this->orderService->updatePaymentMethod($data['paymentMethod'], $order, ActionSource::CUSTOMER),
                'Método de pagamento atualizado!'
            )) return $this->refresh($id);
        }

        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'paymentForm' => $form == null ? null : $form->createView(),
            'cancelOrderForm' => $canCustomerCancel ? $cancelOrderForm->createView() : null,
            'canCustomerCancel' => $canCustomerCancel,
            'paymentIntent' => $paymentIntent,
            'userIden' => $userIden,
            'paymentMethods' => $seller?->getPaymentMethods(),
            'paymentFlowForm' => $paymentForm == null ? null : $paymentForm->createView(),
            'allowedFields' => $allowedFields,
        ]);
    }

    private function createPaymentFlowForm(AbstractOrder $order, ?WorkspaceProfile $seller, CheckoutPolicy $checkoutPolicy, array $allowedFields): ?FormInterface
    {
        if (!$seller) {
            return null;
        }

        return $this->createForm(OrderPaymentUpdateType::class, [
            'paymentMethod' => $order->getPaymentMethod(),
        ], [
            'payment_options' => $checkoutPolicy->getPaymentOptions($seller, $order->getTotalWithAdjustments(), $order->getScheduledAt()),
            'disable_form' => !in_array(OrderChangeField::PAYMENT_FLOW, $allowedFields, true)
        ]);
    }

    private function processEditForm(Request $request, FormInterface $form, callable $action, string $msg): bool
    {
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $action($form->getData());
                $this->addFlash(Toast::SUCCESS, $msg);
                return true;
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            }
        }
        return false;
    }

    private function refresh(int $id): Response
    {
        return $this->redirectToRoute('user.purchases.details', ['id' => $id]);
    }

    /**
     * Retorna uma mensagem amigável de sucesso baseada no método de pagamento escolhido.
     */
    private function getSuccessMessageForMethod(PaymentMethod $method): string
    {
        return match ($method) {
            PaymentMethod::PIX => 'Escaneie o QR Code ou utilize o código "Copia e Cola" para concluir o pagamento.',
            PaymentMethod::TICKET => 'Boleto gerado com sucesso! Utilize a linha digitável ou baixe o PDF para pagar.',
            PaymentMethod::CREDIT_CARD => 'Tudo pronto! Você será redirecionado para concluir o pagamento com seu cartão.',
            default => 'Solicitação de pagamento gerada com sucesso.'
        };
    }
}
