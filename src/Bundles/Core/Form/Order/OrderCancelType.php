<?php

namespace App\Bundles\Core\Form\Order;

use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class OrderCancelType extends AbstractType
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
                ]
            ])
            ->add('details', TextareaType::class, [
                'label' => $isAdmin ? 'Observações internas / Justificativa' : 'Mais detalhes (Opcional)',
                'required' => $isAdmin, // Obrigar o admin a justificar dá mais rastro à plataforma
                'attr' => [
                    'placeholder' => $isAdmin ? 'Descreva o motivo para o cancelamento administrativo...' : 'Conte-nos o que aconteceu...',
                    'rows' => 2,
                    'maxlength' => 200,
                    'class' => 'resize-none'
                ],
                'constraints' => array_filter([
                    $isAdmin ? new NotBlank(['message' => 'Admins devem fornecer uma justificativa.']) : null,
                    new Length(
                        max: 200, 
                        maxMessage: 'O detalhamento deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: '/^[^<>{};]+$/u', 
                        message: 'Os detalhes contém caracteres inválidos (como < > { } ;).'
                    ),
                ]),
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['details']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{0,200}$',
            'message' => 'Os detalhes deve ter no máximo 200 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['details']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
            'is_admin' => false,
            'csrf_protection' => true,
        ]);

        $resolver->setAllowedTypes('is_admin', 'bool');
    }
}