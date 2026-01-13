<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum EntertainmentSubcategoryType: string implements LabelledEnumInterface
{
    case CINEMA = 'cinema';
    case TEATRO = 'teatro';
    case CASAS_DE_SHOW = 'casas-de-show';
    case PARQUES_E_AQUATICOS = 'parques-e-aquaticos';
    case MUSEUS_E_CULTURA = 'museus-e-cultura';
    case EVENTOS_E_PRODUCOES = 'eventos-e-producoes';
    case ARTISTAS_E_BANDAS = 'artistas-e-bandas';
    case BOATES_E_BALADAS = 'boates-e-baladas';
    case BUFFET_INFANTIL = 'buffet-infantil';
    case ESPACO_PARA_EVENTOS = 'espaco-para-eventos';
    case LOCACAO_DE_EQUIPAMENTOS = 'locacao-de-equipamentos';
    case ESCOLA_DE_ARTES = 'escola-de-artes';
    // Museu
    case MUSEU = 'museu';
    // Centro de convenções
    case CENTRO_DE_CONVENCOES = 'centro-de-convencao';
    // Centro cultural
    case CENTRO_CULTURAL = 'centro-cultural';
    // Centro de eventos
    case CENTRO_DE_EVENTOS = 'centro-de-eventos';
    // Centro de exposições
    case CENTRO_DE_EXPOSICOES = 'centro-de-exposicoes';
    // Galeria de arte
    case GALERIA_DE_ARTE = 'galeria-de-arte';
    // Parque de diversões
    case PARQUE_DE_DIVERSOES = 'parque-de-diversoes';

    public function getLabel(): string
    {
        return match($this) {
            self::CINEMA => 'Cinema',
            self::TEATRO => 'Teatro',
            self::CASAS_DE_SHOW => 'Casas de show',
            self::PARQUES_E_AQUATICOS => 'Parques e aquáticos',
            self::MUSEUS_E_CULTURA => 'Museus e cultura',
            self::EVENTOS_E_PRODUCOES => 'Eventos e produções',
            self::ARTISTAS_E_BANDAS => 'Artistas e bandas',
            self::BOATES_E_BALADAS => 'Boates e baladas',
            self::BUFFET_INFANTIL => 'Buffet infantil',
            self::ESPACO_PARA_EVENTOS => 'Espaço para eventos',
            self::LOCACAO_DE_EQUIPAMENTOS => 'Locação de equipamentos',
            self::ESCOLA_DE_ARTES => 'Escola de artes',
            // Museu
            self::MUSEU => 'Museu',
            // Centro de convenções
            self::CENTRO_DE_CONVENCOES => 'Centro de convenções',
            // Centro cultural
            self::CENTRO_CULTURAL => 'Centro cultural',
            // Centro de eventos
            self::CENTRO_DE_EVENTOS => 'Centro de eventos',
            // Centro de exposições
            self::CENTRO_DE_EXPOSICOES => 'Centro de exposições',
            // Galeria de arte
            self::GALERIA_DE_ARTE => 'Galeria de arte',
            // Parque de diversões
            self::PARQUE_DE_DIVERSOES => 'Parque de diversões'
        };
    }
}
