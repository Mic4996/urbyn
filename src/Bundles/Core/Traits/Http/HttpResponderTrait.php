<?php

namespace App\Bundles\Core\Traits\Http;

use Symfony\Component\Form\FormInterface;
//use Symfony\Component\HttpFoundation\JsonResponse;
//use Symfony\Component\HttpFoundation\Response;

/**
 * Trait para padronizar respostas e tratamento de erros em controllers.
 */
trait HttpResponderTrait
{
    /**
     * Extrai a primeira mensagem de erro de um formulário.
     */
    protected function getFirstFormError(FormInterface $form): ?string
    {
        foreach ($form->getErrors(true) as $error) {
            return $error->getMessage();
        }

        return null;
    }

    /**
     * Resposta JSON de sucesso padronizada.
     */
/*     protected function success(mixed $data = null, string $message = 'Success', int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $status);
    } */

    /**
     * Resposta JSON de erro padronizada, ideal para AJAX/Cards.
     */
   /*  protected function error(string $message, int $status = Response::HTTP_BAD_REQUEST, mixed $errors = null): JsonResponse
    {
        return new JsonResponse([
            'status' => 'error',
            'message' => $message,
            'errors' => $errors,
        ], $status);
    } */
}