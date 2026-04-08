<?php

namespace App\Bundles\Core\Service\Platform\Messaging;

use App\Bundles\Core\Config\WhatsAppConfig;
use App\Entity\Abstracts\AbstractOrder;
use App\Helper\NumberHelper;
use App\Service\ShortUrlService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WhatsAppService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly WhatsAppConfig $config,
        private readonly ShortUrlService $shortUrlService,
        private readonly LoggerInterface $whatsappLogger
    ) {}

    /**
     * Template: order_confirmation_with_payment_request_v2
     * Header: {{1}} Valor formatado (ex: R$5,05 via Pix)
     * Body: {{1}} Nome, {{2}} Pedido ID, {{3}} Loja, {{4}} Itens, {{5}} Taxas, {{6}} Descontos, {{7}} Total
     */
    public function sendOrderConfirmationWithPaymentRequest(AbstractOrder $order, string $checkoutUrl, string $viaMethod): array
    {
        if (!$order->getPaymentMethod()->isOnline()) {
            $this->whatsappLogger->error("[WhatsApp] Tentativa de enviar cobrança via template de pagamento para um pedido com método offline. Pedido #{$order->getId()}");
            return [];
        }

        $user = $order->getUser();
        
        $financials = $this->prepareOrderFinancials($order);
        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => sprintf("R$%s %s", $financials['total'], $viaMethod)],
            ],
            'body' => [
                ['type' => 'text', 'text' => $user->getFirstName()],                          // {{1}}
                ['type' => 'text', 'text' => (string) $order->getId()],                      // {{2}}
                ['type' => 'text', 'text' => $order->getSellerName()],                       // {{3}}
                ['type' => 'text', 'text' => $order->getItemsCount()],                         // {{4}}
                ['type' => 'text', 'text' => $financials['taxas']],    // {{5}}
                ['type' => 'text', 'text' => $financials['descontos']], // {{6}}
                ['type' => 'text', 'text' => $financials['total']],                         // {{7}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => $this->shortUrlService->create($checkoutUrl)],
                ['index' => 1, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate(
            $user->getPhone(),
            'order_confirmation_with_payment_request_v3',
            $parameters
        );
    }

    /**
     * Template: order_confirmed_with_summary_v2
     */
    public function sendStandardConfirmation(AbstractOrder $order): array
    {
        if (!$order->getPaymentMethod()->isPhysical()) {
            $this->whatsappLogger->error("[WhatsApp] Tentativa de enviar confirmação padrão para um pedido com pagamento online pendente. Pedido #{$order->getId()}");
            return [];
        }

        $user = $order->getUser();
        $financials = $this->prepareOrderFinancials($order);

        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => (string) $order->getId()],
            ],
            'body' => [
                ['type' => 'text', 'text' => $user->getFirstName()],                    // {{1}}
                ['type' => 'text', 'text' => (string) $order->getId()],                // {{2}}
                ['type' => 'text', 'text' => $order->getDeliveryType()->isDelivery() ? 'Entrega' : 'Retirada'],         // {{3}}
                ['type' => 'text', 'text' => $order->getSellerName()],                 // {{4}}
                ['type' => 'text', 'text' => (string) $order->getItemsCount()],        // {{5}}
                ['type' => 'text', 'text' => $financials['taxas']],                          // {{6}}
                ['type' => 'text', 'text' => $financials['descontos']],                      // {{7}}
                ['type' => 'text', 'text' => $financials['total']],                         // {{8}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate(
            $user->getPhone(), 
            'order_confirmed_with_summary_v2', 
            $parameters
        );
    }

    /**
     * Template: order_payment_confirmed_v2
     * Body: {{1}} Pedido ID, {{2}} Loja, {{3}} Status Texto (ex: Em Preparo)
     */
    public function sendPaymentConfirmed(AbstractOrder $order): array
    {
        $user = $order->getUser();
        $status = $order->getStatus()->label();

        $parameters = [
            'body' => [
                ['type' => 'text', 'text' => (string) $order->getId()],       // {{1}}
                ['type' => 'text', 'text' => $order->getSellerName()],        // {{2}}
                ['type' => 'text', 'text' => $status],                   // {{3}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate($user->getPhone(), 'order_payment_confirmed_v2', $parameters);
    }

    /**
     * Template: order_cancelled
     * Body: {{1}} Nome, {{2}} Pedido ID, {{3}} Loja, {{4}} Motivo
     */
    public function sendOrderCanceled(AbstractOrder $order, string $reason): array
    {
        $user = $order->getUser();
        $parameters = [
            'body' => [
                ['type' => 'text', 'text' => $user->getFirstName()],    // {{1}}
                ['type' => 'text', 'text' => (string) $order->getId()], // {{2}}
                ['type' => 'text', 'text' => $order->getSellerName()],  // {{3}}
                ['type' => 'text', 'text' => $reason],           // {{4}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate($user->getPhone(), 'order_cancelled', $parameters);
    }

    /**
     * Template: order_ready_for_pickup
     * Header: Seu pedido está pronto!
     * Body: {{1}} Nome, {{2}} Pedido ID, {{3}} Loja, {{4}} Endereço da Loja
     */
    public function sendReadyForPickup(AbstractOrder $order): array
    {
        if (!$order->getDeliveryType()->isPickup()){
            $this->whatsappLogger->error("[WhatsApp] Tentativa de enviar pronto para retirada para um pedido que não é do tipo Retirada. Pedido #{$order->getId()}");
            return [];
        }

        $user = $order->getUser();
        $pickupAddressText = $order->getPickupAddressText();
        $phone = $user->getPhone();

        $parameters = [
            'body' => [
                ['type' => 'text', 'text' => $user->getFirstName()],                // {{1}}
                ['type' => 'text', 'text' => (string) $order->getId()],             // {{2}}
                ['type' => 'text', 'text' => $order->getSellerName()],              // {{3}}
                ['type' => 'text', 'text' => $pickupAddressText],                   // {{4}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate($phone, 'order_ready_for_pickup', $parameters);
    }

    /**
     * Template: order_out_for_delivery
     * Header: Seu pedido saiu para entrega!
     * Body: {{1}} Nome, {{2}} Pedido ID, {{3}} Loja
     */
    public function sendOutForDelivery(AbstractOrder $order): array
    {
        if (!$order->getDeliveryType()->isDelivery()) {
            $this->whatsappLogger->error("[WhatsApp] Tentativa de enviar saída para entrega para um pedido que não é do tipo Entrega. Pedido #{$order->getId()}");
            return [];
        }

        $user = $order->getUser();

        $parameters = [
            'body' => [
                ['type' => 'text', 'text' => $user->getFirstName()],    // {{1}}
                ['type' => 'text', 'text' => (string) $order->getId()], // {{2}}
                ['type' => 'text', 'text' => $order->getSellerName()],  // {{3}}
            ],
            'buttons' => [
                ['index' => 0, 'text' => (string) $order->getId()],
            ]
        ];

        return $this->sendTemplate($user->getPhone(), 'order_out_for_delivery', $parameters);
    }

    private function prepareOrderFinancials(AbstractOrder $order): array
    {
        $taxas = 0;
        $descontos = 0;

        foreach ($order->getAdjustments() as $adjustment) {
            $amount = $adjustment->getCalculatedAmount();
            if ($amount > 0) {
                $taxas += $amount;
            } else {
                $descontos += abs($amount);
            }
        }

        $taxas += $order->getShippingFeeCents();

        return [
            'taxas' => NumberHelper::formatToBRL($taxas / 100, false),
            'descontos' => NumberHelper::formatToBRL($descontos / 100, false),
            'total' => NumberHelper::formatToBRL($order->getTotalWithAdjustments() / 100, false),
        ];
    }
    
    /**
     * Envia o código de verificação de 6 dígitos usando o template
     */
    public function sendVerificationCode(string $to, string $code): array
    {
        // O template de autenticação com "Zero Toque" exige o parâmetro no body e no botão
        $parameters = [
            'body' => [
                ['type' => 'text', 'text' => $code],
            ],
            'buttons' => [
                ['index' => 0, 'text' => $code],
            ]
        ];

        return $this->sendTemplate(
            $to, 
            'whatsapp_verify_code', 
            $parameters,
        );
    }

    public function sendTemplate(string $to, string $templateName, array $parameters = [], string $language = 'pt_BR'): array
    {

        try {
            $this->validateParameters($parameters, $templateName);
        } catch (\InvalidArgumentException $e) {
            $this->whatsappLogger->error("[WhatsApp] erro de validação " . $e->getMessage(), [
                'template' => $templateName,
                'to' => $to
            ]);
            throw $e; // Relança para o Subscriber capturar
        }

        $to = $this->formatPhoneNumber($to);
        $url = sprintf('%s/%s/messages', $this->config->getApiUrl(), $this->config->getPhoneNumberId());

        $components = [];

        foreach ($parameters as $type => $params) {
            // --- BOTÕES ---
            if ($type === 'buttons') {
                foreach ($params as $btn) {
                    $components[] = [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => (string) ($btn['index'] ?? '0'),
                        'parameters' => [
                            // Sanitizamos o texto do botão também por segurança
                            ['type' => 'text', 'text' => $this->sanitizeText((string)$btn['text'])]
                        ]
                    ];
                }
                continue;
            }

            // --- HEADER E BODY ---
            if (in_array($type, ['header', 'body'])) {
                $components[] = [
                    'type' => $type,
                    'parameters' => array_map(function($p) {
                        // A MÁGICA ACONTECE AQUI: 
                        // Todo parâmetro de texto passa pelo sanitizeText antes do JSON ser montado
                        return [
                            'type' => 'text', 
                            'text' => $this->sanitizeText((string)($p['text'] ?? ''))
                        ];
                    }, $params)
                ];
            }
        }

        try {
            $response = $this->httpClient->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->config->getToken(),
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    "recipient_type" => "individual",
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $templateName,
                        'language' => ['code' => $language],
                        'components' => $components
                    ]
                ]
            ]);
            return $response->toArray();
        } catch (\Exception $e) {
            $this->whatsappLogger->error('[WhatsApp] API Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Valida se existe algum valor nulo ou vazio nos parâmetros
     */
    private function validateParameters(array $parameters, string $templateName): void
    {
        foreach ($parameters as $section => $fields) {
            foreach ($fields as $index => $data) {
                // Se o campo 'text' for nulo ou string vazia
                if (!isset($data['text']) || $data['text'] === '' || $data['text'] === null) {
                    // Montamos uma mensagem clara: "Campo vazio no body (índice 2) do template X"
                    $position = ($section === 'buttons') ? "Botão {$data['index']}" : "{$section} (variável " . ($index + 1) . ")";
                    throw new \InvalidArgumentException("O valor para {$position} no template '{$templateName}' não pode ser nulo.");
                }
            }
        }
    }

    /**
     * Remove quebras de linha e caracteres que podem quebrar o JSON da API do WhatsApp.
     */
    private function sanitizeText(?string $text): string
    {
        if (!$text) return '';

        // Remove quebras de linha reais e literais (\n)
        $search = ["\r\n", "\r", "\n", "\\n"];
        $text = str_replace($search, ' ', $text);

        // Remove múltiplos espaços gerados pela substituição acima
        $text = preg_replace('/\s+/', ' ', $text);

        // Limitar o tamanho (o WhatsApp tem limites por variável, geralmente 1024 caracteres)
        return trim(mb_substr($text, 0, 1024));
    }

    /**
     * Remove qualquer caractere não numérico e garante o prefixo do país
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove tudo que não for número
        $cleaned = preg_replace('/\D/', '', $phone);

        // Se o número começar com 0, removemos o zero à esquerda
        $cleaned = ltrim($cleaned, '0');

        // Se não tiver o 55, adicionamos
        if (strlen($cleaned) <= 11 && !str_starts_with($cleaned, '55')) {
            $cleaned = '55' . $cleaned;
        }

        return $cleaned;
    }
}