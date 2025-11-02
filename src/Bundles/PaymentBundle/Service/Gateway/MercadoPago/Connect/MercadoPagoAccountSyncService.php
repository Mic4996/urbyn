<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect;

use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Repository\MercadoPagoConnectAccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MercadoPagoAccountSyncService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private EntityManagerInterface $em,
        private MercadoPagoConnectAccountRepository $repository,
        private LoggerInterface $logger
    ) {}

    /**
     * Sincroniza uma conta conectada específica usando o access_token.
     */
    public function syncAccount(MercadoPagoConnectAccount $account): bool
    {
        $accessToken = $account->getAccessToken();
        if (!$accessToken) {
            $this->logger->warning('[MP Sync] Conta sem access_token.', [
                'accountId' => $account->getAccountId(),
            ]);
            return false;
        }

        try {
            $response = $this->httpClient->request('GET', 'https://api.mercadopago.com/users/me', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
            ]);

            $data = $response->toArray();

            // Atualiza dados básicos
            $account->setEmail($data['email'] ?? $account->getEmail());
            $account->setCountry($data['site_id'] ?? 'BR');

            // Determina status geral
            $status = match ($data['status'] ?? null) {
                'active' => ConnectedAccountStatus::ENABLED,
                'pending' => ConnectedAccountStatus::PENDING,
                default => ConnectedAccountStatus::DISABLED,
            };
            $account->setStatus($status);

            $this->em->flush();

            $this->logger->info('[MP Sync] Conta sincronizada com sucesso.', [
                'accountId' => $account->getAccountId(),
                'status' => $status,
                'email' => $account->getEmail(),
            ]);

            return true;
        } catch (\Throwable $e) {
            $this->logger->error('[MP Sync] Falha ao sincronizar conta.', [
                'exception' => $e->getMessage(),
                'accountId' => $account->getAccountId(),
            ]);
            return false;
        }
    }

    /**
     * Sincroniza todas as contas conectadas (para uso em cronjobs ou comandos).
     */
    public function syncAll(): int
    {
        $count = 0;
        $accounts = $this->repository->findAll();

        foreach ($accounts as $account) {
            if ($this->syncAccount($account)) {
                $count++;
            }
        }

        return $count;
    }
}
