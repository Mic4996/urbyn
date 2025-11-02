<?php

namespace App\Form;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\DTO\OrderManagementData;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use App\Enum\DeliveryType;
use App\Service\Order\OrderStatusTransitionManager;
use App\Validator\Constraints\ValidPickupSelection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderManagementType extends AbstractType
{
    public function __construct(
        private readonly OrderStatusTransitionManager $transitionManager,
        private readonly PaymentService $paymentService
    ) {
    }
    
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
            /** @var AbstractOrder $order */
            $order = $options['order'];

            /** @var Payment|null $payment */
            $payment = $order->getPayment();
            $paymentMethodChangable = !$payment?->getStatus()->isPaid() || !$this->paymentService->canChangePaymentMethod($payment);

            /** @var string|null $userAddressText */
            $userAddressText = $order->getUser()?->getAddress()?->getFormattedAddress();

            /** @var string|null $currentDeliveryAddressText */
            $currentDeliveryAddressText = $options['data']->deliveryAddressText;

            $deliveryAddesessChoices = [];
            if ($userAddressText) {
                $deliveryAddesessChoices[$userAddressText] = 'user';
            }

            if ($currentDeliveryAddressText) {
                $deliveryAddesessChoices[$currentDeliveryAddressText] = 'current';
            }

            /** @var WorkspaceProfile $seller */
            $seller = $options['seller'];

            /** @var array $paymentMethods */
            $paymentMethods = $seller->getPaymentMethodSetting()?->getEnabledMethods() ?? [];

            /** @var Collection<int, CommercialAddress> $pickupAddresses */
            $pickupAddresses = $seller->getAddresses();
            // tenta localizar o endereço que tem texto correspondente ao salvo
            $currentPickupAddressText = $options['data']->pickupAddressText;
            
            $allowed = $this->transitionManager->getAllowedTransitions(
                $order, $options['data']->status ?? null
            );

            $hasTransitions = count($allowed) > 0;

            $builder->add('status', ChoiceType::class, [
                'choices' => array_combine(
                    array_map(fn(OrderStatus $s) => $s->managerLabel(), $allowed),
                    $allowed
                ),
                'placeholder' => 'Selecione um novo status',
                'required' => false,
                'disabled' => !$hasTransitions,
                'choice_label' => fn(OrderStatus $status) => $status->managerLabel(),
                'choice_value' => fn(?OrderStatus $status) => $status?->value,
                'data' => $options['data']->status,
            ])
            ->add('paymentMethod', EnumType::class, [
                'class' => PaymentMethod::class,
                'label' => 'Método de Pagamento',
                'choices' => $paymentMethods,
                'choice_label' => fn(PaymentMethod $m) => $m->getLabel(),
                'disabled' => !$hasTransitions || $paymentMethodChangable,
            ])
            ->add('deliveryType', ChoiceType::class, [
                'label' => 'Tipo de Entrega',
                'choices' => array_combine(
                    array_map(fn($t) => $t->getLabel(), DeliveryType::cases()),
                    DeliveryType::cases()
                ),
                'choice_label' => fn(DeliveryType $t) => $t->getLabel(),
                'choice_attr' => function (DeliveryType $type, string $key, string $value) {
                    return ['data-type' => $type->value];
                },
                'disabled' => !$hasTransitions,
            ])
            ->add('pickupLocation', ChoiceType::class, [
                'label' => 'Escolha o novo local de retirada',
                'choices' => $pickupAddresses,
                'choice_label' => fn(CommercialAddress $address) => sprintf(
                    '%s — %s',
                    $address->getName(),
                    $address->getFormattedAddress()
                ),
                'placeholder' => 'Selecione o novo local de retirada',
                'required' => false,
                'disabled' => !$hasTransitions,
                'choice_attr' => function (CommercialAddress $address, string $key, string $value) use ($currentPickupAddressText) {
                    $formatted = sprintf("%s\n%s", $address->getName(), $address->getFormattedAddress());

                    // Normaliza quebras de linha e espaços para comparação segura
                    $isSelected = trim(str_replace(["\r", "\n"], ' ', $formatted)) === trim(str_replace(["\r", "\n"], ' ', $currentPickupAddressText));

                    return $isSelected
                        ? ['selected' => 'true', 'class' => 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-600 dark:text-white']
                        : [];
                },
                'mapped' => false,
                // Messagem de erro
                'invalid_message' => 'O local de retirada selecionado não é válido.',
            ])
            ->add('deliveryAddress', ChoiceType::class, [
                'label' => 'Escolha o novo endereço de entrega',
                'choices' => $deliveryAddesessChoices,
                'placeholder' => 'Selecione o novo endereço de entrega',
                'required' => false,
                'disabled' => !$hasTransitions,
                'choice_attr' => function (string $choice, string $key, string $value){
                    return $value === 'current'
                        ? ['selected' => 'true', 'class' => 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-600 dark:text-white']
                        : [];
                },

                'mapped' => false,
                // Messagem de erro
                'invalid_message' => 'O endereço de entrega selecionado não é válido.',
            ])
            ->add('scheduledAt', DateTimeType::class, [
                'label' => 'Data de Entrega',
                'widget' => 'single_text',
                'required' => false,
                'html5' => true,
                'disabled' => !$hasTransitions,
            ]);

            // Após submit do formulário, preencher pickupAddressText
            $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($currentDeliveryAddressText, $userAddressText) {
                /** @var OrderManagementData $data */
                $data = $event->getData();
                $form = $event->getForm();

                /** @var ?CommercialAddress $selected */
                $selected = $form->get('pickupLocation')->getData();
                if ($selected instanceof CommercialAddress) {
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

                $selectedDeliveryAddress = $form->get('deliveryAddress')->getData();
                if ($selectedDeliveryAddress && $selectedDeliveryAddress === 'current') {
                    $data->deliveryAddressText = $currentDeliveryAddressText;
                } elseif ($selectedDeliveryAddress && $selectedDeliveryAddress === 'user'){
                    $data->deliveryAddressText = $userAddressText ?? null;
                }else{
                    $data->deliveryAddressText = null;
                }
                
            });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderManagementData::class,
            'constraints' => [
                new ValidPickupSelection(),
            ],
            'seller' => null,
            'order' => null,
            'pickup_addresses' => null,
        ]);

        // Injeta a conta do vendedor no resolver
        $resolver->setRequired('seller');
        $resolver->setAllowedTypes('seller', WorkspaceProfile::class);

        // Injeta o pedido no resolver
        $resolver->setRequired('order');
        $resolver->setAllowedTypes('order', AbstractOrder::class);
        
        // Injeta os endereços do vendedor no resolver
        $resolver->setRequired('pickup_addresses');
        $resolver->setAllowedTypes('pickup_addresses', ArrayCollection::class);

    }
}
