<?php

namespace App\Bundles\PaymentBundle\Service;

class FeatureAccess
{
    public function __construct(private readonly ?array $feature)
    {}

    public function isEnabled(): bool
    {
        if (!$this->feature) {
            return false;
        }

        $type = $this->feature['type'];
        $value = $this->feature['value'] ?? [];

        if ($type === 'boolean' || $type === 'access') {
            if (empty($value)) {
                return true;
            }

            if (isset($value['enabled'])) {
                $status = strtolower((string) $value['enabled']);
                return $status === 'true' || $status === '1' || $status === 'active';
            }
            
            return true;
        }

        if ($type === 'limit') {
            $maxCount = (int) ($value['max_count'] ?? 0);
            return $maxCount > 0;
        }

        return false;
    }

    public function getLimit(int $default = 0): int
    {
        if (!$this->feature) {
            return $default;
        }

        $type = $this->feature['type'];
        $value = $this->feature['value'] ?? [];
        
        if ($type === 'limit') {
            return (int) ($value['max_count'] ?? $default);
        }

        // Para boolean/access, verificamos a lógica de enabled sem recursão
        // Se estiver habilitado, retorna 1, se não, 0.
        return $this->isEnabled() ? 1 : 0;
    }
}