<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StripeConnectDisconnectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Não adicionamos campos visíveis aqui. O formulário será usado
        // apenas para gerar e validar o token CSRF.
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Define o ID do Token CSRF, que será usado no Controller para validação.
            'csrf_token_id' => 'disconnect_form', 
            'csrf_protection' => true,
            'data_class' => null, 
        ]);
    }
}