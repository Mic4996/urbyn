<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\PaymentBundle\Enum\Gateway;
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
        private readonly StripeGatewayConfig $gatewayConfig,
        private readonly WorkspaceUrlResolver $urlResolver,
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
        // Verifica se o contato e o e-mail de faturamento existem
        if ($profile->getContact()?->getBillingEmail() === null) {
            $link = $this->urlResolver->resolveRoute('contact.index');
            throw new UserFacingException(
                "Para conectar sua conta de pagamentos, precisamos de um e-mail de faturamento. " . 
                "<a href='{$link}' class='font-semibold underline text-blue-600'>Clique aqui para atualizar suas informações de contato.</a>"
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
                accountInterface: null,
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

            $email = $profile->getContact()->getBillingEmail();
            $account = $this->stripeClient->accounts->create([
                'country' => 'BR',
                'email' => $email,
                'controller' => [
                    'fees' => ['payer' => 'application'],
                    'losses' => ['payments' => 'application'],
                    'stripe_dashboard' => ['type' => 'express'],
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
            ]);
            return null;
        }
        return null;
    }

    /**
     * Atualiza os dados da conta local a partir da Stripe E retorna o objeto remoto.
     */
    public function refreshAccount(StripeConnectAccount $account): ?Account
    {
        $remote = $this->getRemoteStripeAccount($account->getAccountId());

        if (!$remote) {
            return null;
        }
        
        // Lógica de Determinação do NOVO Status (Idêntica ao syncAccountStatus)
        $newStatus = ConnectedAccountStatus::DISABLED; // Fallback
        
        if (!$remote->details_submitted) {
            $newStatus = ConnectedAccountStatus::PENDING;

        } elseif (!$remote->charges_enabled || !$remote->payouts_enabled) {
             $newStatus = ConnectedAccountStatus::DISABLED;
            
        } else {
            // Verifica se o PIN de segurança está definido
            $pinIsSet = isset($remote->metadata['urbyn_pin']) && !empty($remote->metadata['urbyn_pin']);

            if (!$pinIsSet) {
                $newStatus = ConnectedAccountStatus::REQUIRES_PIN;
            } else {
                $newStatus = ConnectedAccountStatus::ENABLED;
            }
        }

        try {
            $this->em->wrapInTransaction(function ($em) use ($account, $remote, $newStatus) {
                
                // Atualiza os dados booleanos
                $account->setChargesEnabled($remote->charges_enabled);
                $account->setPayoutsEnabled($remote->payouts_enabled);
                $account->setDetailsSubmitted($remote->details_submitted);
                $account->setStatus($newStatus); // Aplica o novo status
                $em->flush();
            });
            
            return $remote;
        } catch (Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro ao atualizar dados locais', ['error' => $e->getMessage(), 'account_id' => $account->getAccountId()]);
            return $remote; 
        }
    }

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
        $statusBefore = $account->getStatus();
        
        // Lógica de Determinação do NOVO Status
        $newStatus = ConnectedAccountStatus::DISABLED; // Fallback
        
        // Onboarding Incompleto (details_submitted = false)
        if (!$remote->details_submitted) {
            $newStatus = ConnectedAccountStatus::PENDING;

        // Conta Completa, mas Desativada/Requer Ação
        } elseif (!$remote->charges_enabled || !$remote->payouts_enabled) {
             $newStatus = ConnectedAccountStatus::DISABLED;
            
        // Conta Completa E Ativa (Verificar PIN)
        } else {
            // Verifica se o PIN de segurança (hasheado) está definido no metadata do Stripe
            $pinIsSet = isset($remote->metadata['urbyn_pin']) && !empty($remote->metadata['urbyn_pin']);

            if (!$pinIsSet) {
                $newStatus = ConnectedAccountStatus::REQUIRES_PIN;
            } else {
                // Conta Totalmente Ativa (Completa, Ativada e PIN Definido)
                $newStatus = ConnectedAccountStatus::ENABLED;
            }
        }
        
        // Atualiza os dados booleanos e o Status
        $account->setChargesEnabled($remote->charges_enabled);
        $account->setPayoutsEnabled($remote->payouts_enabled);
        $account->setDetailsSubmitted($remote->details_submitted);
        $account->setStatus($newStatus);

        $this->em->flush();
        
        // Verifica se houve alteração de status (critério principal para isUpdated)
        return $statusBefore !== $newStatus;
    }

    public function disconnectAccount(StripeConnectAccount $localAccount): void
    {
        // Captura o ID antes para o log/exceção
        $accountId = $localAccount->getAccountId();
        $profile = $localAccount->getProfile();

        try {
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($profile) {
                
                $gateway = Gateway::STRIPE;
                $settings = $profile->getPaymentMethods();

                // Se o gateway desconectado era o usado no PIX, resetamos
                if ($settings->getPixOnlineGateway() === $gateway) {
                    $settings->setPixOnlineGateway(null);
                    $settings->setPixOnlineEnabled(false);
                }

                // Se era o do Cartão, resetamos
                if ($settings->getCardOnlineGateway() === $gateway) {
                    $settings->setCardOnlineGateway(null);
                    $settings->setCardOnlineEnabled(false);
                }
                
                // se for para boletos
                if ($settings->getTicketOnlineGateway() === $gateway) {
                    $settings->setTicketOnlineGateway(null);
                    $settings->setTicketOnlineEnabled(false);
                }

                $profile->removeConnectedAccountByGateway($gateway);
                $em->persist($profile);

                // O flush dentro do wrapInTransaction garante a persistência de tudo
                $em->flush();
            });

            $this->logger->info('[PaymentBundle] Conta Stripe removida localmente com sucesso.', [
                'account_id' => $accountId,
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('[PaymentBundle] Erro ao desconectar conta Stripe.', [
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);
            throw new UserFacingException('Não foi possível desconectar a conta Stripe. Tente novamente.');
        }
    }

    /**
     * Remove a conta Stripe localmente. Esta operação deve ser usada apenas
     * quando o status da conta está 'Pendente' (isPending()), indicando
     * que o usuário não completou o Onboarding.
     * * @param StripeConnectAccount $localAccount A entidade local a ser removida.
     * @throws UserFacingException Se a remoção falhar.
     */
    public function cancelOnboarding(StripeConnectAccount $localAccount): void
    {
        $account = $this->refreshAccount($localAccount);
        if (!$account) {
            throw new UserFacingException('Falha ao comunicar com o Stripe. Tente novamente.');
        }

        // Verificação de Segurança (Redundante, mas útil)
        // Garante que a conta está em um estado que permite a exclusão simples.
        if ($account->details_submitted) {
            $this->logger->error('[StripeConnectService] Tentativa de cancelar Onboarding em conta não pendente.', [
                'account_id' => $account->id,
                'status_local' => $localAccount->getStatus(),
            ]);
            throw new UserFacingException('Não é possível cancelar. A conta não está no estado de Onboarding Pendente.');
        }

        try {
            // Remoção da Entidade Local
            // Não interagimos com o Stripe, pois a conta está incompleta/pendente
            $this->em->remove($localAccount);
            $this->em->flush();

            $this->logger->info('[PaymentBundle] Onboarding pendente cancelado e conta Stripe removida localmente.', [
                'account_id' => $account->id,
                'workspace_profile' => $localAccount->getProfile()->getId(),
            ]);

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao remover conta Stripe pendente.', [
                'account_id' => $account->id,
                'error' => $e->getMessage(),
            ]);
            // Lança uma exceção amigável para o usuário, que o Controller irá capturar.
            throw new UserFacingException('Não foi possível cancelar o processo de conexão. Tente novamente.');
        }
    }

    /**
     * Lida com a conexão/reconexão manual de uma conta Stripe usando o Account ID e o PIN.
     * * @param WorkspaceProfileInterface $profile O perfil do workspace.
     * @param string $accountId O ID da conta Stripe fornecido pelo usuário.
     * @param string $securityPin O PIN de 4 dígitos fornecido pelo usuário.
     * @throws UserFacingException Se a conexão falhar ou o PIN estiver incorreto.
     */
    public function handleManualConnect(
        WorkspaceProfileInterface $profile, 
        string $accountId, 
        string $securityPin
    ): void
    {
        $localAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);
        if ($localAccount) {
            $this->logger->info('[StripeConnectService] Conta local StripeConnectAccount encontrada para o perfil.', [
                'profile_id' => $profile->getId(),
                'account_id' => $localAccount->getAccountId()
            ]);
            throw new UserFacingException('Este perfil já possui uma conta Stripe conectada.');
        }

        // Verificar se a conta Stripe existe e se o PIN é válido
        try {
            /** @var Account $stripeAccount */
            $stripeAccount = $this->stripeClient->accounts->retrieve($accountId);

        } catch (\Throwable $e) {
            $this->logger->error('[StripeConnectService] Falha ao buscar Account ID.', [
                'account_id' => $accountId, 
                'error' => $e->getMessage()
            ]);
            throw new UserFacingException('O ID da conta Stripe fornecido é inválido ou não existe. Verifique o formato.');
        }

        // Validação do PIN: Compara o hash do PIN fornecido com o hash salvo no Stripe.
        $expectedHashedPin = $stripeAccount->metadata['urbyn_pin'] ?? null;
        $providedPinHash = $this->hashPin($securityPin);
        
        // Usamos hash_equals para comparação segura de strings (timing attack protection).
        if ($expectedHashedPin === null || !hash_equals($expectedHashedPin, $providedPinHash)) {
            throw new UserFacingException('PIN de segurança incorreto para esta conta.');
        }

        // Criar entidade local StripeConnectAccount
        $localAccount = $this->createLocalAccountFromStripeAccount($profile, $stripeAccount);
        // A conta Stripe pode já estar ativa, mas o status local é definido por syncAccountStatus().
        $this->syncAccountStatus($localAccount);
    }

    /**
     * Gera um hash seguro para o PIN, garantindo que o valor salvo não seja o PIN original.
     */
    private function hashPin(string $pin): string
    {
        return hash_hmac('sha256', $pin, $this->gatewayConfig->getConnectPinSecret());
    }

    private function createLocalAccountFromStripeAccount(
        WorkspaceProfileInterface $profile, 
        Account $stripeAccount
    ): StripeConnectAccount
    {
        $entity = new StripeConnectAccount(
            profile: $profile,
            accountId: $stripeAccount->id,
            email: $stripeAccount->email,
            country: $stripeAccount->country,
        );

        $entity->setChargesEnabled($stripeAccount->charges_enabled);
        $entity->setPayoutsEnabled($stripeAccount->payouts_enabled);
        $entity->setDetailsSubmitted($stripeAccount->details_submitted);
        $entity->setStatus(
            $stripeAccount->charges_enabled && $stripeAccount->payouts_enabled && $stripeAccount->details_submitted
            ? ConnectedAccountStatus::ENABLED
            : ConnectedAccountStatus::DISABLED
        );

        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    public function setSecurityPin(StripeConnectAccount $localAccount, string $securityPin): void
    {
        $hashedPin = $this->hashPin($securityPin);

        try {
            // Atualiza o metadata da conta Stripe com o PIN hasheado
            $this->stripeClient->accounts->update($localAccount->getAccountId(), [
                'metadata' => [
                    'urbyn_pin' => $hashedPin,
                ],
            ]);

            // Após definir o PIN, atualiza o status local
            $this->syncAccountStatus($localAccount);

            $this->logger->info('[StripeConnectService] PIN de segurança definido com sucesso.', [
                'account_id' => $localAccount->getAccountId(),
            ]);

        } catch (\Throwable $e) {
            $this->logger->error('[StripeConnectService] Falha ao definir PIN no metadata do Stripe.', [
                'account_id' => $localAccount->getAccountId(),
                'error' => $e->getMessage()
            ]);
            throw new UserFacingException('Não foi possível definir o PIN de segurança. Tente novamente.');
        }
    }

}