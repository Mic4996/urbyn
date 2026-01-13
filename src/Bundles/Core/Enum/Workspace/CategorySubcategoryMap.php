<?php

namespace App\Bundles\Core\Enum\Workspace;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\Subcategory\{
    AdvertisingMarketingSubcategoryType,
    AutomobileMotorcyclesSubcategoryType,
    BeautySubcategoryType,
    CommercialIndustrialSubcategoryType,
    ConstructionProfessionalSubcategoryType,
    EducationSubcategoryType,
    EntertainmentSubcategoryType,
    FoodAndDrinkSubcategoryType,
    HotelAccommodationSubcategoryType,
    LocalServiceSubcategoryType,
    MediaCompanySubcategoryType,
    OtherSubcategoryType,
    RealEstateSubcategoryType,
    RetailSubcategoryType,
    ScienceTechnologyEngineeringSubcategoryType,
    SportsSubcategoryType,
    TravelTransportSubcategoryType
};

class CategorySubcategoryMap
{
    /**
     * Retorna a enum de subcategoria para a categoria dada.
     *
     * @param CategoryType $category
     * @return class-string<LabelledEnumInterface>|null
     */
    public static function getSubcategoryEnum(CategoryType $category): ?string
    {
        return match ($category) {
            
            CategoryType::RETAIL_STORE => RetailSubcategoryType::class,
            CategoryType::FOOD_AND_DRINK => FoodAndDrinkSubcategoryType::class,
            CategoryType::EDUCATION => EducationSubcategoryType::class,
            CategoryType::SPORTS => SportsSubcategoryType::class,   
            CategoryType::LOCAL_SERVICE => LocalServiceSubcategoryType::class,
            CategoryType::PROFESSIONAL_SERVICE => ConstructionProfessionalSubcategoryType::class,
            CategoryType::COMMERCIAL => CommercialIndustrialSubcategoryType::class,
            CategoryType::HOTEL => HotelAccommodationSubcategoryType::class,
            CategoryType::SCIENCE_TECHNOLOGY_ENGINEERING => ScienceTechnologyEngineeringSubcategoryType::class,
            CategoryType::BEAUTY => BeautySubcategoryType::class,
            CategoryType::ENTERTAINMENT => EntertainmentSubcategoryType::class,
            CategoryType::REAL_ESTATE => RealEstateSubcategoryType::class,
            CategoryType::TRAVEL_TRANSPORT => TravelTransportSubcategoryType::class,
            CategoryType::ADVERTISING_MARKETING => AdvertisingMarketingSubcategoryType::class,
            CategoryType::MEDIA_COMPANY => MediaCompanySubcategoryType::class,
            CategoryType::AUTOMOBILE_MOTORCYCLE => AutomobileMotorcyclesSubcategoryType::class,
            CategoryType::OTHER => OtherSubcategoryType::class,

            default => null,
        };
    }

    /**
     * Retorna as opções de subcategoria para a categoria dada.
     *
     * @param CategoryType|string $category
     * @return array<string, string>
     */
    public static function getSubcategoryChoices(CategoryType|string $category): array
    {
        if (is_string($category)) {
            $category = CategoryType::tryFrom($category);
        }

        if (!$category instanceof CategoryType) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid category: %s',
                $category
            ));
        }

        $enumClass = self::getSubcategoryEnum($category);
        if (!$enumClass) {
            return [];
        }

        if (!is_subclass_of($enumClass, LabelledEnumInterface::class)) {
            throw new \InvalidArgumentException(sprintf(
                'Class %s must implement %s',
                $enumClass,
                LabelledEnumInterface::class
            ));
        }
        
        /** @var LabelledEnumInterface[] $cases */
        $cases = $enumClass::cases();

        return array_combine(
            array_map(fn(LabelledEnumInterface $case) => $case->getLabel(), $cases),
            array_map(fn(LabelledEnumInterface $case) => $case->value, $cases)
        );
    }


    /**
     * Retorna os dados de subcategorias no formato [ {value, label}, ... ]
     *
     * @param CategoryType|string $category
     * @return array<array{value: string, label: string}>
     */
    public static function getSubcategoryOptions(CategoryType|string $category): array
    {
        if (is_string($category)) {
            $category = CategoryType::tryFrom($category);
        }

        if (!$category instanceof CategoryType) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid category: %s',
                $category
            ));
        }

        $enumClass = self::getSubcategoryEnum($category);

        if (!$enumClass) {
            return [];
        }

        if (!is_subclass_of($enumClass, LabelledEnumInterface::class)) {
            throw new \InvalidArgumentException(sprintf(
                'Class %s must implement %s',
                $enumClass,
                LabelledEnumInterface::class
            ));
        }

        return array_map(
            fn(LabelledEnumInterface $case) => [
                'value' => $case->value,
                'label' => $case->getLabel(),
            ],
            $enumClass::cases()
        );
    }

    /**
     * Retorna a subcategoria para a categoria dada.
     *
     * @param CategoryType $category
     * @param string $subcategory
     * @return LabelledEnumInterface|null
     */
    public static function getSubcategoryEnumByValue(CategoryType $category, string $subcategory): ?LabelledEnumInterface
    {
        $enumClass = self::getSubcategoryEnum($category);
        if (!$enumClass) {
            return null;
        }

        if (!is_subclass_of($enumClass, LabelledEnumInterface::class)) {
            throw new \InvalidArgumentException(sprintf(
                'Class %s must implement %s',
                $enumClass,
                LabelledEnumInterface::class
            ));
        }

        $case = $enumClass::tryFrom($subcategory);
        if (!$case) {
            return null;
        }
        return $case;

    }

    /**
     * Retorna as subcategorias para a categoria dada.
     *
     * @param CategoryType|string $category
     * @return array
     */
    public static function getSubcategoriesByCategory(CategoryType|string $category): array
    {
        if (is_string($category)) {
            $category = CategoryType::tryFrom($category);
        }

        if (!$category instanceof CategoryType) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid category: %s',
                $category
            ));
        }

        $enumClass = self::getSubcategoryEnum($category);
        if (!$enumClass) {
            return [];
        }

        if (!is_subclass_of($enumClass, LabelledEnumInterface::class)) {
            throw new \InvalidArgumentException(sprintf(
                'Class %s must implement %s',
                $enumClass,
                LabelledEnumInterface::class
            ));
        }

        /** @var LabelledEnumInterface[] $cases */
        $cases = $enumClass::cases();

        return $cases;
    }

}
