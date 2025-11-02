<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Exception\UserFacingException;
use App\Provider\UserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class ConnectAccountService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly UserProvider $userProvider,
        //private readonly UrlGeneratorInterface $router,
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
        if ($profile->getBillingContactEmail() === null) {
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

            $email = $profile->getBillingContactEmail();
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

    /**
     * Atualiza os dados da conta local a partir da Stripe
     */
    public function refreshAccount(StripeConnectAccount $account): StripeConnectAccount
    {
        $this->em->wrapInTransaction(function ($em) use ($account) {
            $remote = $this->stripeClient->accounts->retrieve($account->getAccountId());

            $account->setChargesEnabled($remote->charges_enabled);
            $account->setPayoutsEnabled($remote->payouts_enabled);
            $account->setDetailsSubmitted($remote->details_submitted);

            $em->persist($account);
        });

        return $account;
    }


}