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

        // O MP separa as partes da assinatura por vírgulas (ts=...,v1=...)
        $parts = explode(',', $xSignature);
        $ts = null;
        $hash = null;

        foreach ($parts as $part) {
            if (str_contains($part, 'ts=')) $ts = explode('=', $part)[1];
            if (str_contains($part, 'v1=')) $hash = explode('=', $part)[1];
        }

        if (!$ts || !$hash) {
            throw new RuntimeException('Invalid Mercado Pago signature format', 400);
        }

// 1. Tenta pegar da Query String (comum em Webhooks do MP)
$dataId = $request->query->get('data_id') ?? $request->query->get('id');

// 2. Se não achou na Query, tenta no Body JSON
if (!$dataId) {
    $content = json_decode($request->getContent(), true);
    // Tenta no padrão 'data.id' ou no 'id' raiz
    $dataId = $content['data']['id'] ?? $content['id'] ?? null;
}

// 3. O MANIFEST PRECISA DO ID (Sem ele, o hash morre)
if (!$dataId) {
    throw new \RuntimeException('Mercado Pago resource ID not found for signature validation', 400);
}

//$manifest = "id:$dataId;request-id:$xRequestId;ts:$ts;";
$manifest = "id:$dataId;ts:$ts;";

        $sha = hash_hmac('sha256', $manifest, $webhookSecret);

        if (!hash_equals($hash, $sha)) {
// Injetamos o diagnóstico direto na mensagem da exceção
            // Isso aparecerá no checkout_prod.log como a causa do erro 400
            $debugData = sprintf(
                "M:[%s] | REC:[%s] | CALC:[%s] | S:[%s...]",
                $manifest,
                $hash,
                $sha,
                substr($webhookSecret, 0, 4)
            );

            throw new \RuntimeException("Invalid MP signature hash. Details: $debugData", 400);
        }
    }
}