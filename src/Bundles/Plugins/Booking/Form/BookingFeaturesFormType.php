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
            ->add('hasColors', CheckboxType::class, [
                'label' => 'Cores',
                'help' => 'Habilita a opção de cores para os itens de catálogo.',
                'required' => false,
            ])
            ->add('hasSizes', CheckboxType::class, [
                'label' => 'Tamanhos',
                'help' => 'Habilita a opção de tamanhos para os itens no catálogo.',
                'required' => false,
            ])
            ->add('autoReactivateStock', CheckboxType::class, [
                'label' => 'Reabilitar estoque automaticamente',
                'help' => 'Reativa itens quando o estoque for reposto pelo sistema.',
                'required' => false,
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