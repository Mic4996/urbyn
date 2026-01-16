<?php

namespace App\Bundles\Core\Form\Platform;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;

class CancelOrderFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isAdmin = $options['is_admin'];

        $builder
            ->add('reason', ChoiceType::class, [
                'label' => 'Motivo do cancelamento',
                'placeholder' => 'Selecione um motivo...',
                'choices' => $isAdmin ? $this->getAdminChoices() : $this->getCustomerChoices(),
                'constraints' => [
                    new NotBlank(['message' => 'Por favor, selecione um motivo.']),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('details', TextareaType::class, [
                'label' => $isAdmin ? 'Observações internas / Justificativa' : 'Mais detalhes (Opcional)',
                'required' => $isAdmin, // Obrigar o admin a justificar dá mais rastro à plataforma
                'attr' => [
                    'placeholder' => $isAdmin ? 'Descreva o motivo para o cancelamento administrativo...' : 'Conte-nos o que aconteceu...',
                    'rows' => 3,
                    'class' => 'form-control',
                ],
                'constraints' => array_filter([
                    new Length(['max' => 500, 'maxMessage' => 'O detalhamento deve ter no máximo {{ limit }} caracteres.']),
                    $isAdmin ? new NotBlank(['message' => 'Admins devem fornecer uma justificativa.']) : null,
                ]),
            ]);
    }

    private function getCustomerChoices(): array
    {
        return [
            'Arrependimento de compra' => 'customer_repentance',
            'Encontrei um preço melhor' => 'customer_better_price',
            'Prazo de entrega muito longo' => 'customer_delivery_time',
            'Comprei por engano' => 'customer_mistake',
            'Outros' => 'customer_others',
        ];
    }

    private function getAdminChoices(): array
    {
        return [
            'Falta de estoque (Ruoptura)' => 'admin_no_stock',
            'Problema logístico / Envio impossibilitado' => 'admin_logistics_issue',
            'Suspeita de fraude' => 'admin_fraud_suspicion',
            'Solicitação direta do cliente via chat' => 'admin_customer_request',
            'Erro no preço/descrição do produto' => 'admin_listing_error',
            'Outros motivos operacionais' => 'admin_others',
        ];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'is_admin' => false, // Padrão é cliente
            'csrf_protection' => true,
            'csrf_token_id'   => 'cancel_order_platform',
        ]);

        $resolver->setAllowedTypes('is_admin', 'bool');
    }
}