<?php

namespace App\Bundles\Core\Enum\Workspace;

class CategorySubcategoryMap
{
    public function __construct(
        private SubcategoryRegistry $subcategoryRegistry
    ) {}

    /**
     * Retorna os dados no formato [ {value: 'slug', label: 'Nome'}, ... ]
     * para consumo direto no frontend/selects.
     */
    public function getSubcategoryOptions(CategoryType|string $category): array
    {
        if (is_string($category)) {
            $category = CategoryType::tryFrom($category);
        }

        if (!$category instanceof CategoryType) {
            throw new \InvalidArgumentException('Categoria inválida.');
        }
        
        $choices = $this->subcategoryRegistry->getChoicesForCategory($category);
        $options = [];
        foreach ($choices as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * Retorna apenas o label legível da subcategoria.
     */
    public function getSubcategoryLabel(CategoryType $category, string $subcategoryValue): ?string
    {
        $choices = $this->subcategoryRegistry->getChoicesForCategory($category);
        return $choices[$subcategoryValue] ?? null;
    }
}