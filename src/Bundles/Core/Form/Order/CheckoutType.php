<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Dto\Order\OrderCheckoutDataConfigDto;
use App\Bundles\Core\Form\Traits\LogisticSectionTrait;
use App\Bundles\Core\Form\Traits\PaymentSectionTrait;
use App\Bundles\Core\Form\Traits\ScheduleSectionTrait;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class CheckoutType extends AbstractType
{
    use ScheduleSectionTrait;
    use LogisticSectionTrait;
    use PaymentSectionTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var OrderCheckoutDataConfigDto $config */
        $config = $options['config'];

        $this->addLogisticSection($builder, $config->deliveryTypes, $config->pickupAddresses, $config->userAddresses);
        $this->addScheduleSection($builder, $config->scheduleOptions, $config->scheduleDays);
        $this->addPaymentSection($builder, $config->paymentOptions, false, $config->canTransactOnline);

        $builder
        ->add('notes', TextareaType::class, [
            'required' => false,
            'label' => 'Observações (opcional)',
            'attr' => [
                'placeholder' => 'Alguma observação para o pedido? Troco, ponto de referência, etc...',
                'rows' => 2,
                'maxlength' => 120,
                'class' => 'resize-none'
            ],
            'constraints' => [
                new Length(
                    max: 120, 
                    maxMessage: 'A observação não pode ter mais de {{ limit }} caracteres.'
                ),
                new Regex(
                    pattern: '/^[^<>{};]+$/u', 
                    message: 'A observação contém caracteres inválidos (como < > { } ;).'
                ),
            ],
        ])
        ->add('submit', SubmitType::class, [
            'label' => 'Finalizar Pedido',
            'attr' => [
                'data-original-text' => 'Finalizar Pedido'
            ]
        ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['notes']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{0,120}$',
            'message' => 'A observação deve ter no máximo 120 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['notes']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'config' => null,
            'allow_extra_fields' => true,
        ]);
        $resolver->setRequired('config');
        $resolver->setAllowedTypes('config', [OrderCheckoutDataConfigDto::class]);  
    }
}