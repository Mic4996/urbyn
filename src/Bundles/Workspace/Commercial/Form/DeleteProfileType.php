<?php

namespace App\Bundles\Workspace\Commercial\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\IsTrue;

class DeleteProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('confirm', CheckboxType::class, [
                'label' => 'Estou ciente de que esta ação é irreversível.',
                'mapped' => false,
                'constraints' => [
                    new IsTrue(message: 'Você precisa confirmar a exclusão para continuar.'),
                ],
            ]);
    }
}