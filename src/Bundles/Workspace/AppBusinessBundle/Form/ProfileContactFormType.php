<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use App\Bundles\Workspace\AppBusinessBundle\Entity\Contact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Regex;

class ProfileContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
           ->add('email', EmailType::class, [
                'label' => 'E-mail (opcional)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'contato@empresa.com',
                    'minlength' => 5,
                    'maxlength' => 80,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú0-9._%+-]+@[a-zA-ZÀ-ú0-9.-]+\.[a-zA-Z]{2,}$",
                        'message' => 'E-mail inválido.'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new Email(message: 'E-mail inválido.'),
                ],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Telefone',
                'required' => true,
                'attr' => [
                    'placeholder' => '55 11 91234-5678',
                    'minlength' => 17,
                    'maxlength' => 17,
                    'data-pattern' => json_encode([
                        'pattern' => "^\d{2} \d{2} \d{4,5}-\d{4}$",
                        'message' => 'Formato esperado: 55 11 91234-5678'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-format' => '{"numericOnly": true, "delimiters": [" ", " ", "-", " "], "blocks": [2, 2, 5, 4]}'
                ],
                'constraints' => [
                    new Regex(
                        pattern: "/^\d{2} \d{2} \d{4,5}-\d{4}$/",
                        message: 'Formato esperado: 55 11 91234-5678',
                    ),
                ],
            ])
            ->add('phoneIsWhatsapp', CheckboxType::class, [
                'label' => 'Este número é WhatsApp?',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
