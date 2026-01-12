<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Contract\GatewayConfigInterface;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Enum\OrderStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GatewayPaymentMethodsType extends AbstractType
{
    public function __construct(
        private readonly PaymentConfigurationGuard $paymentGuard
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var ConnectedAccountInterface $account */
        $account = $options['data'];
        /** @var GatewayConfigInterface $config */
        $config = $options['gateway_config'];

        // Define os status que bloqueiam a alteração (apenas métodos Online)
        $blockingStatuses = [
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::CONFIRMED,
            OrderStatus::AWAITING_PAYMENT
        ];

        $isLocked = $this->paymentGuard->isConfigurationLocked(
            $account->getProfile(),
            $blockingStatuses
        );

        $lockMessage = 'Bloqueado por pedidos pendentes';

        $builder
            ->add('allowPix', CheckboxType::class, [
                'required' => false,
                'label' => 'Pix',
                'disabled' => $isLocked || !$config->isPixEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isPixEnabled() ? 'Indisponível no momento' : null),
            ])
            ->add('allowCreditCard', CheckboxType::class, [
                'required' => false,
                'label' => 'Cartão de Crédito',
                'disabled' => $isLocked || !$config->isCreditCardEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isCreditCardEnabled() ? 'Indisponível no momento' : null),
            ])
            ->add('allowTicket', CheckboxType::class, [
                'required' => false,
                'label' => 'Boleto',
                'disabled' => $isLocked || !$config->isTicketEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isTicketEnabled() ? 'Indisponível no momento' : null),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConnectedAccountInterface::class,
            'gateway_config' => null,
        ]);
        $resolver->setRequired('gateway_config');
        $resolver->setAllowedTypes('gateway_config', GatewayConfigInterface::class);
    }
}