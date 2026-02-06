<?php

namespace App\Bundles\Core\Form\Platform;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Um formulário minimalista reutilizável para ações que exigem apenas proteção CSRF.
 * Ideal para botões de exclusão, mudança de status, etc.
 */
class ActionTokenType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => true
        ]);
    }
}