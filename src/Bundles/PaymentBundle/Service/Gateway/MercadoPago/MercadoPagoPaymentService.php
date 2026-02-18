<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\DTO\MercadoPagoRemoteResult;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Resources\Payment as MPPayment;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\Net\MPSearchRequest;
use Psr\Log\LoggerInterface;
use RuntimeException;

class MercadoPagoPaymentService
{
    public function __construct(
        private readonly MercadoPagoGatewayConfig $gatewayConfig,
        private readonly PaymentRepository $paymentRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function getSellerAccessToken(Payment $payment): string
    {
        try {
            // Tenta obter a conta conectada
            $sellerAccount = $payment->getConnectedAccount();

            // Se existe uma conta, mas não é do Mercado Pago, temos um erro de integridade
            if ($sellerAccount !== null && !($sellerAccount instanceof MercadoPagoConnectAccount)) {
                $this->logger->error('[MercadoPagoPaymentService] O pagamento possui uma conta de outro gateway associada.', [
                    'payment_id' => $payment->getId(),
                    'found_type' => get_class($sellerAccount)
                ]);
                throw new \LogicException("Conflito de gateways: Pagamento MP com conta de outro provedor.");
            }

            // Define o token: Prioridade para a conta do vendedor, fallback para a plataforma
            $accessToken = $sellerAccount?->getAccessToken() ?? $this->gatewayConfig->getAccessToken();

            // Validação final de segurança
            if (empty($accessToken)) {
                throw new \RuntimeException("Nenhum Access Token disponível para processar o pagamento MP.");
            }
            return $accessToken;
        } catch (\RuntimeException $e) {
            $this->logger->error('[MercadoPagoPaymentService] Erro ao obter o Access Token.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }  
    }

    /**
     * Sincroniza o pagamento local com o estado atual do Mercado Pago e valida se está aprovado.
     *
     * @throws \RuntimeException se o pagamento não estiver aprovado ou não for encontrado.
     */
    public function syncAndValidatePayment(string $gatewayId): Payment
    {
        $this->logger->debug('[MercadoPagoPaymentService] Iniciando sincronização via ID Local/Gateway.', ['id' => $gatewayId]);

        // Busca entidade local
         /** @var Payment|null $payment */
        $payment = $this->paymentRepository->findOneByGatewayId($gatewayId, Gateway::MERCADOPAGO);

        if (!$payment) {
            $this->logger->error('[MercadoPagoPaymentService] Pagamento local não encontrado para o ID fornecido.', ['id' => $gatewayId]);
            throw new \RuntimeException("Pagamento local não encontrado para o ID: $gatewayId");
        }

        try {
            // Obter token
            $accessToken = $this->getSellerAccessToken($payment);
            $remotePayment = $this->getRemotePayment($accessToken, (string)$payment->getId());

            if (!$remotePayment) {
                throw new \RuntimeException("Pagamento não encontrado no Mercado Pago.");
            }

            if (!$remotePayment->isApproved()) {
                throw new \RuntimeException("O pagamento ainda não consta como aprovado no Mercado Pago. Status: " . ($remotePayment->status ?? 'n/a'));
            }

            $payment->setStatus(PaymentStatus::PAID)
                    ->setPaidAt($remotePayment->dateApproved)
                    ->setGatewayTransactionId($remotePayment->mpId)
                    ->setMethodType($this->mapPaymentMethod($remotePayment->paymentTypeId));

            return $payment;

        } catch (\Throwable $e) {
            $this->logger->error('[MercadoPagoPaymentService] Erro ao validar com a API do Mercado Pago.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function getRemotePayment(string $accessToken, ?string $localPaymentId = null, ?int $resourceId = null): ?MercadoPagoRemoteResult
    {
        if ($resourceId) {
            $rawPayment = $this->fetchPaymentById($resourceId, $accessToken);
            return $rawPayment ? $this->mapToDTO($rawPayment) : null;
        }

        if ($localPaymentId) {
            return $this->findRemotePaymentByReference($localPaymentId, $accessToken);
        }

        return null;
    }

    /**
     * Busca o pagamento pelo ID numérico real.
     */
    public function fetchPaymentById(int $id, string $accessToken): ?MPPayment
    {
        try {
            $client = new PaymentClient();
            return $client->get($id, new RequestOptions(access_token: $accessToken));
        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Erro ao obter pagamento por ID', [
                'id' => $id,
                'error' => $e->getApiResponse()?->getContent()
            ]);
            return null;
        }
    }

    /**
     * Busca o pagamento usando o external_reference (ID do nosso Payment local).
     */
    public function findRemotePaymentByReference(string $reference, string $accessToken): ?MercadoPagoRemoteResult
    {
        try {
            $client = new PaymentClient();
            $searchRequest = new MPSearchRequest(1, 0, [
                "sort" => "date_created",
                "criteria" => "desc",
                "external_reference" => $reference,
                "range" => "date_created",
                "begin_date" => "NOW-30DAYS",
                "end_date" => "NOW"
            ]);

            $response = $client->search($searchRequest, new RequestOptions(access_token: $accessToken));

            if (!empty($response->results) && isset($response->results[0])) {
                return $this->mapToDTO($response->results[0]);
            }
            
            return null; 
        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Erro ao buscar pagamento por referência', [
                'reference' => $reference,
                'mp_error' => $e->getApiResponse()?->getContent(),
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('[MercadoPago] Erro na busca por referência', [
                'ref' => $reference,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function mapToDTO(mixed $data): MercadoPagoRemoteResult
    {
        // O MP retorna ora como array (no search), ora como objeto (no get)
        // Vamos tratar ambos para garantir a segurança
        $d = (object) $data;

        return new MercadoPagoRemoteResult(
            mpId: (string) $d->id,
            status: (string) $d->status,
            statusDetail: (string) ($d->status_detail ?? ''),
            dateApproved: isset($d->date_approved) ? new \DateTimeImmutable($d->date_approved) : null,
            paymentTypeId: (string) ($d->payment_type_id ?? ''),
            transactionAmount: (float) ($d->transaction_amount ?? 0),
            externalReference: (string) ($d->external_reference ?? '')
        );
    }

    private function mapPaymentMethod(?string $mpMethodId): PaymentMethodType
    {
        return match ($mpMethodId) {
            'credit_card', 'debit_card', 'prepaid_card' => PaymentMethodType::CARD,
            'bank_transfer' => PaymentMethodType::PIX,
            'ticket' => PaymentMethodType::BOLETO,
            default => PaymentMethodType::CARD
        };
    }
}