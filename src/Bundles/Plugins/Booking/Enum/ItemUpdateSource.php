<?php

namespace App\Bundles\Plugins\Booking\Enum;

enum ItemUpdateSource: string
{
    case ADMIN = 'admin';              // Alteração manual via painel
    case SYSTEM_STOCK = 'system_stock'; // Automação de estoque/venda
}