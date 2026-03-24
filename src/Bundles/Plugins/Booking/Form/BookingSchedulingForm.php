<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Plugins\Booking\Entity\Booking;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingSchedulingForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('isSchedulingEnabled', CheckboxType::class, [
                'label' => 'Habilitar Agendamento',
                'help' => 'Permite que o cliente escolha uma data e hora futura para receber o pedido.',
                'required' => false,
            ])
            ->add('schedulingMaxDays', ChoiceType::class, [
                'label' => 'Limite de agendamento',
                'choices' => [
                    'Hoje e amanhã' => 2,
                    '3 dias' => 3,
                    '1 semana' => 7,
                    '15 dias' => 15,
                    '30 dias' => 30,
                ],
                'help' => 'Define até quantos dias à frente o cliente pode visualizar no calendário.',
            ])
            ->add('maxOrdersPerSlot', ChoiceType::class, [
                'label' => 'Limite de pedidos por janela de 2 horas',
                'choices' => [
                    'Sem limite' => 0,
                    '1 pedido' => 1,
                    '2 pedidos' => 2,
                    '5 pedidos' => 5,
                    '10 pedidos' => 10,
                    '15 pedidos' => 15,
                    '20 pedidos' => 20,
                    '30 pedidos' => 30,
                ],
                'help' => 'Quantidade máxima de agendamentos permitidos em cada intervalo de tempo (ex: 11:00 - 13:00).',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
            ]); 
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Booking::class
        ]);
    }
}