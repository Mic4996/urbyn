<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum AutomobileMotorcyclesSubcategoryType: string implements LabelledEnumInterface
{

    // Venda de carros e automóveis
    case CAR_SALES = 'venda-de-carros';

    // Oficina mecânica de carros (reparo em geral)
    case CAR_REPAIR = 'oficina-mecanica-carros';

    // Loja de peças e acessórios para carros
    case CAR_PARTS_ACCESSORIES = 'pecas-e-acessorios-carros';

    // Serviços rápidos (troca de óleo, alinhamento, etc.)
    case QUICK_CAR_SERVICES = 'servicos-rapidos-carros';

    // Lojas de produtos automotivos (cosméticos, som, limpeza, etc.)
    case CAR_PRODUCTS_STORE = 'loja-produtos-automotivos';

    // Venda de motos
    case MOTORCYCLE_SALES = 'venda-de-motos';

    // Oficina mecânica de motos (reparo em geral)
    case MOTORCYCLE_REPAIR = 'oficina-mecanica-motos';

    // Loja de peças e acessórios para motos
    case MOTORCYCLE_PARTS_ACCESSORIES = 'pecas-e-acessorios-motos';

    // Serviços rápidos para motos (óleo, elétrica, etc.)
    case QUICK_MOTORCYCLE_SERVICES = 'servicos-rapidos-motos';

    // Lojas de produtos para motos (capacetes, baús, limpeza, etc.)
    case MOTORCYCLE_PRODUCTS_STORE = 'loja-produtos-motos';

    public function getLabel(): string
    {
        return match ($this) {
            self::CAR_SALES => 'Venda de Carros',
            self::CAR_REPAIR => 'Oficina Mecânica (Carros)',
            self::CAR_PARTS_ACCESSORIES => 'Peças e Acessórios (Carros)',
            self::QUICK_CAR_SERVICES => 'Serviços Rápidos (Carros)',
            self::CAR_PRODUCTS_STORE => 'Lojas de Produtos Automotivos',

            self::MOTORCYCLE_SALES => 'Venda de Motos',
            self::MOTORCYCLE_REPAIR => 'Oficina Mecânica (Motos)',
            self::MOTORCYCLE_PARTS_ACCESSORIES => 'Peças e Acessórios (Motos)',
            self::QUICK_MOTORCYCLE_SERVICES => 'Serviços Rápidos (Motos)',
            self::MOTORCYCLE_PRODUCTS_STORE => 'Lojas de Produtos para Motos',
        };
    }


}