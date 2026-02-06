<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Core\Form\Color\BaseColorType;
use App\Bundles\Plugins\Booking\Entity\ItemColor;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ItemColorType extends BaseColorType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Chamar o parent é essencial para carregar os campos 'name' e 'hex'
        parent::buildForm($builder, $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Chamamos o parent para garantir que as configurações base existam
        parent::configureOptions($resolver);
        
        // Sobrescrita específica para o Plugin
        $resolver->setDefaults([
            'data_class' => ItemColor::class,
        ]);
    }
}
