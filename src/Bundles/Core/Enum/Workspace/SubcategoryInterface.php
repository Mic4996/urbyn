<?php

namespace App\Bundles\Core\Enum\Workspace;

interface SubcategoryInterface
{
    public static function getCategory(): CategoryType;
    public static function getList(): array;
}
