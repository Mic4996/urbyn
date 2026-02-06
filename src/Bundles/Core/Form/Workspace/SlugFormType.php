<?php

namespace App\Bundles\Core\Form\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class SlugFormType extends AbstractType
{
    public function __construct(
        private readonly RouterInterface $router
    ){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('slug', TextType::class, [
                'label' => false,
                'required' => true,
                'attr' => [
                    'placeholder' => 'Digite o novo slug',
                    'autocomplete' => 'off',
                    'minlength' => 3,
                    'maxlength' => 20,
                    'data-check-slug-url' => $this->router->generate(
                        "core_bundle.api_workspace_check_slug", [], RouterInterface::ABSOLUTE_URL
                    ) 
                ],
                'constraints' => [
                    new NotBlank(message: 'O slug é obrigatório.'),
                    new Length(
                        min: 3,
                        max: 20,
                        minMessage: 'O slug deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'O slug não pode ter mais de {{ limit }} caracteres.',
                    ),
                    new Regex(
                        pattern: "/^[a-z0-9]+(?:\.[a-z0-9]+)+$/u",
                        message: 'O slug deve ter entre 3 e 20 caracteres e pode conter alfanumerico e pelo menos um (.)',
                    ),
                ],
            ]);
    }
    
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['slug']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[a-z0-9]+(?:\.[a-z0-9]+)+$",
            'message' => 'O slug deve ter entre 3 e 20 caracteres e pode conter alfanumerico e pelo menos um (.)',
            'feedback-id' => FormIdHelper::feedbackId($view['slug']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WorkspaceProfile::class
        ]);
    }
}
