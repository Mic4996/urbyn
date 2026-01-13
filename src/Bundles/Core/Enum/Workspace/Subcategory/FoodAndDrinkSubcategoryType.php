<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum FoodAndDrinkSubcategoryType: string implements LabelledEnumInterface
{

    // Restaurante
    case RESTAURANTE = 'restaurante';
    // Doceria
    case DOCERIA = 'doceria';
    // Mercearia
    case MERCEARIA = 'mercearia';
    // Lanchonete
    case LANCHONETE = 'lanchonete';
    // Padaria
    case PADARIA = 'padaria';
    // Loja de conveniência
    case LOJA_DE_CONVENIENCIA = 'loja-de-conveniencia';
    // Serviço de entrega de comida
    case SERVICO_ENTREGA_COMIDA = 'servico-entrega-comida';
    // Cafeteria
    case CAFETERIA = 'cafeteria';
    // Açougue
    case ACOUGUE = 'acougue';
    // Empresa de agua engarrafada
    case EMPRESA_AGUA_ENGARRAFADA = 'empresa-agua-engarrafada';
    // Barraca de comida
    case BARRACA_COMIDA = 'barraca-comida';
    // Serviço de buffet
    case SERVICO_BUFFET = 'servico-buffet';
    // Atacadista de alimentos
    case ATACADISTA_ALIMENTOS = 'atacadista-alimentos';
    // Distribuidora de bebidas
    case DISTRIBUIDORA_BEBIDAS = 'distribuidora-bebidas';
    // Distrubuidor de serviços de alimentos
    case DISTRIBUIDOR_SERVIÇOS_ALIMENTOS = 'distribuidor-servicos-alimentos';
    // Comida saudável
    case COMIDA_SAUDAVEL = 'comida-saudavel';
    // Comida congelada
    case COMIDA_CONGELADA = 'comida-congelada';
    // Alimentos naturais
    case ALIMENTOS_NATURAIS = 'alimentos-naturais';
    // Empório
    case EMPORIO = 'emporio';

    // Pizzeria
    case PIZZARIA = 'pizzaria';

    // Hamburgueria
    case HAMBURGUERIA = 'hamburgueria';

    // Sorveteria
    case SORVETERIA = 'sorveteria';

    // Pasteleria
    case PASTELERIA = 'pasteleria';
    

    public function getLabel(): string
    {
        return match ($this) {
            self::RESTAURANTE => 'Restaurante',
            self::DOCERIA => 'Doceria',
            self::MERCEARIA => 'Mercearia',
            self::LANCHONETE => 'Lanchonete',
            self::PADARIA => 'Padaria',
            self::LOJA_DE_CONVENIENCIA => 'Loja de conveniência',
            self::SERVICO_ENTREGA_COMIDA => 'Serviço de entrega de comida',
            self::CAFETERIA => 'Cafeteria',
            self::ACOUGUE => 'Açougue',
            self::EMPRESA_AGUA_ENGARRAFADA => 'Empresa de água engarrafada',
            self::BARRACA_COMIDA => 'Barraca de comida',
            self::SERVICO_BUFFET => 'Serviço de buffet',
            self::ATACADISTA_ALIMENTOS => 'Atacadista de alimentos',
            self::DISTRIBUIDORA_BEBIDAS => 'Distribuidora de bebidas',
            self::DISTRIBUIDOR_SERVIÇOS_ALIMENTOS => 'Distribuidor de serviços de alimentos',
            self::COMIDA_SAUDAVEL => 'Comida saudável',
            self::COMIDA_CONGELADA => 'Comida congelada',
            self::ALIMENTOS_NATURAIS => 'Alimentos naturais',
            self::EMPORIO => 'Empório',
            self::PIZZARIA => 'Pizzaria',
            self::HAMBURGUERIA => 'Hamburgueria',
            self::SORVETERIA => 'Sorveteria',
            self::PASTELERIA => 'Pasteleria',
        };
    }
}
