<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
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

            // Obter o pagamento do Mercado Pago
            $mpPayment = $this->getRemotePayment($payment->getGatewayTransactionId() ?? $gatewayId, $accessToken);

            if (!$mpPayment || $mpPayment->status !== 'approved') {
                throw new \RuntimeException("O pagamento ainda não consta como aprovado no Mercado Pago. Status: " . ($mpPayment->status ?? 'n/a'));
            }

            // Atualização dos dados do pagamento local
            $methodType = $this->mapPaymentMethod($mpPayment->payment_type_id);
            
            $payment->setMethodType($methodType)
                    ->setPaidAt(new \DateTimeImmutable($mpPayment->date_approved));

            // Se o ID que veio agora gravamos o ID de transação real
            if ($mpPayment->id) {
                $payment->setGatewayTransactionId((string)$mpPayment->id);
            }

            return $payment;

        } catch (\Throwable $e) {
            $this->logger->error('[MercadoPagoPaymentService] Erro ao validar com a API do Mercado Pago.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Busca um pagamento direto pelo ID do Mercado Pago (gateway_transaction_id).
     * Ideal para quando já temos o ID gravado.
     */
    public function getRemotePayment(string $mpPaymentId, string $accessToken): ?MPPayment
    {
        try {
            $client = new PaymentClient();
            return $client->get((int)$mpPaymentId, new RequestOptions(
                access_token: $accessToken
            ));
        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Erro ao obter pagamento por ID', [
                'mp_id' => $mpPaymentId,
                'error' => $e->getApiResponse()?->getContent(),
            ]);
            return null;
        }
    }

    /**
     * Busca o pagamento usando o external_reference (ID do nosso Payment local).
     */
    public function findRemotePaymentByReference(string $reference, string $accessToken): ?MPPayment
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

            $response = $client->search($searchRequest, new RequestOptions(
                access_token: $accessToken
            ));

            if (!empty($response->results) && isset($response->results[0])) {
                // O search retorna um array de objetos genéricos, 
                // mas que representam os dados do pagamento.
                return $response->results[0];
            }
            
            return null; 

        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Erro ao buscar pagamento por referência', [
                'reference' => $reference,
                'mp_error' => $e->getApiResponse()?->getContent(),
            ]);
            return null;
        }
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