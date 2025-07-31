<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Context\UserContext;
use App\Enum\FeatureLookupKey;
use App\Service\Subscription\SubscriptionFeatureChecker;
use App\Support\UI\Toast;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class CommercialAccountDashboardPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly UserContext $userContext,
        private readonly SubscriptionFeatureChecker $featureChecker,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        $userSubscription = $this->userContext->getSubscription();

        if (!$userSubscription) {
            $this->flashBag->add(Toast::INFO, "Você não possui uma assinatura ativa. Por favor, contrate um plano para acessar a área de trabalho.");
            return new Response($this->urlGenerator->generate("user_subscription"));
        }

        // Verificar recursos específicos da assinatura
        $hasPluginInstallation = $this->featureChecker->hasFeature($userSubscription, FeatureLookupKey::PLUGIN_STORE);
        $hasPremiumSupport = $this->featureChecker->hasFeature($userSubscription, FeatureLookupKey::PREMIUM_SUPPORT);

        // Preparar dados para o template
        $templateData = [
            'features_availability' => [
                'plugin_installation' => $hasPluginInstallation,
                'premium_support' => $hasPremiumSupport,
            ]
        ];

        return new Response(
            $this->twig->render('@AppBusiness/business_profile/dashboard.html.twig', $templateData)
        );
    }
}