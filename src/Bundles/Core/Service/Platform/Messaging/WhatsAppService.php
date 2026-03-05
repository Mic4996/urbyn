<?php

namespace App\Bundles\Core\Service\Platform\Messaging;

use App\Bundles\Core\Config\WhatsAppConfig;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WhatsAppService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly WhatsAppConfig $config,
        private readonly LoggerInterface $logger
    ) {}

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

        // Montamos os componentes dinamicamente baseado no que foi passado
        $components = [];
        foreach ($parameters as $type => $params) {
            $components[] = [
                'type' => $type, // 'body' ou 'button'
                'sub_type' => ($type === 'button') ? 'url' : null,
                'index' => ($type === 'button') ? '0' : null,
                'parameters' => $params
            ];
        }

        // Limpa campos nulos do array de componentes
        $components = array_map(fn($item) => array_filter($item, fn($v) => !is_null($v)), $components);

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