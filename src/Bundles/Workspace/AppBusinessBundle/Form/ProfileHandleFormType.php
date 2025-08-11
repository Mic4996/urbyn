<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class ProfileHandleFormType extends AbstractType
{
    public function __construct(
        private readonly RouterInterface $router
    ){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('handle', TextType::class, [
                'label' => false,
                'required' => true,
                'attr' => [
                    'placeholder' => 'Digite o novo handle',
                    'autocomplete' => 'off',
                    'minlength' => 3,
                    'maxlength' => 20,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-z0-9]+(?:\.[a-z0-9]+)+$",
                        'message' => 'O handle deve ter entre 3 e 20 caracteres e pode conter alfanumerico e pelo menos um (.)',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-check-handle-url' => $this->router->generate(
                        "app_business.api_check_handle", [], RouterInterface::ABSOLUTE_URL
                    ) 
                ],
                'constraints' => [
                    new NotBlank(message: 'O handle é obrigatório.'),
                    new Length(
                        min: 3,
                        max: 20,
                        minMessage: 'O handle deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'O handle não pode ter mais de {{ limit }} caracteres.',
                    ),
                    new Regex(
                        pattern: "/^[a-z0-9]+(?:\.[a-z0-9]+)+$/u",
                        message: 'O handle deve ter entre 3 e 20 caracteres e pode conter alfanumerico e pelo menos um (.)',
                    ),
                ],
            ]);
    }
    

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommercialAccount::class
        ]);
    }
}
