<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe\Entitlement;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\EntitlementType;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

class StripeEntitlementService
{
    private StripeClient $client;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->client = $this->stripeClientFactory->create();
    }

    /**
     * Retorna todos os entitlements registrados.
     *
     * @return Entitlement[]
     */
    public function listEntitlements(?string $productId = null): array
    {
        $repo = $this->em->getRepository(Entitlement::class);

        return $productId
            ? $repo->findBy(['productId' => $productId, 'active' => true], ['name' => 'ASC'])
            : $repo->findBy(['active' => true], ['name' => 'ASC']);
    }

    /**
     * Cria um novo entitlement localmente.
     */
    public function createEntitlement(
        string $code,
        string $name,
        EntitlementType $type,
        ?array $value = null,
        ?string $description = null,
        ?string $productId = null,
    ): Entitlement {
        try {
            $exists = $this->em->getRepository(Entitlement::class)->findOneBy(['code' => $code]);
            if ($exists) {
                throw new UserFacingException(sprintf('Já existe um entitlement com o código "%s".', $code));
            }

            $entitlement = new Entitlement();
            $entitlement->setCode($code);
            $entitlement->setName($name);
            $entitlement->setType($type);
            $entitlement->setValue($value);
            $entitlement->setDescription($description);
            $entitlement->setProductId($productId);
            $entitlement->setSynced(false); // Novo: Marcar como não sincronizado
            $entitlement->setActive(true);

            $this->em->persist($entitlement);
            $this->em->flush();

            return $entitlement;
        } catch (UserFacingException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao criar entitlement', [
                'code' => $code,
                'exception' => $e,
            ]);
            throw new UserFacingException('Não foi possível criar o entitlement.');
        }
    }

    /**
     * Atualiza um entitlement existente.
     */
    public function updateEntitlement(Entitlement $entitlement, array $fields): Entitlement
    {
        try {
            foreach ($fields as $key => $value) {
                $setter = 'set' . ucfirst($key);
                if (method_exists($entitlement, $setter)) {
                    $entitlement->$setter($value);
                }
            }

            $entitlement->setUpdatedAt(new \DateTimeImmutable());
            $entitlement->setSynced(false); // Modificado: Marcar como não sincronizado

            $this->em->persist($entitlement);
            $this->em->flush();

            return $entitlement;
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao atualizar entitlement', [
                'entitlement_id' => $entitlement->getId(),
                'fields' => $fields,
                'exception' => $e,
            ]);
            throw new UserFacingException('Não foi possível atualizar o entitlement.');
        }
    }

    /**
     * Desativa (soft delete) ou remove (hard delete) um entitlement.
     * Atualiza os metadados do Stripe para remover a referência.
     */
    public function deactivateAndRemoveEntitlement(Entitlement $entitlement, bool $hardDelete = false): void
    {
        try {
            // Se estiver vinculado a um produto Stripe, remover referência nos metadados
            if ($entitlement->getProductId()) {
                $product = $this->client->products->retrieve($entitlement->getProductId());
                $metadata = $product->metadata->toArray();

                if (!empty($metadata['entitlements'])) {
                    $currentEntitlements = array_filter(array_map('trim', explode(',', $metadata['entitlements'])));
                    $updatedEntitlements = array_diff($currentEntitlements, [$entitlement->getCode()]);

                    if ($updatedEntitlements !== $currentEntitlements) {
                        $this->client->products->update($entitlement->getProductId(), [
                            'metadata' => ['entitlements' => implode(',', $updatedEntitlements)],
                        ]);

                        $this->logger->info(sprintf(
                            'Entitlement "%s" removido dos metadados do produto Stripe "%s".',
                            $entitlement->getCode(),
                            $entitlement->getProductId()
                        ));
                    }
                }
            }

            if ($hardDelete) {
                // Remoção definitiva
                $this->em->remove($entitlement);
                $this->logger->info(sprintf(
                    'Entitlement "%s" (ID %d) removido permanentemente.',
                    $entitlement->getCode(),
                    $entitlement->getId()
                ));
            } else {
                // Soft delete (mantém o registro, mas o desativa)
                $entitlement->setActive(false);
                $entitlement->setSynced(true); // Está sincronizado (inativo aqui, removido lá)
                $entitlement->setSyncedAt(new \DateTimeImmutable());
                
                $this->logger->info(sprintf(
                    'Entitlement "%s" marcado como inativo (soft delete).',
                    $entitlement->getCode()
                ));
            }

            $this->em->flush();
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao desativar/remover entitlement', [
                'entitlement_id' => $entitlement->getId(),
                'exception' => $e,
            ]);

            throw new UserFacingException('Não foi possível concluir a operação de remoção do entitlement.');
        }
    }

    /**
     * Restaura (reativa) um entitlement que foi desativado localmente.
     */
    public function restoreEntitlement(Entitlement $entitlement): void
    {
        try {
            $entitlement->setActive(true);
            $entitlement->setSynced(false); // Marcar como não sincronizado até ser enviado

            // Se o entitlement estiver vinculado a um produto Stripe,
            // adiciona novamente o código nos metadados do produto.
            if ($entitlement->getProductId()) {
                $product = $this->client->products->retrieve($entitlement->getProductId());
                $metadata = $product->metadata->toArray();

                $currentEntitlements = [];
                if (!empty($metadata['entitlements'])) {
                    $currentEntitlements = array_filter(array_map('trim', explode(',', $metadata['entitlements'])));
                }

                if (!in_array($entitlement->getCode(), $currentEntitlements, true)) {
                    $currentEntitlements[] = $entitlement->getCode();
                    $this->client->products->update($entitlement->getProductId(), [
                        'metadata' => ['entitlements' => implode(',', $currentEntitlements)],
                    ]);

                    $this->logger->info(sprintf(
                        'Entitlement "%s" reativado e adicionado novamente aos metadados do produto Stripe "%s".',
                        $entitlement->getCode(),
                        $entitlement->getProductId()
                    ));
                    
                    // Se foi atualizado no Stripe, marcar como sincronizado
                    $entitlement->setSynced(true);
                    $entitlement->setSyncedAt(new \DateTimeImmutable());
                }
            }
            
            $this->em->flush();

            $this->logger->info(sprintf(
                'Entitlement "%s" (ID %d) restaurado com sucesso.',
                $entitlement->getCode(),
                $entitlement->getId()
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao restaurar entitlement', [
                'entitlement_id' => $entitlement->getId(),
                'exception' => $e,
            ]);

            throw new UserFacingException('Não foi possível restaurar o entitlement.');
        }
    }

    /**
     * Busca um entitlement pelo código.
     */
    public function findByCode(string $code): ?Entitlement
    {
        return $this->em->getRepository(Entitlement::class)->findOneBy(['code' => $code]);
    }

    /**
     * Busca todos os entitlements de um produto específico (prod_xxx).
     *
     * @return Entitlement[]
     */
    public function findByProduct(string $productId): array
    {
        return $this->em->getRepository(Entitlement::class)->findBy(['productId' => $productId, 'active' => true]);
    }

    /**
     * Importa entitlements (apenas os que não existem localmente)
     * a partir dos metadados de um produto Stripe.
     *
     * @param string $productId
     * @return int Count de novos entitlements criados
     */
    public function importFromStripeProduct(string $productId): int
    {
        try {
            $product = $this->client->products->retrieve($productId);
            $metadata = $product->metadata ?? [];

            if (empty($metadata['entitlements'])) {
                return 0;
            }

            $codes = array_filter(array_map('trim', explode(',', $metadata['entitlements'])));
            $repo = $this->em->getRepository(Entitlement::class);
            $count = 0;

            foreach ($codes as $code) {
                if (!$repo->findOneBy(['code' => $code])) {
                    $entitlement = new Entitlement();
                    $entitlement->setCode($code);
                    $entitlement->setName(ucfirst(str_replace('_', ' ', $code)));
                    $entitlement->setType(EntitlementType::ACCESS);
                    $entitlement->setValue(['enabled' => true]);
                    $entitlement->setProductId($productId);
                    $entitlement->setSynced(true); // Nasceu da sync
                    $entitlement->setSyncedAt(new \DateTimeImmutable());
                    $entitlement->setActive(true);

                    $this->em->persist($entitlement);
                    $count++;
                }
            }

            if ($count > 0) {
                $this->em->flush();
            }

            return $count;
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao importar entitlements do Stripe', [
                'product_id' => $productId,
                'exception' => $e,
            ]);
            throw new UserFacingException('Falha ao importar entitlements do Stripe.');
        }
    }

    /**
     * Exporta (sobrescreve) os metadados do produto no Stripe
     * com base em TODOS os registros locais ativos para aquele produto.
     */
    public function exportToStripeProduct(string $productId): void
    {
        try {
            // Pega todos os entitlements ATIVOS para esse produto
            $entitlements = $this->findByProduct($productId);
            $codes = implode(',', array_map(fn($e) => $e->getCode(), $entitlements));

            $this->client->products->update($productId, [
                'metadata' => ['entitlements' => $codes],
            ]);

            // Modificado: Atualiza o status de todos os entitlements envolvidos
            $now = new \DateTimeImmutable();
            foreach ($entitlements as $entitlement) {
                $entitlement->setSynced(true);
                $entitlement->setSyncedAt($now);
            }
            $this->em->flush();

        } catch (\Throwable $e) {
            $this->logger->error('Erro ao exportar entitlements para o Stripe', [
                'product_id' => $productId,
                'exception' => $e,
            ]);
            throw new UserFacingException('Não foi possível sincronizar os entitlements no Stripe.');
        }
    }
}