<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PluginsBundle\Enum\Booking\DeliveryType;
use App\Bundles\PluginsBundle\Enum\Booking\PaymentMethod;
use App\Bundles\PluginsBundle\Form\Booking\DTO\CheckoutData;
use App\Bundles\PluginsBundle\Service\Booking\OrderPricingManager;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use App\Entity\UserAddress;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Validator\Constraints\Regex;


class CheckoutFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];
        /** @var OrderPricingManager $orderPricingManager */
        $orderPricingManager = $options['orderPricingManager'];
        /** @var PaymentMethodSetting|null $paymentMethodSetting */
        $paymentMethodSetting = $options['paymentMethodSetting'];
        
        $disableForm = empty($user->getPhone()) || empty($paymentMethodSetting->getEnabledMethods());

        // 1. Dados de Contato (Exibidos e Editáveis)
       /*  $builder
            ->add('fullName', TextType::class, [
                'label' => 'Nome Completo',
                'attr' => ['placeholder' => 'Nome completo para a reserva'],
                'constraints' => [new NotBlank(), new Length(['max' => 255])],
            ])
            ->add('email', TextType::class, [
                'label' => 'E-mail',
                'attr' => ['placeholder' => 'Seu melhor e-mail'],
                'constraints' => [new NotBlank(), new Length(['max' => 255])],
                // Você pode adicionar um constraint de Email aqui
            ]) */
            /* ->add('phone', TextType::class, [
                'label' => 'Telefone (WhatsApp)',
                'attr' => ['placeholder' => '(XX) 9XXXX-XXXX', 'class' => 'phone-mask'], // Use uma máscara JS
                'required' => false,
                'constraints' => [new Length(['max' => 19])],
            ]); */
           /*  ->add('phone', TelType::class, [
                'label' => 'Número de telefone',
                'required' => true,
                'attr' => [
                    'placeholder' => '55 11 91234-5678',
                    'minlength' => 17,
                    'maxlength' => 17,
                ],
                'constraints' => [
                    new NotBlank(message: 'O telefone é obrigatório.'),
                    new Regex(
                        pattern: "/^\d{2} \d{2} \d{4,5}-\d{4}$/",
                        message: 'Formato esperado para o telefone: 55 11 91234-5678',
                    ),
                ],
            ]); */

// 1. Encontrar o valor padrão disponível
$defaultDeliveryType = null;
foreach (DeliveryType::cases() as $deliveryType) {
    if ($orderPricingManager->isDeliveryTypeGloballyAvailable($deliveryType)) {
        // Encontra o primeiro tipo de entrega disponível e o define como padrão
        $defaultDeliveryType = $deliveryType;
        break;
    }
}

// 2. Adicionar o campo com o valor padrão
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
        ],
    ]);
            // O campo 'address' deve ser um Type aninhado para editar a entidade UserAddress
            // Assumimos a existência de um UserAddressType para simplificar a edição do endereço
            /* ->add('address', UserAddressType::class, [ 
                'label' => false, // O label será definido no template, pois será condicional
                'data_class' => UserAddress::class,
                'required' => false, // Pode não ser requerido se a opção PICKUP for escolhida
            ]); */
            
        // 3. Método de Pagamento (Nossas opções manuais)
        $builder
            ->add('paymentMethod', EnumType::class, [
                'class' => PaymentMethod::class,
                'label' => 'Escolha o Método de Pagamento',
                'placeholder' => false,
                'choices' => $paymentMethodSetting ? $paymentMethodSetting->getEnabledMethods() : [],
                'choice_label' => fn(PaymentMethod $enum) => $enum->getLabel(),
                'choice_attr' => fn (PaymentMethod $enum) => 
                     [
                        'data-help' => $enum->getHelp(),
                     ],
                'expanded' => true, // Renderiza como Radio Buttons
            ]);

        // 4. Notas
        $builder
            ->add('notes', TextareaType::class, [
                'label' => 'Observações Adicionais para o Pedido (Opcional)',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Ex: Entregar após as 14h, ou deixar com o porteiro...'],
            ])
            // Botao submit
            ->add('submit', SubmitType::class, [
                'disabled' => $disableForm,
                'label' => 'Confirmar Reserva',
            ]);
            
    }

    /* public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['phone']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^\d{2} \d{2} \d{4,5}-\d{4}$",
            'message' => 'Formato esperado para o telefone: 55 11 91234-5678',
            'feedback-id' => FormIdHelper::feedbackId($view['phone']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } */

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CheckoutData::class,
            // Adicionamos a opção para passar a entidade User, se necessário para pré-população
            'user' => User::class, 
            'orderPricingManager' => OrderPricingManager::class, 
            'paymentMethodSetting' => PaymentMethodSetting::class,
            'attr' => ['novalidate' => 'novalidate'], // Boa prática em produção
        ]);
        $resolver->setRequired('user');
        $resolver->setAllowedTypes('user', User::class);
        $resolver->setRequired('orderPricingManager');
        $resolver->setAllowedTypes('orderPricingManager', OrderPricingManager::class);
        $resolver->setRequired('paymentMethodSetting');
        $resolver->setAllowedTypes('paymentMethodSetting', PaymentMethodSetting::class);
        
    }
}
