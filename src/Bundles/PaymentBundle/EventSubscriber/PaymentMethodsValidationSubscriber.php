<?php
namespace App\Bundles\PaymentBundle\EventSubscriber;

use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class PaymentMethodsValidationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private PaymentGatewayRegistry $gatewayRegistry
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        // Verifica se a rota atual é de atualização de métodos
        if (!in_array($route, [
            'payment_bundle.mercadopago_connect.update_methods',
            'payment_bundle.stripe_connect.update_methods'
        ])) {
            return;
        }

        // Identifica o Gateway com base na rota de forma segura
        $gatewayKey = match (true) {
            str_contains($route, 'mercadopago') => Gateway::MERCADOPAGO->value,
            str_contains($route, 'stripe')      => Gateway::STRIPE->value,
            // Caso adicione novos gateways futuramente, adicione as linhas aqui
            default => throw new \InvalidArgumentException(sprintf('A rota "%s" não está mapeada para um gateway válido no PaymentMethodsValidationSubscriber.', $route))
        };

        $gatewayConfig = $this->gatewayRegistry->get($gatewayKey);
            
        // A entidade é injetada automaticamente pelo Symfony no atributo 'account'
        $account = $request->attributes->get('account');

        if ($account instanceof ConnectedAccountInterface && $gatewayConfig) {
            $this->enforceSystemConstraints($account, $gatewayConfig);
        }
    }

    private function enforceSystemConstraints(ConnectedAccountInterface $account, $config): void
    {
        // Se o sistema desabilita, a conta não pode habilitar
        if (!$config->isPixEnabled()) {
            $account->setAllowPix(false);
        }

        if (!$config->isCreditCardEnabled()) {
            $account->setAllowCreditCard(false);
        }

        if (!$config->isTicketEnabled()) {
            $account->setAllowTicket(false);
        }
    }
}