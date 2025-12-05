<?php

namespace App\Service\Stripe;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Security\Exception\CustomerAlreadyAssociatedException;
use App\Security\Exception\CustomerIdAlreadyInUseException;
use App\Security\Exception\UserNotFoundException;
use Stripe\Customer as StripeCustomer;
use Psr\Log\LoggerInterface;

/**
 * @deprecated
 */
class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly StripeCustomerManager $stripeCustomerManager,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Remove os dados do cliente Stripe associados a um usuário local.
     * Ideal para ser chamado pelo webhook 'customer.deleted'.
     *
     * @param StripeCustomer $customer O objeto StripeCustomer recebido do webhook.
     * @throws UserNotFoundException Se o usuário correspondente não for encontrado.
     * @throws \Exception Se ocorrer um erro durante a persistência dos dados.
     */
    public function deleteStripeCustomerData(StripeCustomer $customer): void
    {
        $customerId = $customer->id;
        $email = $customer->email;
        $userId = $customer->metadata['user_id'] ?? null;

        try {
            // Encontrar o usuário. findUserForStripeCustomer lançará UserNotFoundException se não encontrar.
            $user = $this->findUserForStripeCustomer($userId, $email, $customerId);

            // Persistir a alteração de forma transacional
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($user) {
                // Desassocia o customer ID da Stripe
                $this->stripeCustomerManager->removeStripeCustomerId($user);
                $this->removeUserCards($user, $em);
            });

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
     * Associa um ID de cliente Stripe a um usuário do sistema.
     * Ideal para ser chamado pelo webhook 'customer.created'.
     *
     * @throws UserNotFoundException se o usuário não for encontrado.
     * @throws CustomerAlreadyAssociatedException se o usuário já tiver um ID de cliente.
     * @throws CustomerIdAlreadyInUseException se o ID de cliente já estiver em uso por outro usuário.
     * @throws \Exception Se ocorrer um erro durante a persistência dos dados.
     */
    public function attachStripeCustomerId(StripeCustomer $customer): void
    {
        $customerId = $customer->id;
        $email = $customer->email;
        $userId = $customer->metadata['user_id'] ?? null;

        try {
            // Encontrar o usuário
            $user = $this->findUserForStripeCustomer($userId, $email, $customerId);

            // Validar o estado antes de fazer alterações
            $this->stripeCustomerManager->validatePreconditions($user, $customerId);

            // Persistir a alteração de forma transacional
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($user, $customerId) {
                $this->stripeCustomerManager->setStripeCustomerId($user, $customerId);
            });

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
     * Lógica de busca de usuário centralizada e clara.
     * Tenta encontrar o usuário pelo ID do metadata, pelo e-mail ou pelo customerId existente.
     *
     * @param int|null $userId O ID do usuário nos metadados do Stripe.
     * @param string|null $email O e-mail do cliente Stripe.
     * @param string $stripeCustomerId O ID do cliente Stripe (para busca e logs).
     * @return User O objeto do usuário encontrado.
     * @throws UserNotFoundException Se o usuário não for encontrado por nenhum critério.
     */
    public function findUserForStripeCustomer(?int $userId, ?string $email, string $stripeCustomerId): User
    {
        // Buscar pelo ID de usuário nos metadados. É o mais confiável.
        if ($userId) {
            $user = $this->userRepository->find($userId);
            if ($user) {
                return $user;
            }
        }

        // Se não houver ID ou se o ID não for encontrado, tentar pelo e-mail.
        if ($email) {
            $user = $this->userRepository->findOneBy(['email' => $email]);
            if ($user) {
                return $user;
            }
        }
        
        // Se ainda não encontrou, tentar pelo customer ID existente no seu sistema.
        $user = $this->userRepository->findOneBy(['customerId' => $stripeCustomerId]);
        if ($user) {
            return $user;
        }
        
        // Se nenhuma estratégia funcionou, lançamos uma exceção específica.
        throw new UserNotFoundException(
            sprintf(
                'Nenhum usuário encontrado para o Stripe Customer ID "%s". Critérios de busca: (Metadata User ID: "%s", Email: "%s").',
                $stripeCustomerId,
                $userId ?? 'N/A',
                $email ?? 'N/A'
            )
        );
    }

    /**
     * Remove todos os cartões associados a um usuário.
     *
     * @param User $user O objeto do usuário.
     * @param EntityManagerInterface $em O EntityManager para persistir as mudanças.
     */
    private function removeUserCards(User $user, EntityManagerInterface $em): void
    {
        $cards = $user->getCards();

        if (!$cards->isEmpty()) { 
            $this->logger->info('Removendo cartões do usuário', [
                'userId' => $user->getId(),
                'Numero de cartões' => $cards->count(),
            ]);

            foreach ($cards as $card) {
                $em->remove($card);
            }

            $em->flush();
        }
    }
}