<?php

namespace App\Bundles\Core\Enum\Workspace;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\String\Slugger\AsciiSlugger;

class SubcategoryRegistry
{
    /** @var array<string, SubcategoryInterface> */
    private array $map = [];
    
    /** @var array<string, array<string, string>> Cache para as escolhas processadas */
    private array $choicesCache = [];

    /**
     * @param iterable<SubcategoryInterface> $providers
     */
    public function __construct(
        #[AutowireIterator('app.subcategory_provider')] 
        iterable $providers
    ) {
        foreach ($providers as $provider) {
            $this->map[$provider::getCategory()->value] = $provider;
        }
    }

    /**
     * Retorna as opções no formato [slug => label] automaticamente.
     */
    public function getChoicesForCategory(CategoryType $category): array
    {
        $catValue = $category->value;

        // Retorna do cache se já tiver sido processado nesta requisição
        if (isset($this->choicesCache[$catValue])) {
            return $this->choicesCache[$catValue];
        }

        $provider = $this->map[$catValue] ?? null;
        if (!$provider) {
            return [];
        }

        $names = $provider::getList();
        sort($names, SORT_STRING | SORT_FLAG_CASE);
        
        $choices = [];
        $slugger = new AsciiSlugger();
        
        foreach ($names as $name) {
            $slug = $slugger->slug($name)->lower()->toString();
            $choices[$slug] = $name;
        }

        // Armazena no cache e retorna
        return $this->choicesCache[$catValue] = $choices;
    }

    public function getSubcategoryName(CategoryType $category, string $subcategory): ?string
    {
        $choices = $this->getChoicesForCategory($category);
        return $choices[$subcategory] ?? null;
    }
}