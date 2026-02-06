<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Core\Form\Size\BaseSizeType;
use App\Bundles\Plugins\Booking\Entity\ItemSize;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ItemSizeType extends BaseSizeType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Chamar o parent é essencial para carregar os campos
        parent::buildForm($builder, $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Chamamos o parent para garantir que as configurações base existam
        parent::configureOptions($resolver);
        
        // Sobrescrita específica para o Plugin
        $resolver->setDefault('data_class', ItemSize::class);
    }
}
