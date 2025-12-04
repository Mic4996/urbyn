<?php

namespace App\Console\Filters;

use App\Helper\Console\ChoiceStringHelper;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ConsoleFilters
{
    public static function askActiveOnly(
        HelperInterface $helper,
        InputInterface $input,
        OutputInterface $output
    ): bool {
        $choice = ChoiceStringHelper::ask(
            $helper,
            $input,
            $output,
            'Quais listar?',
            [
                '0' => 'Apenas Ativos',
                '1' => 'Todos (incluindo inativos)',
            ],
            '0'
        );

        return $choice === '0';
    }

}
