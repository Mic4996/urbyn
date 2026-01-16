<?php

namespace App\Controller\User;

use App\Bundles\Core\Form\Platform\CancelOrderFormType;
use App\Bundles\Core\Service\Platform\OrderCancellationValidator;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\PaymentBundle\Service\PaymentStarterService;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Exception\UserFacingException;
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
        OrderCancellationValidator $validator,
        EventDispatcherInterface $eventDispatcher,
        EntityManagerInterface $em
    ): Response {
        $order = $this->purchasesService->getOrderDetails($id);
        
        if (!$order) throw $this->createNotFoundException('Pedido não encontrado.');

        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Permissão negada.');
        }

        if (!$validator->canCustomerCancel($order)) {
            $this->addFlash(Toast::ERROR, 'Este pedido não pode ser cancelado por você.');
            return $this->redirectToRoute($order->getClientDetailRoute(), ['id' => $order->getId()]);
        }

        // Captura o motivo do formulário personalizado
        $formData = $request->request->all('cancel_order_form');
        $reason = $formData['reason'] ?? 'Cancelado pelo cliente';
        
        $previousStatus = $order->getStatus();
        
        // Mudamos o status e persistimos antes do evento
        $order->setStatus(OrderStatus::CANCELED);
        $em->flush();

        // Disparamos o evento que orquestra os efeitos colaterais
        $eventDispatcher->dispatch(
            new OrderCanceledEvent($order, $previousStatus, $reason), 
            OrderCanceledEvent::NAME
        );

        $this->addFlash(Toast::SUCCESS, 'Pedido cancelado com sucesso.');
        return $this->redirectToRoute($order->getClientDetailRoute(), ['id' => $order->getId()]);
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
            'action' => '#'/* $this->generateUrl('user.purchases.cancel', ['id' => $order->getId()]) */
        ]);

        $canCustomerCancel = (new OrderCancellationValidator())
        ->canCustomerCancel($order);

        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'currentPayment' => $order->getPayment(),
            'paymentForm' => $form == null ? null : $form->createView(),
            'cancelOrderForm' => $canCustomerCancel ? $cancelOrderForm->createView() : null,
            'canCustomerCancel' => $canCustomerCancel,

        ]);
    }
}