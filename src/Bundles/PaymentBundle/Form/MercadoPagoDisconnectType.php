<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MercadoPagoDisconnectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Apenas para proteção CSRF, sem campos visíveis.
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_token_id' => 'mercadopago_disconnect_form',
            'csrf_protection' => true,
            'data_class' => null,
        ]);
    }
}