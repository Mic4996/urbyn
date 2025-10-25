<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Enum\TimeOption;
use App\Helper\NumberHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\Regex;

class BookingPluginSettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('hasColors', CheckboxType::class, [
                'label' => 'Cores',
                'help' => 'Habilita a opção de cores para os itens.',
                'required' => false,
            ])
            ->add('hasSizes', CheckboxType::class, [
                'label' => 'Tamanhos',
                'help' => 'Habilita a opção de tamanhos para os itens.',
                'required' => false,
            ])
            /* ->add('deliveryFee', HiddenType::class) */
            ->add('deliveryFee', TextType::class, [
                'label' => 'Taxa de Entrega (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true,
                    'placeholder' => 'Opcional'
                ],
                'constraints' => [
                    new GreaterThan(
                        value: -0.01,
                        message: 'A taxa de entrega deve ser um número positivo.'
                    ),
                    new Regex(
                        pattern: '/^[\d\.\,]+$/',
                        message: 'Insira um valor no formato correto, ex: 12,00 ou 1.000,50',
                    ),
                ],
                'help' => 'A Taxa de Entrega será aplicada uma única vez no total de todos os pedidos. Deixe o valor em 0,00 para oferecer frete grátis.',
            ])
            ->add('minimumOrderValue', TextType::class, [
                'label' => 'Valor Mínimo do Pedido (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true,
                    'placeholder' => '0,00 (Opcional)'
                ],
                'constraints' => [
                    // O valor mínimo do pedido não pode ser negativo
                    new GreaterThan(
                        value: -0.01,
                        message: 'O valor mínimo do pedido deve ser um número positivo.'
                    ),
                    new Regex(
                        pattern: '/^[\d\.\,]+$/',
                        message: 'Insira um valor no formato correto, ex: 12,00 ou 1.000,50',
                    ),
                ],
                'help' => 'O subtotal do pedido (valor dos itens) deve atingir este valor para permitir o checkout. Deixe 0.00 para desativar.',
            ])
            ->add('deliveryPreparationTime', ChoiceType::class, [
                'label' => 'Tempo de preparo do pedido',
                'choices' => array_combine(
                    array_map(fn($e) => $e->label(), TimeOption::cases()),
                    array_map(fn($e) => $e->value, TimeOption::cases())
                ),
                'placeholder' => 'Selecione...',
                'help' => 'Tempo médio para preparar um pedido antes da entrega ou retirada.',
            ])
            ->add('deliveryTravelTime', ChoiceType::class, [
                'label' => 'Tempo médio de entrega',
                'choices' => array_combine(
                    array_map(fn($e) => $e->label(), TimeOption::cases()),
                    array_map(fn($e) => $e->value, TimeOption::cases())
                ),
                'placeholder' => 'Selecione...',
                'help' => 'Tempo estimado para que o pedido chegue ao cliente após sair para entrega.',
            ])
            ->add('processingStartTime', TimeType::class, [
                'label' => 'Horário de início do processamento de pedidos',
                'required' => false,
                'input' => 'datetime',
                'widget' => 'single_text',
                'help' => 'Horário diário a partir do qual os pedidos começam a ser processados (ex: 15:00).',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Configurações',
            ]);

        // Listener para converter o valor do campo exibido antes de submeter
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
            $data = $event->getData();

            // CONVERSÃO DA TAXA DE ENTREGA
            if (isset($data['deliveryFee']) && $data['deliveryFee'] !== null) {
                // Usa o helper para converter a string formatada pelo usuário em float
                $floatValue = NumberHelper::normalizeToFloat($data['deliveryFee']);
                // O FormType deve setar o valor no DataMapper como string/DECIMAL
                $data['deliveryFee'] = (string)$floatValue; 
            }
            
            // CONVERSÃO DO VALOR MÍNIMO DO PEDIDO (NOVO)
            if (isset($data['minimumOrderValue']) && $data['minimumOrderValue'] !== null) {
                $floatValue = NumberHelper::normalizeToFloat($data['minimumOrderValue']);
                $data['minimumOrderValue'] = (string)$floatValue; 
            }

            $event->setData($data);
        }); 
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => BookingPluginSettings::class,
            // Necessário para fazer a conversão dos campos de valor antes da validação
            'allow_extra_fields' => true, 
        ]);
    }
}