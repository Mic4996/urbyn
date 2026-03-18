<?php

namespace App\Bundles\Core\Form\Plugin;

use App\Bundles\Core\Contracts\Platform\PluginConfigurationInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PluginActivationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('isActive', CheckboxType::class, [
            'label' => $options['activation_label'],
            'help' => $options['activation_help'],
            'required' => false
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PluginConfigurationInterface::class,
            'activation_label' => 'Ativar Recurso',
            'activation_help' => 'Habilite ou desabilite este plugin a qualquer momento.',
        ]);
    }
}