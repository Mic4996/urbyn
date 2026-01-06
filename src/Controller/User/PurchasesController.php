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
            throw $this->createNotFoundException('Pedido não encontrado.');
        }

        $form = null;
        
        // Verificamos se o pagamento online é pertinente
        if ($order->getStatus()->isAwaitingPayment() && $order->getPaymentMethod()->isOnline()) {
            
            $form = $this->createForm(PaymentInitFormType::class, ['orderId' => $order->getId()]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    $url = $this->paymentStarterService->getCheckoutUrlForOrder($order);
                    return $this->redirect($url);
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
            'paymentForm' => $form == null ? null : $form->createView(),
        ]);
    }
}