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
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Template: order_confirmation_with_payment_pix_request
     * Header: {{1}} Valor formatado + Loja (ex: R$ 5,05 para Yummy Porções)
     * Body: {{1}} Nome, {{2}} Pedido ID, {{3}} Loja, {{4}} Itens, {{5}} Taxas, {{6}} Descontos, {{7}} Total
     */
    public function sendDetailedPixRequest(AbstractOrder $order, string $checkoutUrl): array
    {
        $user = $order->getUser();
        $total = $order->getTotalWithAdjustments();
        
        $financials = $this->prepareOrderFinancials($order);
        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => sprintf("R$%s", $financials['total'])],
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
            'order_confirmation_with_payment_pix_request',
            $parameters
        );
    }

    /**
     * Template: order_confirmed_with_summary
     */
    public function sendStandardConfirmation(AbstractOrder $order): array
    {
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
            'order_confirmed_with_summary', 
            $parameters
        );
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
     * Template: request_payment_pix_v2 (Marketing Padrão)
     * Header: Pague R${{1}} no Pix
     * Corpo: {{1}} Nome, {{2}} Pedido, {{3}} Loja
     * Botão 1: Pagar agora (URL: .../pay/{{1}})
     * Botão 2: Ver detalhes (URL: .../me/purchases/{{1}})
     */
    public function sendPaymentPix(string $to, int $amount, string $customerName, string $orderId, string $sellerName, string $checkoutUrl, string $orderHash): array
    {
        // Encurtamos a URL de checkout (Stripe/MP) para o botão "Pagar agora"
        $shortCode = $this->shortUrlService->create($checkoutUrl);

        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => NumberHelper::formatToBRL($amount / 100)],
            ],
            'body' => [
                ['type' => 'text', 'text' => $customerName],
                ['type' => 'text', 'text' => $orderId],
                ['type' => 'text', 'text' => $sellerName],
            ],
            'buttons' => [
                ['index' => 0, 'text' => $shortCode], // Pagar agora
                ['index' => 1, 'text' => $orderHash], // Ver detalhes do pedido
            ]
        ];

        return $this->sendTemplate($to, 'request_payment_pix_v2', $parameters);
    }

    /**
     * Template: request_payment_boleto
     * Header: Pague R${{1}} no Boleto
     * Corpo: {{1}} Nome, {{2}} Pedido, {{3}} Loja
     * Botão 1: Pagar agora (URL: .../pay/{{1}})
     * Botão 2: Ver detalhes (URL: .../me/purchases/{{1}})
     */
    public function sendPaymentBoleto(string $to, int $amount, string $customerName, string $orderId, string $sellerName, string $checkoutUrl, string $orderHash): array
    {
        // Encurtamos a URL de checkout (Stripe/MP)
        $shortCode = $this->shortUrlService->create($checkoutUrl);

        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => NumberHelper::formatToBRL($amount / 100)],
            ],
            'body' => [
                ['type' => 'text', 'text' => $customerName],
                ['type' => 'text', 'text' => $orderId],
                ['type' => 'text', 'text' => $sellerName],
            ],
            'buttons' => [
                ['index' => 0, 'text' => $shortCode], // Pagar agora
                ['index' => 1, 'text' => $orderHash], // Ver detalhes do pedido
            ]
        ];

        return $this->sendTemplate($to, 'request_payment_boleto', $parameters);
    }

    /**
     * Template: request_payment_card
     * Header: {{1}} Valor (Ex: R$ 12,34)
     * Corpo: {{1}} Nome, {{2}} Pedido, {{3}} Loja
     * Botões: 0 (Ver detalhes) e 1 (Pagar agora)
     */
    public function sendPaymentCard(string $to, int $amount, string $customerName, string $orderId, string $sellerName, string $orderHash, string $checkoutUrl): array
    {
        // Encurtamos a URL de checkout (Stripe/MP)
        $shortCode = $this->shortUrlService->create($checkoutUrl);

        $parameters = [
            'header' => [
                ['type' => 'text', 'text' => NumberHelper::formatToBRL($amount / 100)],
            ],
            'body' => [
                ['type' => 'text', 'text' => $customerName],
                ['type' => 'text', 'text' => $orderId],
                ['type' => 'text', 'text' => $sellerName],
            ],
            'buttons' => [
                ['index' => 0, 'text' => $orderHash], // Botão: Ver detalhes
                ['index' => 1, 'text' => $shortCode], // Botão: Pagar agora
            ]
        ];

        return $this->sendTemplate($to, 'request_payment_card', $parameters);
    }

    /**
     * Envia o código de verificação de 6 dígitos usando o template
     */
    public function sendVerificationCode(string $to, string $code): array
    {
        // O template de autenticação com "Zero Toque" exige o parâmetro no body e no botão
        $parameters = [
            'body' => [
                [
                    'type' => 'text',
                    'text' => $code,
                ],
            ],
            'button' => [
                [
                    'type' => 'text',
                    'text' => $code,
                ],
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
        $to = $this->formatPhoneNumber($to);
        $url = sprintf('%s/%s/messages', $this->config->getApiUrl(), $this->config->getPhoneNumberId());

        $components = [];

        foreach ($parameters as $type => $params) {
            // Botões (Tratados individualmente por índice)
            if ($type === 'buttons') {
                foreach ($params as $btn) {
                    $components[] = [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => (string) ($btn['index'] ?? '0'),
                        'parameters' => [
                            ['type' => 'text', 'text' => (string) $btn['text']]
                        ]
                    ];
                }
                continue;
            }

            // Caso 2: Header e Body (Parâmetros agrupados)
            if (in_array($type, ['header', 'body'])) {
                $components[] = [
                    'type' => $type,
                    'parameters' => array_map(function($p) {
                        return ['type' => 'text', 'text' => (string) $p['text']];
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
            $this->logger->error('WhatsApp API Error: ' . $e->getMessage());
            throw $e;
        }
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