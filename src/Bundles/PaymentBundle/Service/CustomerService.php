<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Entity\ExternalId;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Provider\UserProvider;
use App\Repository\ExternalIdRepository;
use App\Security\Exception\CustomerAlreadyAssociatedException;
use App\Security\Exception\CustomerIdAlreadyInUseException;
use App\Security\Exception\UserNotFoundException;
use Stripe\Customer as StripeCustomer;
use Psr\Log\LoggerInterface;

class CustomerService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
        private readonly UserProvider $userProvider,
        private readonly ExternalIdRepository $externalIdRepository,
        private readonly StripeClientFactory $stripeClientFactory,
    ) {}

    public function findCustomerByEmail(string $email): ?\Stripe\Customer
    {
        $stripe = $this->stripeClientFactory->create();
        // Utilizamos a Query de busca refinada
        $search = $stripe->customers->search([
            'query' => sprintf('email:"%s"', $email),
            'limit' => 1,
        ]);

        if ($search->count() > 0) {
            return $search->data[0];
        }

        return null;
    }

    /**
     * Remove os dados do cliente Stripe associados a um usuário local.
     * Ideal para ser chamado pelo webhook 'customer.deleted'.
     *
     * @param StripeCustomer $customer O objeto StripeCustomer recebido do webhook.
     * @throws UserNotFoundException Se o usuário correspondente não for encontrado.
     * @throws \Exception Se ocorrer um erro durante a persistência dos dados.
     */
    public function deleteLocal(StripeCustomer $customer): void
    {
        $customerId = $customer->id;
        $email = $customer->email;
        $userId = $customer->metadata['user_id'] ?? null;

        try {
            // Encontrar o usuário. resolve lançará UserNotFoundException se não encontrar.
            $user = $this->userProvider->resolve($userId, $email, $customerId);
            $this->removeExternalId($user);

            $this->logger->info('Dados do usuário Stripe removidos com sucesso!', [
                'user_id' => $user->getId(),
                'customer_id' => $customerId,
            ]);

        } catch (UserNotFoundException $e) {
            $this->logger->warning('Tentativa de remover dados Stripe para usuário inexistente.', [
                'customer_id' => $customerId,
                'email' => $email,
                'metadata_user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e; // Re-lança para o handler/controller saber
        } catch (\Exception $e) {
            $this->logger->error('Falha ao remover dados do usuário Stripe.', [
                'user_id' => isset($user) ? $user->getId() : 'N/A', 
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Desassocia (remove) o Customer ID da Stripe de um usuário.
     */
    private function removeExternalId(User $user): void
    {
        /** @var ExternalId|null $externalId */
        $externalId = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => ExternalId::PROVIDER_STRIPE_CUSTOMER_ID
        ]);

        if ($externalId) {
            $this->em->remove($externalId);
            $this->em->flush();
        }
    }

    /**
     * Associa um ID de cliente Stripe a um usuário do sistema.
     * Ideal para ser chamado pelo webhook 'customer.created'.
     *
     * @throws UserNotFoundException se o usuário não for encontrado.
     * @throws CustomerAlreadyAssociatedException se o usuário já tiver um ID de cliente.
     * @throws CustomerIdAlreadyInUseException se o ID de cliente já estiver em uso por outro usuário.
     * @throws \Exception Se ocorrer um erro durante a persistência dos dados.
     */
    public function attachCustomerId(StripeCustomer $customer): void
    {
        $customerId = $customer->id;
        $email = $customer->email;
        $userId = $customer->metadata['user_id'] ?? null;

        try {
            // Encontrar o usuário
            $user = $this->userProvider->resolve($userId, $email, $customerId);

            // Validar o estado antes de fazer alterações
            $this->validatePreconditions($user, $customerId, $email !== null && $email === $user->getEmail());

            // Persistir a alteração
            $this->setStripeCustomerId($user, $customerId);

            $this->logger->info('ID de cliente Stripe associado com sucesso ao usuário.', [
                'user_id' => $user->getId(),
                'customer_id' => $customerId,
            ]);

        } catch (UserNotFoundException $e) {
            $this->logger->warning('Tentativa de associar Stripe Customer ID a usuário inexistente.', [
                'customer_id' => $customerId,
                'email' => $email,
                'metadata_user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } catch (CustomerAlreadyAssociatedException | CustomerIdAlreadyInUseException $e) {
            $this->logger->error('Falha na pré-condição para associar customer ID.', [
                // $user pode não estar definido se o erro ocorrer antes de findUserForStripeCustomer retornar
                'user_id' => isset($user) ? $user->getId() : 'N/A', 
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Falha ao persistir a associação do customer ID.', [
                // $user pode não estar definido se o erro ocorrer antes de findUserForStripeCustomer retornar
                'user_id' => isset($user) ? $user->getId() : 'N/A', 
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Associa um Customer ID da Stripe a um usuário.
     * Cria ou atualiza o ExternalId existente.
     */
    private function setStripeCustomerId(User $user, string $stripeCustomerId): ExternalId
    {
        // Tenta encontrar um ExternalId existente para este usuário e provedor
        $externalId = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => ExternalId::PROVIDER_STRIPE_CUSTOMER_ID
        ]);

        if (!$externalId) {
            // Se não existir, cria um novo
            $externalId = new ExternalId(ExternalId::PROVIDER_STRIPE_CUSTOMER_ID, $stripeCustomerId);
            $externalId->setUser($user); // Associa ao usuário
            $this->em->persist($externalId);
        } else {
            // Se existir, atualiza o identificador e a data de sincronização
            $externalId->setIdentifier($stripeCustomerId);
            $externalId->updateSyncDate(); // Método que você já tem na sua entidade ExternalId
        }

        $this->em->flush(); // Persiste as mudanças
        return $externalId;
    }

    /**
     * Garante que a operação de associação do customer ID pode ser executada com segurança.
     *
     * @throws CustomerAlreadyAssociatedException Se o usuário já possui um customer ID para Stripe.
     * @throws CustomerIdAlreadyInUseException Se o novo customer ID já estiver em uso por outro usuário.
     */
    private function validatePreconditions(User $user, string $newCustomerId, bool $forceUpdate = false): void
    {
        if (!$forceUpdate) {
            // Impede a sobrescrita de um customer ID existente no *mesmo* usuário
            // Busca um ExternalId para este usuário e provedor Stripe Customer ID
            $existingExternalIdForUser = $this->externalIdRepository->findOneBy([
                'user' => $user,
                'provider' => ExternalId::PROVIDER_STRIPE_CUSTOMER_ID
            ]);

            // Se já existe um ExternalId para este usuário e provedor, e o identificador é diferente do novo
            if ($existingExternalIdForUser && $existingExternalIdForUser->getIdentifier() !== $newCustomerId) {
                throw new CustomerAlreadyAssociatedException(sprintf(
                    'O usuário %d já possui um customer ID Stripe associado (%s).',
                    $user->getId(),
                    $existingExternalIdForUser->getIdentifier()
                ));
            }
        }

        // Garante que o customer ID não está duplicado em *outro* usuário
        // Busca um ExternalId com o novo customer ID para o provedor Stripe Customer
        $existingExternalIdWithNewCustomerId = $this->externalIdRepository->findOneBy([
            'identifier' => $newCustomerId,
            'provider' => ExternalId::PROVIDER_STRIPE_CUSTOMER_ID
        ]);

        // Se encontrou um ExternalId com o novo customer ID,
        // e este ExternalId pertence a um usuário diferente do atual ($user)
        if ($existingExternalIdWithNewCustomerId && $existingExternalIdWithNewCustomerId->getUser()->getId() !== $user->getId()) {
            throw new CustomerIdAlreadyInUseException(sprintf(
                'O customer ID Stripe %s já está em uso pelo usuário %d.',
                $newCustomerId,
                $existingExternalIdWithNewCustomerId->getUser()->getId()
            ));
        }
    }
}