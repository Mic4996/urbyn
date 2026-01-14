<?php

namespace App\Controller\User;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;
use App\Bundles\PaymentBundle\Form\PaymentInitFormType;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\PaymentBundle\Service\PaymentStarterService;
use App\Exception\UserFacingException;
use App\Service\PurchasesService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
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
            throw $this->createNotFoundException('Pedido não encontrado.');
        }

        // Se o pagamento já existe e está pendente, e a URL de checkout foi passada via GET, redireciona.
        // Isso é útil para re-exibir a página de checkout após um retorno do gateway (ex: cancelamento).
        if ($order->getPayment() && $order->getPayment()->isPending() && $request->query->get('checkoutUrl')) {
            return $this->redirect($request->query->get('checkoutUrl'));
        }

        $form = null;

        // Verificamos se o pagamento online é pertinente
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentMethod()->isOnline()) {
            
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

        return $this->render("user/purchases_details.html.twig", [
            'order' => $order,
            'currentPayment' => $order->getPayment(),
            'paymentForm' => $form == null ? null : $form->createView(),
        ]);
    }
}