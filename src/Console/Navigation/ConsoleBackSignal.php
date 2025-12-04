<?php

namespace App\Console\Navigation;

class ConsoleBackSignal extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('BACK');
    }
}
