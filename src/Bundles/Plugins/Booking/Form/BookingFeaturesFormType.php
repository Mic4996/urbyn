<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Plugins\Booking\Entity\Booking;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingFeaturesFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('autoReactivateStock', CheckboxType::class, [
                'label' => 'Reabilitar estoque automaticamente',
                'help' => 'Reativa itens quando o estoque for reposto pelo sistema.',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Configurações',
            ]);
            
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Booking::class
        ]);
    }
}