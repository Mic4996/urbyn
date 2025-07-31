<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\Enum\CategorySubcategoryMap;
use App\Bundles\Workspace\Enum\CategoryType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class BusinessProfileFormType extends AbstractType
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome do seu Negócio',
                'required' => true,
                'help' => 'Você poderá mudar o nome do negócio mais tarde.',
                'attr' => [
                    'placeholder' => 'Ex: Minha Loja Online',
                    'autocomplete' => 'off',
                    'minlength' => 2,
                    'maxlength' => 120,
                    'data-pattern' => json_encode([
                        'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$",
                        'message' => 'Nome inválido!',
                        'feedback-id' => 'business_profile_form_name_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(message: 'O nome é obrigatório.'),
                    new Length(min: 2, max: 120, minMessage: 'O nome deve ter pelo menos {{ limit }} caracteres.', maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$/u', message: 'Nome inválido. Use apenas letras, números, espaços e caracteres como: - _ . & , ( ) /'),
                    new Regex(pattern: "/^\S+(?:\s\S+)*$/", message: 'O nome não pode começar ou terminar com espaços em branco.'),
                ],
            ])
            ->add('slogan', TextareaType::class, [
                'label' => 'Slogan do Negócio (opcional)',
                'required' => false,
                'help' => 'Um breve slogan para o seu negócio.',
                'attr' => [
                    'placeholder' => 'Nosso slogan é...',
                    'rows' => 3,
                    'minlength' => 3,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{3,100}$",
                        'message' => 'Slogan inválido!',
                        'feedback-id' => 'business_profile_form_slogan_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new Length(max: 100, maxMessage: 'O slogan não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{3,100}$/u', message: 'Slogan inválido. Use apenas letras, números, espaços e caracteres como: - _ . & , ( ) /'),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Categoria Principal',
                'required' => true,
                'placeholder' => 'Escolha uma categoria...',
                'choices' => CategoryType::cases(),
                'choice_label' => fn(CategoryType $c) => $c->getLabel(),
                'choice_value' => fn(?CategoryType $c) => $c?->value,
                'attr' => [
                    'data-subcategories-url' => $this->router->generate("app_business.api_subcategories", [], RouterInterface::ABSOLUTE_URL)
                ],
                'constraints' => [
                    new NotBlank(message: 'A categoria é obrigatória.'),
                ],
            ]);

            $formModifier = function (FormInterface $form, ?CategoryType $category) {
                $choices = [];
                if ($category) {
                    $choices = CategorySubcategoryMap::getSubcategoryOptions($category);
                }

                $form->add('subcategory', ChoiceType::class, [
                    'label' => 'Subcategoria (opcional)',
                    'placeholder' => 'Escolha uma subcategoria...',
                    'choices' => $choices ?  
                        array_combine(
                            array_map(fn($c) => $c['label'], $choices),
                            array_map(fn($c) => $c['value'], $choices)
                        ) : [],
                    'required' => false, // Subcategoria é opcional
                ]);
            };

            // Inicializa (ex: em edição)
            $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($formModifier) {
                $data = $event->getData();
                $category = $data?->getCategory();
                $formModifier($event->getForm(), $category);
            });

            // Atualiza após envio
            $builder->get('category')->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($formModifier) {
                $category = $event->getForm()->getData();
                $formModifier($event->getForm()->getParent(), $category);
            });

            // Adiciona validação customizada para subcategoria se categoria for "Outros"
            $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
                $form = $event->getForm();
                $data = $form->getData();

                // Se a categoria for "Outros" e a subcategoria estiver vazia, adiciona erro
                if (
                    $data instanceof CommercialAccount && // Garante que é a entidade correta
                    $data->getCategory()?->value === CategoryType::OTHER->value &&
                    empty($data->getSubcategory())
                ) {
                    $form->get('subcategory')->addError(new FormError('A subcategoria é obrigatória para a categoria "Outros".'));
                }
            });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommercialAccount::class,
            'csrf_protection' => true, // Habilitado por padrão no Symfony
        ]);
    }
}
