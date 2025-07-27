<?php

namespace App\Service\Stripe;

use App\Factory\StripeClientFactory;
use Stripe\StripeClient;

class FeatureManager {

    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function update(string $id, string $name, ?array $metadata = null) {
        $this->stripeClient->entitlements->features->update($id, [
            'name' => $name,
            'metadata' => $metadata
        ]);
    }

   public function featureExists(string $lookupKey): bool {
        $features = $this->stripeClient->entitlements->features->all(['lookup_key' => $lookupKey]);
        // verifica se e arquivado
        if (count($features->data) > 0) {
            foreach ($features->data as $feature) {
                if ($feature->active === false) {
                    return false;
                }
            }
        }
        return count($features->data) > 0;
   }

    /**
     * Cria um novo recurso no Stripe.
     * 
     * @param string $name O nome do recurso.
     * @param string $lookupKey A chave de lookup do recurso.
     * @param array $metadata Metadados adicionais para o recurso.
     * @return \Stripe\Entitlements\Feature|null O recurso criado ou null em caso de erro.
     */
    public function create(string $name, string $lookupKey, array $metadata): ?\Stripe\Entitlements\Feature {
        $featureStripe = $this->stripeClient->entitlements->features->create([
            'name' => $name,
            'lookup_key' => $lookupKey,
            'metadata' => $metadata,
        ]);
        return $featureStripe;
    }

    /**
     * Arquiva um recurso no Stripe.
     * 
     * @param string $featureId O ID do recurso a ser arquivado.
     * @return bool True se o recurso foi arquivado com sucesso, false caso contrário.
     */
    public function archive(string $featureId): \Stripe\Entitlements\Feature {
        return $this->stripeClient->entitlements->features->update($featureId, [
            'active' => false,
        ]);
    }
}