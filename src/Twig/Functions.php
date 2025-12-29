<?php

namespace App\Twig;

use App\Helper\FormIdHelper;
use App\Bundles\PluginsBundle\Plugin\Runtime\BookingPluginRuntime;
use App\Bundles\PluginsBundle\Twig\Runtime\PluginsRuntime;
use App\Provider\UserProvider;
use App\Twig\Runtime\AssetExtensionRuntime;
use App\Security\CSPNonceProvider;
use Symfony\Component\Form\FormView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Functions extends AbstractExtension
{
    public function __construct(
        private readonly UserProvider $userProvider,
        private readonly CSPNonceProvider $nonceProvider
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('field_id', [$this, 'fieldId']),
            new TwigFunction('feedback_id', [$this, 'feedbackId']),
            new TwigFunction('getUnreadNotificationCount', [$this, 'getUnreadNotificationCount']),
            new TwigFunction('getRecentNotifications', [$this, 'getRecentNotifications']),
            new TwigFunction('_csp_nonce', [$this->nonceProvider, 'getNonce']),
            new TwigFunction('url_encode', [$this, 'urlEncode']),

            // Asset
            new TwigFunction('avatar_path', [AssetExtensionRuntime::class, 'getAvatarPath']),
            new TwigFunction('logo_business_path', [AssetExtensionRuntime::class, 'getLogoBusinessPath']),
            new TwigFunction('booking_item_image_path', [BookingPluginRuntime::class, 'getBookingItemImage']),

            // Plugins
            new TwigFunction('plugin_notifications', [PluginsRuntime::class, 'getPluginNotificationCount']),
        ];
    }
    
    /**
     * Codifica uma string para uso em uma URL (URL-encoding)
     *
     * @param string $string A string a ser codificada.
     * @return string
     */
    public function urlEncode(string $string): string
    {
        // A função nativa urlencode do PHP faz exatamente o que precisamos
        return urlencode($string);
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
        return $this->userProvider->getUnreadNotificationCount();
    }

    public function getRecentNotifications(int $limit = 9): array
    {
        return $this->userProvider->getRecentNotifications($limit);
    }
}
