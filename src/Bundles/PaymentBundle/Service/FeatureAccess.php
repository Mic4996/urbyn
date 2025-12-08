<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\EntitlementType;

/**
 * Adapter para interpretar o tipo e valor (type/value) de um Entitlement.
 * Garante métodos semânticos para verificação de acesso e limites.
 */
class FeatureAccess
{
    private Entitlement $entitlement;

    public function __construct(Entitlement $entitlement)
    {
        $this->entitlement = $entitlement;
    }

    /**
     * Retorna a Entitlement original.
     */
    public function getEntitlement(): Entitlement
    {
        return $this->entitlement;
    }

    /**
     * Verifica se o recurso está ativo ou habilitado.
     * * Implementa a lógica de "access" baseada no type e no value.
     * Retorna true se:
     * O tipo é ACCESS/BOOLEAN e 'enabled' é true no value.
     * O tipo é LIMIT e o limite (max_count) é > 0.
     */
    public function isEnabled(): bool
    {
        $type = $this->entitlement->getType();
        $value = $this->entitlement->getValue() ?? [];

        // Tipos BOOLEAN ou ACCESS dependem da chave 'enabled' (ou simplesmente da existência do Entitlement)
        if ($type === EntitlementType::BOOLEAN || $type === EntitlementType::ACCESS) {
            
            // Se o Entitlement existe, mas o value é vazio, assumimos habilitado (acesso puro)
            if (empty($value)) {
                return true;
            }

            // Verifica a chave 'enabled'
            if (isset($value['enabled'])) {
                $status = strtolower((string) $value['enabled']);
                return $status === 'true' || $status === '1' || $status === true;
            }
            
            // Se for ACCESS e o value tiver outro identificador (ex: 'module'), assumimos habilitado
            return true;
        }

        // Tipo LIMIT é habilitado se houver um limite > 0
        if ($type === EntitlementType::LIMIT) {
            return $this->getLimit() > 0;
        }

        return false;
    }

    /**
     * Retorna o limite numérico (capacidade) do recurso.
     * * Para tipos LIMIT, retorna o 'max_count'.
     * Para outros tipos (BOOLEAN/ACCESS) que estão habilitados, retorna 1 como capacidade mínima.
     */
    public function getLimit(): int
    {
        $type = $this->entitlement->getType();
        $value = $this->entitlement->getValue() ?? [];
        
        // Tipo LIMIT: Retorna o 'max_count'
        if ($type === EntitlementType::LIMIT && isset($value['max_count'])) {
            return (int) $value['max_count'];
        }

        // Outros tipos habilitados: Capacidade mínima (1)
        if ($this->isEnabled()) {
            return 1;
        }

        return 0;
    }
}