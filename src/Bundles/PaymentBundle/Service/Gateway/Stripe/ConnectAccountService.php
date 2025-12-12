<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Account;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Throwable;

class ConnectAccountService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeConnectAccountRepository $repository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Gera o link de onboarding (KYC).
     *
     * @param WorkspaceProfile $profile Perfil de workspace do usuário
     * @param string $refreshUrl URL para onde o usuário volta se o link expirar
     * @param string $returnUrl URL para onde o usuário volta após concluir o onboarding
     */
    public function createOnboardingLink(WorkspaceProfile $profile, string $refreshUrl, string $returnUrl): ?string
    {
        $account = $this->getOrCreateAccount($profile);
        if (!$account) {
            return null;
        }

        try {

            // Verificar status da conta
            if (!$account->isDetailsSubmitted()) {
                $this->refreshAccount($account);
                if ($account->isDetailsSubmitted()) {
                    $this->logger->info('[PaymentBundle] Conta Stripe Connect já está com os detalhes submetidos.', [
                        'workspace_profile' => $profile->getId(),
                        'account_id' => $account->getAccountId(),
                    ]);
                    return $returnUrl;
                }
            }
            
            $link = $this->stripeClient->accountLinks->create([
                'account' => $account->getAccountId(),
                'refresh_url' => $refreshUrl,
                'return_url' => $returnUrl,
                'type' => 'account_onboarding',
            ]);

            $this->logger->info('[PaymentBundle] Link de onboarding criado com sucesso.', [
                'workspace_profile' => $profile->getId(),
                'account_id' => $account->getAccountId(),
            ]);

            return $link->url;
        } catch (ApiErrorException $e) {
            $this->logger->error('[PaymentBundle] Erro ao criar link de onboarding.', [
                'error' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            return null;
        }
    }

    /**
     * Gera o link de login para o Express Dashboard da conta conectada.
     *
     * @param WorkspaceProfile $profile Perfil de workspace do usuário
     */
    public function createLoginLink(WorkspaceProfile $profile): ?string
    {
        $account = $this->getAccount($profile);
        if (!$account) {
            throw new UserFacingException('Sua conta Stripe Connect não está conectada. Inicie o onboarding primeiro.');
        }

        try {
            $link = $this->stripeClient->accounts->createLoginLink(
                $account->getAccountId(),
                [] // Não requer parâmetros
            );

            $this->logger->info('[PaymentBundle] Link de login do Express Dashboard criado com sucesso.', [
                'workspace_profile' => $profile->getId(),
                'account_id' => $account->getAccountId(),
            ]);

            return $link->url;
        } catch (ApiErrorException $e) {
            $this->logger->error('[PaymentBundle] Erro ao criar link de login do Express Dashboard.', [
                'error' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            return null;
        }
    }
    
    public function deleteAccount(WorkspaceProfile $profile): void
    {
        $account = $this->repository->findOneByWorkspaceProfile($profile);
        if ($account === null) {
            return;
        }

        try {
            $this->stripeClient->accounts->delete($account->getAccountId());
            $this->em->remove($account);
            $this->em->flush();
        } catch (ApiErrorException $e) {
            $this->logger->error('[PaymentBundle] Erro ao deletar conta Stripe Connect', [
                'account_id' => $account->getAccountId(),
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function validateProfileForOnboarding(WorkspaceProfile $profile): void
    {
        if ($profile->getContact()?->getEmail() === null) {
            throw new UserFacingException(
                "Para configurar sua conta de pagamentos, precisamos do seu e-mail de contato para cobranças. Por favor, preencha-o nas configurações do seu perfil."
            );
        }
    }
    
    /**
     * Retorna uma conta local existente
     */
    public function getAccount(WorkspaceProfile $profile): ConnectedAccountDTO {
        
        $account = $this->repository->findOneByWorkspaceProfile($profile);
        if (!$account) {
            return new ConnectedAccountDTO(
                gateway: 'stripe', 
                status: ConnectedAccountStatus::NOT_CONNECTED,
                displayName: 'Stripe',
            );
        }

        return $account->toDTO();
    }

    /**
     * Cria ou retorna uma conta conectada existente
     */
    public function getOrCreateAccount(WorkspaceProfile $profile): StripeConnectAccount
    {
        $existing = $this->repository->findOneByWorkspaceProfile($profile);
        if ($existing) {
            return $existing;
        }

        try {
            $this->logger->info('[PaymentBundle] Criando conta Stripe Connect', ['workspace_profile' => $profile->getId()]);

            // Validar perfil antes de criar a conta
            $this->validateProfileForOnboarding($profile);

            $email = $profile->getContact()->getEmail();
            $account = $this->stripeClient->accounts->create([
                'country' => 'BR',
                'email' => $email,
                'controller' => [
                    'fees' => ['payer' => 'application'],
                    'losses' => ['payments' => 'application'], // Define explicitamente a responsabilidade por perdas (fixa o erro)
                    'stripe_dashboard' => ['type' => 'express'], // Habilita a funcionalidade de dashboard do Express (permite account_update)
                    'requirement_collection' => 'stripe'
                ],
                'capabilities' => [
                    'card_payments' => ['requested' => true],
                    'transfers' => ['requested' => true],
                ],
            ]);

            $entity = new StripeConnectAccount(
                profile: $profile,
                accountId: $account->id,
                email: $account->email,
                country: $account->country,
            );

            $entity->setChargesEnabled($account->charges_enabled);
            $entity->setPayoutsEnabled($account->payouts_enabled);
            $entity->setDetailsSubmitted($account->details_submitted);

            $this->em->persist($entity);
            $this->em->flush();

            return $entity;
        } catch (ApiErrorException $e) {
            $this->logger->error('[PaymentBundle] Erro ao criar conta Stripe Connect', [
                'error' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            throw $e;
        }
    }

    public function getRemoteStripeAccount(string $accountId): ?Account {

        try {

            return $this->stripeClient->accounts->retrieve($accountId);

        } catch (ApiErrorException $e){
            $this->logger->error('[PaymentBundle] Erro ao obter conta Stripe Connect', [
                'error' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            return null;
        }
        return null;
    }

    /**
     * Atualiza os dados da conta local a partir da Stripe
     */
/*     public function refreshAccount(WorkspaceProfile $profile): ?StripeConnectAccount
    {

        $account = $this->repository->findOneByWorkspaceProfile($profile);
        if ($account) {
            return $this->em->wrapInTransaction(function ($em) use ($account) {
                $remote = $this->getRemoteStripeAccount($account->getAccountId());

                $account->setChargesEnabled($remote->charges_enabled);
                $account->setPayoutsEnabled($remote->payouts_enabled);
                $account->setDetailsSubmitted($remote->details_submitted);
                $account->setStatus(
                    $remote->charges_enabled && $remote->payouts_enabled && $remote->details_submitted
                    ? ConnectedAccountStatus::ENABLED
                    : ConnectedAccountStatus::DISABLED
                );

                $em->persist($account);
                $em->flush();
                return $account;
            });
        }

        return null;
    } */

    /**
     * Atualiza os dados da conta local a partir da Stripe E retorna o objeto remoto.
     */
    public function refreshAccount(StripeConnectAccount $account): ?Account
    {
        $remote = $this->getRemoteStripeAccount($account->getAccountId());

        if (!$remote) {
            return null;
        }

        try {
            $this->em->wrapInTransaction(function ($em) use ($account, $remote) {
                
                // Atualiza os dados booleanos
                $account->setChargesEnabled($remote->charges_enabled);
                $account->setPayoutsEnabled($remote->payouts_enabled);
                $account->setDetailsSubmitted($remote->details_submitted);

                // 2. Atualiza o status (usa a lógica da Entidade)
                // O getStatus() na entidade já trata se está ENABLED/DISABLED/PENDING
                // baseando-se nos booleanos acima. Podemos deixar o setStatus simples
                // ou remover a chamada se a lógica de getStatus() for baseada nos bools.
                // Se a lógica do getStatus na Entity já for robusta, esta chamada pode ser opcional:
                /*
                $account->setStatus(
                    $account->isFullyEnabled() ? ConnectedAccountStatus::ENABLED : ConnectedAccountStatus::DISABLED
                ); 
                */
                
                // Persistir é tecnicamente desnecessário se a Entity já estava no EM, mas é seguro.
                $em->flush();
            });
            
            return $remote;
        } catch (Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro ao atualizar dados locais', ['error' => $e->getMessage(), 'account_id' => $account->getAccountId()]);
            return $remote; 
        }
    }

    /**
     * Sincroniza a conta local com o Stripe, compara os status críticos e retorna o resultado da atualização.
     *
     * @param StripeConnectAccount $localAccount A conta local existente.
     * @return array<string, bool|StripeConnectAccount|Account> Retorna ['updated' => bool, 'remote' => Account]
     * @throws ApiErrorException
     */
/*     public function syncAndCompareAccount(StripeConnectAccount $localAccount): array
    {
        // 1. Obter a conta remota e atualizar localmente em UMA ÚNICA chamada ao Stripe
        $remoteAccount = $this->refreshAccount($localAccount);

        if (!$remoteAccount) {
            // Se falhar ao obter remoto, lança uma exceção para o Controller tratar
            throw new UserFacingException('Falha ao comunicar com o Stripe. Tente novamente.');
        }

        // 2. Comparar os status críticos (APÓS a atualização local)
        // Se a atualização do refreshAccount não alterou nada, o status local é igual ao remoto.
        $isUpdated = $localAccount->isChargesEnabled() !== $remoteAccount->charges_enabled
                || $localAccount->isPayoutsEnabled() !== $remoteAccount->payouts_enabled
                || $localAccount->isDetailsSubmitted() !== $remoteAccount->details_submitted;

        return [
            'updated' => true, // Simplificando para a Controller: Assumimos que a chamada do refreshAccount é a "atualização"
            'remote' => $remoteAccount
        ];
    } */

    /**
     * Atualiza os dados da conta local a partir do Stripe e retorna TRUE se houve alteração crítica.
     */
    public function syncAccountStatus(StripeConnectAccount $account): bool
    {
        $remote = $this->getRemoteStripeAccount($account->getAccountId());
        if (!$remote) {
            throw new \RuntimeException("Falha ao recuperar conta Stripe para sincronização.");
        }
        
        // Salva os valores ANTES da atualização
        $chargesBefore = $account->isChargesEnabled();
        $payoutsBefore = $account->isPayoutsEnabled();
        $detailsBefore = $account->isDetailsSubmitted();
        
        // Atualiza os dados booleanos
        $account->setChargesEnabled($remote->charges_enabled);
        $account->setPayoutsEnabled($remote->payouts_enabled);
        $account->setDetailsSubmitted($remote->details_submitted);
        $account->setStatus(
            $remote->charges_enabled && $remote->payouts_enabled && $remote->details_submitted
            ? ConnectedAccountStatus::ENABLED
            : ConnectedAccountStatus::DISABLED
        );
        
        $this->em->flush();
        
        // Compara os valores
        $isUpdated = $chargesBefore !== $remote->charges_enabled
                || $payoutsBefore !== $remote->payouts_enabled
                || $detailsBefore !== $remote->details_submitted;
        
        return $isUpdated;
    }
}