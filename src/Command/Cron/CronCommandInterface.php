<?php

namespace App\Command\Cron;

interface CronCommandInterface
{
    /**
     * Retorna a expressão cron (ex: * * * * *)
     */
    public function getCronExpression(): string;

    /**
     * Retorna uma descrição amigável do que a cron faz.
     */
    public function getCronDescription(): string;

    /**
     * Retorna o nível de importância (CRÍTICA, ALTA, BAIXA)
     */
    public function getCronImportance(): string;
}