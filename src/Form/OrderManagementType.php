<?php

namespace App\Form;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\DTO\OrderManagementData;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Bundles\Core\Enum\Order\DeliveryType;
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

/** 
 * @deprecated
 */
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
                $deliveryAddesessChoices[
                    $userAddressText
                ] = md5($userAddressText);
            }

            if ($currentDeliveryAddressText && $currentDeliveryAddressText !== $userAddressText) {
                $deliveryAddesessChoices[
                    $currentDeliveryAddressText
                ] = md5($currentDeliveryAddressText);
            }

            $currentDeliveryAddressHash = $currentDeliveryAddressText
                ? md5($currentDeliveryAddressText)
                : null;

            /** @var WorkspaceProfile $seller */
            $seller = $options['seller'];

            /** @var array $paymentMethods */
            $paymentMethods = $seller->getPaymentMethodSetting()?->getEnabledMethods() ?? [];

            /** @var Collection<int, Address> $pickupAddresses */
            $pickupAddresses = $seller->getAddresses();
            // tenta localizar o endereço que tem texto correspondente ao salvo
            $currentPickupAddressText = $options['data']->pickupAddressText;
            
            $status = $options['data']->status ?? null;
            $allowed = $this->transitionManager->getAllowedTransitions(
                $order, $status
            );

            $hasTransitions = count($allowed) > 0;
            $noChangeData = $status === null || $status === OrderStatus::AWAITING_CONFIRMATION;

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
            ->add('paymentFlow', EnumType::class, [
                'class' => PaymentFlow::class,
                'label' => 'Método de Pagamento',
                'choices' => $paymentMethods,
                'choice_label' => fn(PaymentFlow $m) => $m->getLabel(),
                'disabled' => (!$hasTransitions || !$paymentMethodChangable) || $noChangeData,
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
                'disabled' => !$hasTransitions || $noChangeData,
            ])
            ->add('pickupLocation', ChoiceType::class, [
                'label' => 'Escolha o novo local de retirada',
                'choices' => $pickupAddresses,
                'choice_label' => fn(Address $address) => sprintf(
                    '%s — %s',
                    $address->getName(),
                    $address->getFormattedAddress()
                ),
                'placeholder' => 'Selecione o novo local de retirada',
                'required' => false,
                'disabled' => !$hasTransitions || $noChangeData,
                'choice_attr' => function (Address $address, string $key, string $value) use ($currentPickupAddressText) {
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
                'disabled' => !$hasTransitions || $noChangeData,
                'choice_value' => fn (?string $v) => $v,
                'data' => $currentDeliveryAddressHash,
                'mapped' => false,
                'invalid_message' => 'O endereço de entrega selecionado não é válido.',
            ])
            ->add('scheduledAt', DateTimeType::class, [
                'label' => 'Data de Entrega',
                'widget' => 'single_text',
                'required' => false,
                'html5' => true,
                'disabled' => !$hasTransitions || $noChangeData,
            ]);

            $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($deliveryAddesessChoices, $currentDeliveryAddressText) {
                /** @var OrderManagementData $data */
                $data = $event->getData();
                $form = $event->getForm();

                // Lógica de Pickup (Local de Retirada)
                $selectedPickup = $form->get('pickupLocation')->getData();
                if ($selectedPickup instanceof Address) {
                    $data->pickupAddressText = sprintf("%s\n%s", $selectedPickup->getName(), $selectedPickup->getFormattedAddress());
                }
                
                // Lógica de Delivery (Endereço de Entrega)
                $newDeliveryAddress = $form->get('deliveryAddress')->getData();

                if ($newDeliveryAddress !== null) {
                    foreach ($deliveryAddesessChoices as $text => $hash) {
                        if ($hash === $newDeliveryAddress) {
                            $data->deliveryAddressText = $text;
                            break;
                        }
                    }
                } else {
                    $data->deliveryAddressText = $currentDeliveryAddressText;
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
