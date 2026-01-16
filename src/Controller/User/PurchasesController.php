<?php

namespace App\Controller\User;

use App\Bundles\Core\Form\Platform\CancelOrderFormType;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\PaymentBundle\Service\PaymentStarterService;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderActionSource;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Exception\UserFacingException;
use App\Service\AbstractOrderService;
use App\Service\PurchasesService;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Climate\Order;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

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

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(
        int $id,
        Request $request,
        AbstractOrderService $orderService
    ): Response {
        $order = $this->purchasesService->getOrderDetails($id);
        if (!$order) throw $this->createNotFoundException('Pedido não encontrado.');

        // Verificação de segurança (Owner)
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Validação de regra de negócio
        if (!OrderStatus::isCancelable(OrderActionSource::CUSTOMER, $order->getStatus())) {
            $this->addFlash(Toast::ERROR, 'Este pedido não pode ser cancelado.');
            return $this->redirectToRoute($order->getClientDetailRoute(), ['id' => $id]);
        }

        // Processamento do Formulário
        $form = $this->createForm(CancelOrderFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $reason = $form->get('reason')->getData() ?? 'Cancelado pelo cliente';
            $details = $form->get('details')->getData();
            if ($details) {
                $reason .= ' - ' . $details;
            }

            try {
                $orderService->cancel($order, $reason, OrderActionSource::CUSTOMER);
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
    public function details(int $id, Request $request): Response
    {
        $order = $this->purchasesService->getOrderDetails($id);
        
        if (!$order) {
            throw $this->createNotFoundException('Pedido não encontrado.');
        }

        // Se o pagamento já existe e está pendente, e a URL de checkout foi passada via GET, redireciona.
        // Isso é útil para re-exibir a página de checkout após um retorno do gateway (ex: cancelamento).
        if ($order->getPayment() && $order->getPayment()->isPending() && $request->query->get('checkoutUrl')) {
            return $this->redirect($request->query->get('checkoutUrl'));
        }

        $form = null;

        // Verificamos se o pagamento online é pertinente
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentFlow()->isOnline()) {
            
            $form = $this->createForm(PaymentInitFormType::class, ['orderId' => $order->getId()]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    $url = $this->paymentStarterService->getCheckoutUrlForOrder($order);
                    return $this->redirectToRoute('user.purchases.details', [
                        'id' => $order->getId(),
                        'checkoutUrl' => $url
                    ]);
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

                } catch (\Throwable $e) {
                    $this->logger->error('[Checkout] Erro técnico inesperado', [
                        'order_id' => $order->getId(),
                        'exception' => $e,
                    ]);

                    $this->addFlash(
                        Toast::ERROR,
                        'Não foi possível processar o pagamento agora. Tente novamente.'
                    );
                }
                
                return $this->redirectToRoute('user.purchases.details', ['id' => $order->getId()]);
            }
        }

        $cancelOrderForm = $this->createForm(CancelOrderFormType::class, null, [
            'is_admin' => false,
            'action' => $this->generateUrl('user.purchases.cancel', ['id' => $order->getId()])
        ]);

        $canCustomerCancel = OrderStatus::isCancelable(OrderActionSource::CUSTOMER, $order->getStatus());
        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'currentPayment' => $order->getPayment(),
            'paymentForm' => $form == null ? null : $form->createView(),
            'cancelOrderForm' => $canCustomerCancel ? $cancelOrderForm->createView() : null,
            'canCustomerCancel' => $canCustomerCancel,

        ]);
    }
}