<?php

namespace App\Twig;

use App\Context\UserContext;
use App\Helper\FormIdHelper;
use App\Bundles\PluginsBundle\Plugin\Runtime\BookingPluginRuntime;
use App\Twig\Runtime\AssetExtensionRuntime;
use App\Security\CSPNonceProvider;
use Symfony\Component\Form\FormView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Functions extends AbstractExtension
{
    public function __construct(
        private readonly UserContext $userContext,
        private readonly CSPNonceProvider $nonceProvider
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('field_id', [$this, 'fieldId']),
            new TwigFunction('feedback_id', [$this, 'feedbackId']),
            new TwigFunction('getUnreadNotificationCount', [$this, 'getUnreadNotificationCount']),
            new TwigFunction('_csp_nonce', [$this->nonceProvider, 'getNonce']),

            // Asset
            new TwigFunction('avatar_path', [AssetExtensionRuntime::class, 'getAvatarPath']),
            new TwigFunction('logo_business_path', [AssetExtensionRuntime::class, 'getLogoBusinessPath']),
            new TwigFunction('booking_item_image_path', [BookingPluginRuntime::class, 'getBookingItemImage']),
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

    public function getUnreadNotificationCount(): int
    {
        // Chama a lógica de contagem do UserContext
        return $this->userContext->getUnreadNotificationCount();
    }
}
