<?php

namespace App\Twig;

use App\Support\UI\TailwindForms;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class TailwindUiFunctions extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ui_input_classes', [$this, 'getInputClasses']),
            new TwigFunction('ui_mini_input_classes', [$this, 'getMiniInputClasses']),
            new TwigFunction('ui_mini_input_slot_classes', [$this, 'getMiniInputSlotClasses']),
            new TwigFunction('ui_textarea_classes', [$this, 'getTextareaClasses']),
            new TwigFunction('ui_select_classes', [$this, 'getSelectClasses']),
            new TwigFunction('ui_label_classes', [$this, 'getLabelClasses']),
            new TwigFunction('ui_help_text_classes', [$this, 'getHelpTextClasses']),
            new TwigFunction('ui_button_primary_classes', [$this, 'getButtonPrimaryClasses']),
            new TwigFunction('ui_button_secondary_classes', [$this, 'getButtonSecondaryClasses']),
            new TwigFunction('ui_button_danger_classes', [$this, 'getButtonDangerClasses']),
            new TwigFunction('ui_button_icon_classes', [$this, 'getButtonIconClasses']),
            new TwigFunction('ui_badge_classes', [$this, 'getBadgeClasses']),
            new TwigFunction('ui_alert_button_primary', [$this, 'getAlertButtonPrimary']),
            new TwigFunction('ui_alert_button_secondary', [$this, 'getAlertButtonSecondary']),
            new TwigFunction('ui_alert_button_danger', [$this, 'getAlertButtonDanger']),
        ];
    }

    public function getInputClasses(?string $additionalClasses = null, bool $isDisabled = false): string
    {
        $classes = TailwindForms::INPUT_BASE_CLASSES;
        /* if ($isDisabled) {
            $classes = TailwindForms::combineClasses($classes, TailwindForms::INPUT_DISABLED_CLASSES);
        } */
        return TailwindForms::combineClasses($classes, $additionalClasses);
    }

    public function getMiniInputClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::MINI_INPUT_BASE_CLASSES, $additionalClasses);
    }

    public function getMiniInputSlotClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::MINI_INPUT_SLOT_CLASSES, $additionalClasses);
    }

    public function getTextareaClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::TEXTAREA_BASE_CLASSES, $additionalClasses);
    }

    public function getSelectClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::SELECT_BASE_CLASSES, $additionalClasses);
    }

    public function getLabelClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::LABEL_BASE_CLASSES, $additionalClasses);
    }

    public function getHelpTextClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::HELP_TEXT_BASE_CLASSES, $additionalClasses);
    }

    public function getButtonPrimaryClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::BUTTON_PRIMARY_BASE_CLASSES, $additionalClasses);
    }

    public function getButtonSecondaryClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::BUTTON_SECONDARY_BASE_CLASSES, $additionalClasses);
    }

    public function getButtonDangerClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::BUTTON_DANGER_BASE_CLASSES, $additionalClasses);
    }
    
    public function getButtonIconClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::BUTTON_ICON_BASE_CLASSES, $additionalClasses);
    }

    public function getBadgeClasses(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::BADGE_BASE_CLASSES, $additionalClasses);
    }

    public function getAlertButtonPrimary(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::ALERT_BUTTON_PRIMARY_CLASSES, $additionalClasses);
    }

    public function getAlertButtonSecondary(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::ALERT_BUTTON_SECONDARY_CLASSES, $additionalClasses);
    }

    public function getAlertButtonDanger(?string $additionalClasses = null): string
    {
        return TailwindForms::combineClasses(TailwindForms::ALERT_BUTTON_DANGER_CLASSES, $additionalClasses);
    }
}