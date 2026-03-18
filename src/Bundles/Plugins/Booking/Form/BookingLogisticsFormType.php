<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Enum\TimeOption;
use App\Helper\NumberHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;

class BookingLogisticsFormType extends AbstractType
{
    public function __construct(private PaymentBundleGlobalConfig $paymentConfig) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $minGlobalCents = $this->paymentConfig->getMinOrderValueCents();
        $minGlobalFriendly = NumberHelper::formatToBRL($minGlobalCents / 100);

        $builder
            // --- CONTROLE DE LOGÍSTICA ---
            ->add('isDeliveryEnabled', CheckboxType::class, [
                'label' => 'Habilitar Entrega',
                'required' => false,
                'help' => 'Permite que clientes peçam para receber em casa.',
            ])
            ->add('isPickupEnabled', CheckboxType::class, [
                'label' => 'Habilitar Retirada',
                'required' => false,
                'help' => 'Permite que clientes retirem o pedido no seu local.',
            ])
            // --- FINANCEIRO ---
            ->add('deliveryFeeCents', MoneyType::class, [
                'currency' => false,
                'divisor' => 100,
                'label' => 'Taxa de Entrega (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true
                ],
                'help' => 'Valor cobrado para entregas em domicílio.',
                'constraints' => [
                    new NotBlank(message: 'Defina 0 para grátis.'),
                    new GreaterThanOrEqual(0),
                ],
            ])
            ->add('pickupFeeCents', MoneyType::class, [
                'currency' => false,
                'divisor' => 100,
                'label' => 'Taxa de Retirada (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true
                ],
                'help' => 'Geralmente 0,00. Use se houver custos de embalagem para retirada.',
                'constraints' => [
                    new NotBlank(message: 'Defina 0 para grátis.'),
                    new GreaterThanOrEqual(0),
                ],
            ])
            ->add('minimumOrderValueCents', MoneyType::class, [
                'currency' => false,
                'divisor' => 100,
                'label' => 'Valor Mínimo do Pedido (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true
                ],
                'help' => "Mínimo exigido pela plataforma: $minGlobalFriendly.",
                'constraints' => [
                    new GreaterThanOrEqual([
                        'value' => $minGlobalCents,
                        'message' => "O valor mínimo permitido é $minGlobalFriendly."
                    ]),
                ],
            ])
            // --- LOGÍSTICA DE TEMPO ---
            ->add('deliveryPreparationTime', ChoiceType::class, [
                'label' => 'Tempo de preparo (minutos)',
                'choices' => $this->getTimeChoices(),
                'placeholder' => 'Selecione...',
                'help' => 'Tempo para preparar o pedido antes dele sair para entrega ou ficar pronto para retirada.',
            ])
            ->add('deliveryTravelTime', ChoiceType::class, [
                'label' => 'Tempo de deslocamento (minutos)',
                'choices' => $this->getTimeChoices(),
                'placeholder' => 'Selecione...',
                'help' => 'Tempo médio que o entregador leva até o cliente.',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
            ]);

        // Event Listener para garantir o mínimo global
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($minGlobalCents) {
            /** @var Booking $booking */
            $booking = $event->getData();
            if (!$booking || $booking->getMinimumOrderValueCents() < $minGlobalCents) {
                $booking?->setMinimumOrderValueCents($minGlobalCents);
            }
        });
    }

    private function getTimeChoices(): array
    {
        return array_combine(
            array_map(fn($e) => $e->label(), TimeOption::cases()),
            array_map(fn($e) => $e->value, TimeOption::cases())
        );
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Booking::class
        ]);
    }
}