<?php

namespace App\Bundles\Core\Enum\Workspace;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class AsSubcategoryProvider
{
    public function __construct(
        public CategoryType $category
    ) {}
}