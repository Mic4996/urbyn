<?php

namespace App\Bundles\PaymentBundle\Service;

class FeatureAccess
{
    public function __construct(private readonly ?array $feature)
    {}

    /**
     * Verifica se o recurso está ativo ou habilitado.
     * * Implementa a lógica de "access" baseada no type e no value.
     * Retorna true se:
     * O tipo é ACCESS/BOOLEAN e 'enabled' é true no value.
     * O tipo é LIMIT e o limite (max_count) é > 0.
     */
    public function isEnabled(): bool
    {
        if (!$this->feature) {
            return false;
        }

        $type = $this->feature['type'];
        $value = $this->feature['value'] ?? [];

        // Tipos BOOLEAN ou ACCESS dependem da chave 'enabled' (ou simplesmente da existência do Entitlement)
        if ($type === 'boolean' || $type === 'access') {
            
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
        if ($type === 'limit') {
            return $this->getLimit() > 0;
        }

        return false;
    }

    /**
     * Retorna o limite numérico (capacidade) do recurso.
     * * Para tipos LIMIT, retorna o 'max_count'.
     * Para outros tipos (BOOLEAN/ACCESS) que estão habilitados, retorna 1 como capacidade mínima.
     */
    public function getLimit(int $default = 0): int
    {
        if (!$this->feature) {
            return $default;
        }

        $type = $this->feature['type'];
        $value = $this->feature['value'] ?? [];
        
        // Tipo LIMIT: Retorna o 'max_count'
        if ($type === 'limit' && isset($value['max_count'])) {
            return (int) $value['max_count'];
        }

        // Outros tipos habilitados: Capacidade mínima (1)
        if ($this->isEnabled()) {
            return 1;
        }

        return 0;
    }
}