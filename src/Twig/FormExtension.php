<?php
// src/Twig/FormExtension.php

namespace App\Twig;

use App\Helper\FormIdHelper;
use Symfony\Component\Form\FormView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class FormExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('field_id', [$this, 'fieldId']),
            new TwigFunction('feedback_id', [$this, 'feedbackId']),
        ];
    }

    public function fieldId(FormView $view): string
    {
        return $view->vars['id'];
    }

    public function feedbackId(FormView $view): string
    {
        return FormIdHelper::feedbackId($view->vars['id']);
    }
}
