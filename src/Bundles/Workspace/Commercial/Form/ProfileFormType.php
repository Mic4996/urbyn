<?php

namespace App\Bundles\Workspace\Commercial\Form;

use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Core\Enum\Workspace\CategorySubcategoryMap;
use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryRegistry;
use App\Helper\FormIdHelper;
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
use Symfony\Component\Form\FormView;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class ProfileFormType extends AbstractType
{
    public function __construct(
        private readonly CategorySubcategoryMap $subcategoryMap,
        private readonly SubcategoryRegistry $registry,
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
                    'maxlength' => 120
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
                    'maxlength' => 100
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
                'choices' => $this->getSortedCategories(),
                'choice_label' => fn(CategoryType $c) => $c->getLabel(),
                'choice_value' => fn(?CategoryType $c) => $c?->value,
                'attr' => [
                    'data-subcategories-url' => $this->router->generate("core_bundle.api_workspace.subcategories", [], RouterInterface::ABSOLUTE_URL),
                    'data-auto-load' => 'true'
                ],
                'constraints' => [
                    new NotBlank(message: 'A categoria é obrigatória.'),
                ],
            ]);

        $formModifier = function (FormInterface $form, ?CategoryType $category) {
          
            $choices = $category == null ? [] : $this->subcategoryMap->getSubcategoryOptions($category);
            usort($choices, fn($a, $b) => strcmp($a['label'], $b['label']));
            $options = [];
            foreach ($choices as $choice) {
                $options[$choice['label']] = $choice['value']; 
            }

            $form->add('subcategory', ChoiceType::class, [
                'label' => 'Subcategoria (opcional)',
                'placeholder' => 'Escolha uma subcategoria...',
                'choices' => $options,
                'required' => false,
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

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
            $form = $event->getForm();
            $data = $form->getData();

            if (!$data instanceof CommercialAccount) {
                return;
            }

            $category = $data->getCategory();
            $subcategorySlug = $data->getSubcategory();

            // Validação de obrigatoriedade para "Outros"
            if ($category?->value === CategoryType::OTHER->value && empty($subcategorySlug)) {
                $form->get('subcategory')->addError(new FormError('A subcategoria é obrigatória para a categoria "Outros".'));
                return;
            }

            // Persistência do Label amigável (se uma subcategoria foi selecionada)
            if (!empty($subcategorySlug)) {
                $label = $this->registry->getSubcategoryName($category, $subcategorySlug);
                $data->setSubcategory($subcategorySlug, $label); 
            } else {
                $data->setSubcategory(null);
            }
        });
    }

    private function getSortedCategories(): array
    {
        $categories = CategoryType::cases();
        usort($categories, fn(CategoryType $a, CategoryType $b) => strcmp($a->getLabel(), $b->getLabel()));
        return $categories;
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Feedback para Nome
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$",
            // Mensagem mais curta e clara
            'message' => 'Use apenas letras, números e pontuação básica.', 
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Feedback para Slogan
        $view['slogan']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{3,100}$",
            'message' => 'Evite caracteres especiais incomuns no seu slogan.',
            'feedback-id' => FormIdHelper::feedbackId($view['slogan']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommercialAccount::class,
            'csrf_protection' => true,
        ]);
    }
}
