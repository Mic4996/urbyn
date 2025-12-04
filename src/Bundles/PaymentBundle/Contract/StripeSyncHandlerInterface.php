<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;

/**
 * Interface base para todos os serviços que realizam sincronização
 * entre entidades locais e objetos correspondentes no Stripe.
 */
interface StripeSyncHandlerInterface
{
    /**
     * Envia (push) os dados locais para o Stripe.
     * Cria ou atualiza o objeto remoto conforme necessário.
     *
     * @param StripeSyncableInterface $entity
     * @return StripeSyncableInterface Entidade atualizada após o push
     */
    public function push(StripeSyncableInterface $entity): StripeSyncableInterface;

    /**
     * Importa (pull) os dados do Stripe e atualiza ou cria a entidade local correspondente.
     *
     * @param string $stripeId ID do objeto no Stripe (ex: "prod_ABC123")
     * @return StripeSyncableInterface Entidade local atualizada/criada
     */
    public function pull(string $stripeId): StripeSyncableInterface;

    /**
     * Remove o objeto correspondente do Stripe (opcional).
     *
     * @param StripeSyncableInterface $entity
     * @return bool True se removido com sucesso
     */
    public function delete(StripeSyncableInterface $entity): bool;

    /**
     * Importa todos os objetos do tipo correspondente do Stripe.
     * Implementações devem lidar com paginação automaticamente.
     *
     * @return array<int, StripeSyncableInterface> Entidades criadas/atualizadas
     */
    public function pullAll(): array;
}
