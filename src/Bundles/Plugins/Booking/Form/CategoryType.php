<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $catalog = $options['catalog'];
        $currentCategory = $builder->getData();

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome da Categoria',
                'attr' => [
                    'placeholder' => 'Ex: Bebidas, Roupas Masculinas...',
                    'maxlength' => 50
                ],
                'constraints' => [
                    new NotBlank(message: 'O nome da categoria é obrigatório.'),
                    new Length(max: 50, maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.'),
                ],
            ])
            ->add('parent', EntityType::class, [
                'class' => Category::class,
                'label' => 'Categoria Pai (Opcional)',
                'placeholder' => '-- Esta é uma Categoria Principal --',
                'required' => false,
                'choice_label' => 'name',
                'query_builder' => function (CategoryRepository $repo) use ($catalog, $currentCategory) {
                    $qb = $repo->createQueryBuilder('c')
                        ->where('c.catalog = :catalog')
                        ->andWhere('c.parent IS NULL') // Apenas categorias "Root" podem ser pais
                        ->setParameter('catalog', $catalog)
                        ->orderBy('c.name', 'ASC');

                    // Se estiver editando, não pode ser pai de si mesma
                    if ($currentCategory && $currentCategory->getId()) {
                        $qb->andWhere('c.id != :currentId')
                           ->setParameter('currentId', $currentCategory->getId());
                    }

                    return $qb;
                },
                'help' => 'Selecione um pai para criar uma subcategoria.',
            ])
            ->add('iconFile', FileType::class, [
                'label' => 'Ícone da Categoria (1:1)',
                'mapped' => false,
                'required' => false,
                'attr' => ['accept' => 'image/*'],
                'constraints' => [
                    new Image([
                        'maxSize' => '1024k',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'],
                        'maxSizeMessage' => 'O ícone deve ter no máximo 1MB.',
                    ])
                ],
            ])
            ->add('bannerFile', FileType::class, [
                'label' => 'Banner da Categoria (16:9)',
                'mapped' => false,
                'required' => false,
                'attr' => ['accept' => 'image/*'],
                'constraints' => [
                    new Image([
                        'maxSize' => '2M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
                        'maxSizeMessage' => 'O banner deve ter no máximo 2MB.',
                    ])
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
            'catalog' => null,
        ]);

        $resolver->setRequired('catalog');
    }
}