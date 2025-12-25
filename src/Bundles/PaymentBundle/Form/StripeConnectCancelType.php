<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StripeConnectCancelType extends AbstractType
{
    // Não precisamos de buildForm, pois é apenas um formulário de segurança CSRF.

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // NOVO ID do Token CSRF: cancel_onboarding
            'csrf_token_id' => 'cancel_onboarding', 
            'csrf_protection' => true,
            'data_class' => null, 
        ]);
    }
}