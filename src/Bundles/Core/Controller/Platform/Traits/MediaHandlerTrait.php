<?php

namespace App\Bundles\Core\Controller\Platform\Traits;

use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auxilia o processamento de mídias com crop.
 */
trait MediaHandlerTrait
{
    /**
     * Extrai os dados de crop enviados
     */
    protected function extractCropData(Request $request): array
    {
        $fields = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom', 'width', 'height'];
        $cropData = [];

        foreach ($fields as $field) {
            $value = $request->request->get($field);
            if ($value === null) {
                throw new \InvalidArgumentException(sprintf('Campo de recorte ausente: %s', $field));
            }
            $cropData[$field] = $value;
        }

        return $cropData;
    }

    /**
     * Notifica erros de formulário via Toast.
     */
    protected function flashFormErrors(FormInterface $form, LoggerInterface $logger): void
    {
        foreach ($form->getErrors(true) as $error) {
            $this->addFlash(Toast::ERROR, $error->getMessage());
        }
    }
}