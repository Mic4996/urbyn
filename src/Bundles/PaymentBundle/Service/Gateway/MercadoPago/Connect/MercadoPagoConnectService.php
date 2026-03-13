<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Repository\MercadoPagoConnectAccountRepository;
use App\Exception\UserFacingException;
use App\Helper\PkceHelperTrait;
use App\Helper\SessionKeyStore;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MercadoPagoConnectService
{
    use PkceHelperTrait;

    public function __construct(
        private readonly MercadoPagoGatewayConfig $config,
        private readonly MercadoPagoConnectAccountRepository $repository,
        private readonly HttpClientInterface $httpClient,
        private readonly SessionKeyStore $sessionStore,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Retorna uma conta local existente
     */
    public function getAccount(WorkspaceProfile $profile): ConnectedAccountDTO {

        $account = $this->repository->findOneByWorkspaceProfile($profile);
        if (!$account) {
            return new ConnectedAccountDTO(
                accountInterface: null,
                gateway: Gateway::MERCADOPAGO->value, 
                status: ConnectedAccountStatus::NOT_CONNECTED,
                displayName: Gateway::MERCADOPAGO->getLabel(),
            );
        }

        return $account->toDTO();
    }

    /**
     * Gera a URL de autorização do Mercado Pago (com suporte PKCE)
     */
    public function getAuthorizationUrl(WorkspaceProfile $profile): string
    {
        $clientId = $this->config->getClientId();
        $redirectUri = $this->config->getRedirectUri();
        // Inclui o ID do perfil como state (proteção CSRF + associação)
        $state = base64_encode((string) $profile->getId());
        // Gera par PKCE (challenge e verifier)
        $codeChallenge = $this->generatePkcePair($this->sessionStore, 'mp_pkce', 600);

        $authorizationUrl = $this->config->getAuthorizationUrl();
        if (!$authorizationUrl) {
            throw new UserFacingException('URL de autorização do Mercado Pago não configurada.');
        }

        $authUrl = sprintf(
            "$authorizationUrl?%s",
            http_build_query([
                'client_id' => $clientId,
                'response_type' => 'code',
                'platform_id' => 'mp',
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
                'redirect_uri' => $redirectUri,
                'state' => $state
            ])
        );

        $this->logger->info('[MercadoPagoConnectService] URL de autorização gerada', [
            'profile_id' => $profile->getId(),
            'url' => $authUrl,
        ]);

        return $authUrl;
    }

    /**
     * Troca o código de autorização pelo access_token e cria/atualiza a conta conectada.
     */
    public function handleAuthorizationCallback(Request $request): ?MercadoPagoConnectAccount
    {
        $code = $request->query->get('code');
        $state = $request->query->get('state');
        $profileId = $state ? (int) base64_decode($state) : null;

        if (!$code || !$profileId) {
            $this->logger->warning('[MercadoPagoConnect] Código ou estado inválido.');
            return null;
        }

        $clientId = $this->config->getClientId();
        $clientSecret = $this->config->getClientSecret();
        $redirectUri = $this->config->getRedirectUri();

        // Recuperar o code_verifier da sessão
        $codeVerifier = $this->consumePkceVerifier($this->sessionStore, 'mp_pkce');
        if (!$codeVerifier) {
            $this->logger->warning('[MercadoPagoConnect] code_verifier não encontrado na sessão.');
            return null;
        }

        try {
            $payload = [
                'grant_type' => 'authorization_code',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier,
            ];

            $this->logger->info('[MercadoPagoConnect] Enviando payload para OAuth', [
                'payload' => $payload,
            ]);

            $tokenUrl = $this->config->getTokenUrl();
            if (!$tokenUrl) {
                throw new UserFacingException('URL de token do Mercado Pago não configurada.');
            }

            $response = $this->httpClient->request('POST', $tokenUrl, [
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'body' => http_build_query($payload),
            ]);

            $data = $response->toArray();

            $accessToken = $data['access_token'] ?? null;
            $refreshToken = $data['refresh_token'] ?? null;
            $userId = (string) ($data['user_id'] ?? '');
            //$liveMode = $data['live_mode'] ?? null;
            $expiresIn = $data['expires_in'] ?? 0;

            if (!$accessToken || !$userId) {
                $this->logger->error('[MercadoPagoConnect] Falha ao obter tokens válidos.', ['response' => $data]);
                return null;
            }

            // Obter o perfil do vendedor
            $profile = $this->em->getRepository(WorkspaceProfile::class)->find($profileId);
            if (!$profile) {
                $this->logger->error('[MercadoPagoConnect] Perfil não encontrado.', ['id' => $profileId]);
                return null;
            }

            // Busca conta existente ou cria nova
            $account = $this->repository->findOneByWorkspaceProfile($profile);

            if (!$account) {
                $email = $this->fetchUserEmail($accessToken);
                $account = new MercadoPagoConnectAccount($profile, $userId, $email ?? 'unknown@mercadopago.com', $accessToken);
                $this->em->persist($account);
            } else {
                $account->setAccessToken($accessToken);
            }

            $account->setRefreshToken($refreshToken);
            $account->setExpiresAt(new \DateTimeImmutable('+' . $expiresIn . ' seconds'));
            $account->setCountry('BR');
            $account->setEmail($this->fetchUserEmail($accessToken) ?? $account->getEmail());
            $account->setStatus(ConnectedAccountStatus::ENABLED);

            $this->em->flush();

            $this->logger->info('[MercadoPagoConnect] Conta conectada com sucesso.', [
                'accountId' => $account->getAccountId(),
                'email' => $account->getEmail(),
            ]);

            return $account;
        } catch (\Throwable $e) {
            $this->logger->error('[MercadoPagoConnect] Erro ao concluir OAuth.', [
                'exception' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Recupera o e-mail do vendedor usando o access token.
     */
    private function fetchUserEmail(string $accessToken): ?string
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api.mercadopago.com/users/me', [
                'headers' => ['Authorization' => 'Bearer ' . $accessToken],
            ]);

            $data = $response->toArray();
            return $data['email'] ?? null;
        } catch (\Throwable $e) {
            $this->logger->warning('[MercadoPagoConnect] Falha ao obter e-mail do usuário.', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function disconnectAccount(MercadoPagoConnectAccount $localAccount): void
    {
        // Captura o ID antes para evitar erros de acesso após a remoção do objeto da memória
        $accountId = $localAccount->getAccountId();
        $profile = $localAccount->getProfile();

        try {
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($profile) {
                
                $gateway = Gateway::MERCADOPAGO;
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

            $this->logger->info('[PaymentBundle] Conta MercadoPago removida localmente com sucesso.', [
                'account_id' => $accountId,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('[PaymentBundle] Erro ao desconectar conta MercadoPago.', [
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);
            throw new UserFacingException('Não foi possível desconectar a conta MercadoPago. Tente novamente.');
        }
    }
}
