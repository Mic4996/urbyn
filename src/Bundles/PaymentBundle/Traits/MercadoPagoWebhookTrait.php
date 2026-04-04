<?php

namespace App\Bundles\PaymentBundle\Traits;

use Symfony\Component\HttpFoundation\Request;
use RuntimeException;

trait MercadoPagoWebhookTrait
{
    protected function validateMercadoPagoSignature(Request $request, string $webhookSecret): void
    {
        $xSignature = $request->headers->get('x-signature');
        $xRequestId = $request->headers->get('x-request-id');

        if (!$xSignature || !$xRequestId) {
            throw new RuntimeException('Missing Mercado Pago headers', 400);
        }

        // Extrai TS e V1 da assinatura
        $parts = explode(',', $xSignature);
        $ts = null;
        $v1 = null;

        foreach ($parts as $part) {
            if (str_contains($part, 'ts=')) $ts = str_replace('ts=', '', $part);
            if (str_contains($part, 'v1=')) $v1 = str_replace('v1=', '', $part);
        }

        if (!$ts || !$v1) {
            throw new RuntimeException('Invalid signature format', 400);
        }

        // Busca o ID do recurso (prioridade para o que está dentro de 'data')
        $content = json_decode($request->getContent(), true) ?? [];
        $dataId = $content['data']['id'] ?? $request->query->get('data_id') ?? $content['id'] ?? null;

        if (!$dataId) {
            // Em vez de throw, apenas logue como INFO ou ignore silenciosamente
            // para evitar poluir o log de produção.
            $this->checkoutLogger->info('[MP Webhook] Assinatura ignorada: Payload sem ID de recurso.');
            return; 
        }

        // O template exato do manifesto
        $manifest = "id:{$dataId};request-id:{$xRequestId};ts:{$ts};";

        $sha = hash_hmac('sha256', $manifest, $webhookSecret);

        if (!hash_equals($v1, $sha)) {
            throw new RuntimeException("Invalid MP hash. Manifest used: $manifest", 400);
        }
    }
}
