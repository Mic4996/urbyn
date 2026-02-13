<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/payment', name: 'payment.')]
#[IsGranted('ROLE_USER')]
class PaymentController extends AbstractController
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    #[Route('/{id}/sync', name: 'sync', methods: ['GET'])]
    public function sync(Request $request, Payment $payment): Response
    {
        // Tenta sincronizar com o Gateway (Stripe ou MP)
        $previousStatus = $payment->getStatus();
        $status = $this->paymentService->syncWithGateway($payment);

        // Define a mensagem de feedback baseada no novo status
        if ($payment->isPaid()) {
            $this->addFlash(Toast::SUCCESS, 'Pagamento confirmado com sucesso!');
        } elseif ($previousStatus !== $status) {
            $this->addFlash(Toast::INFO, 'O status do seu pagamento foi atualizado.');
        } else {
            $label = $payment->getGateway()->getLabel();
            $this->addFlash(Toast::WARNING, 'O pagamento ainda consta como não confirmado em ' . $label . '.');
        }

        // Gerencia o redirecionamento
        $redirectUrl = $request->query->get('redirect');
        
        if ($redirectUrl) {
            return $this->redirect($redirectUrl);
        }

        // Fallback caso não haja redirect 
        $referer = $request->headers->get('referer');
        return $this->redirect($referer ?: $this->generateUrl('app_user.profile'));
    }
}