<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Event\Order\OrderStatusChangedEvent;
use App\Enum\OrderStatus;
use App\Bundles\OrderBundle\Service\OrderPaymentManager;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Repository\UserIdentificationRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OrderPaymentSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly OrderPaymentManager $paymentManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UserIdentificationRepository $userIdenRepo
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderStatusChangedEvent::NAME => 'onOrderStatusChanged',
        ];
    }

    public function onOrderStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        $newStatus = $event->getNewStatus();

        // Só agimos se o pedido entrou em "Aguardando Pagamento" e é Online
        if ($newStatus === OrderStatus::AWAITING_PAYMENT && $order->getPaymentMethod()->isOnline()) {
            
            // Prepara o Payer (Dados do Cliente)
            $user = $order->getUser();
            $iden = $this->userIdenRepo->findOneBy(['user' => $user]);
            
            $payer = new Payer(
                $iden->getFullName(),
                $user->getEmail(),
                $iden->getDocumentCpf(),
                'CPF'
            );
            $payer->setAddress($user->getAddress());

            // URLs de retorno
            $successUrl = $this->urlGenerator->generate('purchases.details', ['id' => $order->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

            // GERA O PAGAMENTO AUTOMATICAMENTE (Gateway Call)
            // Isso já cria o registro na tabela de pagamentos e gera o QR Code/Link
            $this->paymentManager->initPayment($order, $payer, $successUrl, $successUrl);
        }
    }
}