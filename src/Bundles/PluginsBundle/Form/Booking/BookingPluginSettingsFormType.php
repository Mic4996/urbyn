<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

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
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Configurações',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => BookingPluginSettings::class,
        ]);
    }
}