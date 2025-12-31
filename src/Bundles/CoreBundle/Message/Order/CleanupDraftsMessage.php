<?php

namespace App\Bundles\CoreBundle\Message\Order;

/**
 * Mensagem de gatilho para o processo de limpeza global de pedidos expirados.
 * Esta classe é propositalmente simples, servindo apenas como sinalizador 
 * para o GlobalCleanupHandler.
 */
final class CleanupDraftsMessage
{
    /**
     * No futuro, se quisermos limpar plugins específicos em horários diferentes,
     * poderíamos adicionar propriedades como 'pluginContext' aqui.
     */
    public function __construct() {}
}