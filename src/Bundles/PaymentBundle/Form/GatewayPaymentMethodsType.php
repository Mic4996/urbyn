<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Contract\GatewayConfigInterface;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Enum\OrderStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GatewayPaymentMethodsType extends AbstractType
{
    public function __construct(
        private readonly PaymentConfigurationGuard $paymentGuard
    ) {
    }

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

        $isLocked = $this->paymentGuard->isFlowLocked(
            $account->getProfile(),
            PaymentFlow::ONLINE,
            $blockingStatuses
        );

        $lockMessage = 'Bloqueado por pedidos pendentes';

        $builder
            ->add('allowPix', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $isLocked || !$config->isPixEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isPixEnabled() ? 'Indisponível' : null),
            ])
            ->add('allowCreditCard', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $isLocked || !$config->isCreditCardEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isCreditCardEnabled() ? 'Indisponível' : null),
            ])
            ->add('allowTicket', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $isLocked || !$config->isTicketEnabled(),
                'help' => $isLocked ? $lockMessage : (!$config->isTicketEnabled() ? 'Indisponível' : null),
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Define os IDs
        $view['allowPix']->vars['id'] = $options['block_prefix'] . '_pix';
        $view['allowCreditCard']->vars['id'] = $options['block_prefix'] . '_credit_card';
        $view['allowTicket']->vars['id'] = $options['block_prefix'] . '_ticket';

        // Labels
        $view['allowPix']->vars['label_attr']['for'] = $view['allowPix']->vars['id'];
        $view['allowCreditCard']->vars['label_attr']['for'] = $view['allowCreditCard']->vars['id'];
        $view['allowTicket']->vars['label_attr']['for'] = $view['allowTicket']->vars['id'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConnectedAccountInterface::class,
            'gateway_config' => null,
            'block_prefix' => 'methods'
        ]);
        $resolver->setRequired(['gateway_config', 'block_prefix']);
        $resolver->setAllowedTypes('gateway_config', GatewayConfigInterface::class);
        $resolver->setAllowedTypes('block_prefix', 'string');
    }
}