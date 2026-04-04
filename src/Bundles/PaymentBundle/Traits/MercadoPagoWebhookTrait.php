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

        // O Mercado Pago exige validar o ID do recurso que vem na Query
        $dataId = $request->query->get('data.id') ?? json_decode($request->getContent(), true)['data']['id'] ?? null;
        
        // Template de verificação conforme doc oficial do MP
        $manifest = "id:$dataId;request-id:$xRequestId;ts:$ts;";
        $sha = hash_hmac('sha256', $manifest, $webhookSecret);

        if (!hash_equals($hash, $sha)) {
// LOG DE DIAGNÓSTICO (Remover após validar)
            // IMPORTANTE: Nunca logue o $webhookSecret inteiro em produção!
            error_log(sprintf(
                "[MP DEBUG] Manifest: %s | Received Hash: %s | Calculated: %s | Secret Start: %s",
                $manifest,
                $hash,
                $sha,
                substr($webhookSecret, 0, 4) . '...'
            ));

            throw new RuntimeException('Invalid Mercado Pago signature hash', 400);
            //throw new RuntimeException('Invalid Mercado Pago signature hash', 400);
        }
    }
}