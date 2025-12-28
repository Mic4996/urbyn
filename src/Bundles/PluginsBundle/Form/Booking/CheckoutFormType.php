<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;
use App\Bundles\PluginsBundle\Form\Booking\DTO\CheckoutData;
use App\Bundles\PluginsBundle\Service\Booking\DeliverySchedulerService;
use App\Bundles\PluginsBundle\Service\Booking\OrderPricingManager;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\Entity\Address;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Helper\FormIdHelper;
use App\Validator\Constraints\ValidOrderNote;
use App\Validator\Constraints\ValidPickupSelection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

class CheckoutFormType extends AbstractType
{
    public function __construct(
        private readonly DeliverySchedulerService $deliverySchedulerService
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var CommercialAccount $commercialAccount */
        $commercialAccount = $options['commercial_account'];

        /** @var BookingPluginSettings $bookingPluginSettings */
        $bookingPluginSettings = $options['booking_plugin_settings'];
        
        /** @var OrderPricingManager $orderPricingManager */
        $orderPricingManager = $options['order_pricing_manager'];

        /** @var array $paymentMethods */
        $paymentMethods = $commercialAccount->getPaymentMethodSetting()?->getEnabledMethods() ?? [];

        /** @var Collection<int, Address> $pickupAddresses */
        $pickupAddresses = $options['pickup_addresses'];

        // Encontrar o valor padrão disponível
        $defaultDeliveryType = null;
        foreach (DeliveryType::cases() as $deliveryType) {
            if ($orderPricingManager->isDeliveryTypeGloballyAvailable($deliveryType)) {
                // Encontra o primeiro tipo de entrega disponível e o define como padrão
                $defaultDeliveryType = $deliveryType;
                break;
            }
        }

        $scheduledTimes = [];
        foreach (DeliveryType::cases() as $enum) {
            $scheduledTimes[$enum->value] = $this->deliverySchedulerService
                ->calculateScheduledTime($commercialAccount, $enum, $bookingPluginSettings)
                ?->format(\DateTimeInterface::ATOM);
        }

        // Adicionar o campo com o valor padrão
        $builder
            ->add('deliveryType', EnumType::class, [
                'class' => DeliveryType::class,
                'label' => 'Tipo de Transação Logística',
                'placeholder' => false,
                'choices' => DeliveryType::cases(),
                'choice_label' => fn(DeliveryType $enum) => $enum->getLabel(),
                'expanded' => true, // Radio buttons
                // Define o valor pré-selecionado (se houver)
                'data' => $defaultDeliveryType, 
                'choice_attr' => fn(DeliveryType $enum) => [
                    'disabled' => !$orderPricingManager->isDeliveryTypeGloballyAvailable($enum),
                    'data-cost-label' => $orderPricingManager->getCostNameByDeliveryType($enum),
                    'data-cost-value' => $orderPricingManager->getRawCostAmountByDeliveryType($enum),
                    'data-total-before-cost' => $orderPricingManager->getRawTotalBeforeCost(),
                    'data-total-after-cost' => $orderPricingManager->getRawTotalAfterCostByDeliveryType($enum),
                    'data-estimated-delivery' => $scheduledTimes[$enum->value] ?? null,
                ],
            ])
            ->add('pickupLocation', ChoiceType::class, [
                'label' => 'Escolha o local de retirada',
                'choices' => $pickupAddresses,
                'choice_label' => fn(Address $address) => sprintf(
                    '%s — %s',
                    $address->getName(),
                    $address->getFormattedAddress()
                ),
                'choice_attr' => [
                    'disabled' => !$orderPricingManager->isDeliveryTypeGloballyAvailable(
                        DeliveryType::PICKUP
                    ),
                ],
                'placeholder' => 'Selecione o local de retirada',
                'required' => false,
                'mapped' => false
            ]);

        // Métodos de Pagamento
        $builder
            ->add('paymentMethod', EnumType::class, [
                'class' => PaymentMethod::class,
                'label' => 'Escolha o Método de Pagamento',
                'placeholder' => false,
                'choices' => $paymentMethods,
                'choice_label' => fn(PaymentMethod $enum) => $enum->getLabel(),
                'choice_attr' => fn (PaymentMethod $enum) => [
                    'data-help' => $enum->getHelp(),
                ],
                'expanded' => true,
                'data' => $paymentMethods[0] ?? null, // Seleciona o primeiro método disponível como padrão
            ]);

        // Notas
        $builder
            ->add('notes', TextareaType::class, [
                'label' => 'Observações Adicionais para o Pedido (Opcional)',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Ex: Entregar após as 14h, ou deixar com o porteiro, vou pagar com dinheiro preciso de troco para R$ 100...'],
                'constraints' => [
                    new ValidOrderNote(),
                ],
            ])
            // Botao submit
            ->add('submit', SubmitType::class, [
                'disabled' => $options['disabled_submit'],
                'label' => 'Confirmar Reserva',
            ]);

            // Após submit do formulário, preencher pickupAddressText
            $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
                /** @var CheckoutData $data */
                $data = $event->getData();
                $form = $event->getForm();

                /** @var ?Address $selected */
                $selected = $form->get('pickupLocation')->getData();

                if ($selected instanceof Address) {
                    // Monta o texto padronizado do endereço
                    $text = sprintf(
                        "%s\n%s",
                        $selected->getName(),
                        $selected->getFormattedAddress()
                    );
                    $data->pickupAddressText = $text;
                } else {
                    $data->pickupAddressText = null;
                }
            });
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (isset($view['notes'])) {
            // Regex compatível com JS moderno (Unicode + monetários)
            $jsPattern = '^[A-Za-z0-9À-ÖØ-öø-ÿ.,!?()$€¥% \r\n-]{0,500}$';
            $message = 'Use apenas letras, números e pontuação (máx. 500 caracteres).';

            $view['notes']->vars['attr']['data-pattern'] = json_encode([
                'pattern' => $jsPattern,
                'message' => $message,
                'feedback-id' => FormIdHelper::feedbackId($view['notes']->vars['id'])
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CheckoutData::class,
            'constraints' => [
                new ValidPickupSelection(),
            ],
            'disabled_submit' => false, 
            'order_pricing_manager' => null, 
            'commercial_account' => null,
            'booking_plugin_settings' => null,
            'attr' => [
                'novalidate' => 'novalidate'
            ]
        ]);

        // Injeta a conta comercial
        $resolver->setRequired('commercial_account');
        $resolver->setAllowedTypes('commercial_account', CommercialAccount::class);

        // Adicione esta linha para registrar a opção
        $resolver->setRequired('pickup_addresses');
        $resolver->setAllowedTypes('pickup_addresses', [Collection::class, 'array']);

        // Injeta as configurações do plugin de booking
        $resolver->setRequired('booking_plugin_settings');
        $resolver->setAllowedTypes('booking_plugin_settings', BookingPluginSettings::class);

        // Desabilita e habilita o formulário dinamicamente
        $resolver->setRequired('disabled_submit');
        $resolver->setAllowedTypes('disabled_submit', 'bool');

        // Injeta o OrderPricingManager 
        $resolver->setRequired('order_pricing_manager');
        $resolver->setAllowedTypes('order_pricing_manager', OrderPricingManager::class);
    }
}
