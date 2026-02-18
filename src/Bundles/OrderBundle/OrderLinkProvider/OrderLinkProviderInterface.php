<?php

namespace App\Bundles\OrderBundle\OrderLinkProvider;

use App\Entity\Abstracts\AbstractOrder;

interface OrderLinkProviderInterface
{
    /**
     * Verifica se este provedor suporta o tipo de ordem enviada.
     */
    public function supports(AbstractOrder $order): bool;

    /**
     * Retorna a URL absoluta para o painel do cliente.
     */
    public function getClientLink(AbstractOrder $order): string;
    
    /**
     * Opcional: Retorna a URL para o painel administrativo.
     */
    public function getAdminLink(AbstractOrder $order): string;
}