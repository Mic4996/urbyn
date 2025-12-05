<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\Provider\UserProvider;
use App\Service\Subscription\StatusBehaviorRegistry;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class UserSubscriptionPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private StatusBehaviorRegistry $statusBehaviorRegistry,
        private UrlGeneratorInterface $urlGenerator,
        private UserProvider $userProvider,
        private Environment $twig
    ) {}

    // Builder
    public function build(Request $request, array $options = []): Response
    {
        $current = $this->statusBehaviorRegistry->getStatusBehavior();
        if ($current === null || $current && !$current?->isSubscriber()) {
            return new RedirectResponse(
                $this->urlGenerator->generate('pricing_table')
            );
        }

        return new Response($this->twig->render("user/subscription.html.twig", [
            "currentStatus" => $current,
            "subscription" => $this->userProvider->getSubscription()
        ]));
    }

}