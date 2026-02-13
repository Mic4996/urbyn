<?php

namespace App\Bundles\Core\Form\Platform;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;

/**
 * @deprecated
 */
class CancelOrderFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isAdmin = $options['is_admin'];

        $builder
            ->add('reason', ChoiceType::class, [
                'label' => 'Motivo do cancelamento',
                'required' => true,
                'placeholder' => 'Selecione um motivo...',
                'choices' => $isAdmin ? $this->getAdminChoices() : $this->getCustomerChoices(),
                'constraints' => [
                    new NotBlank(['message' => 'Por favor, selecione um motivo.']),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('details', TextareaType::class, [
                'label' => $isAdmin ? 'Observações internas / Justificativa' : 'Mais detalhes (Opcional)',
                'required' => false,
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
        $reasons = [
            'Arrependimento de compra',
            'Encontrei um preço melhor',
            'Prazo de entrega muito longo',
            'Comprei por engano',
            'Outros',
        ];
        
        return array_combine($reasons, $reasons);
    }

    private function getAdminChoices(): array
    {
        $reasons = [
            'Falta de estoque (Ruptura)',
            'Problema logístico / Envio impossibilitado',
            'Suspeita de fraude',
            'Solicitação direta do cliente via chat',
            'Erro no preço/descrição do produto',
            'Outros motivos operacionais',
        ];

        return array_combine($reasons, $reasons);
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