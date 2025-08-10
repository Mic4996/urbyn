<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\ProfileUpdateAction;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessLogoFormType;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Context\UserContext;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class CommercialAccountDashboardPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly UserContext $userContext,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly FormFactoryInterface $formFactory,
        private readonly ProfileUpdateAction $profileUpdateAction,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        $userSubscription = $this->userContext->getSubscription();

        if (!$userSubscription) {
            $this->flashBag->add(Toast::INFO, "Você não possui uma assinatura ativa. Por favor, contrate um plano para acessar a área de trabalho.");
            return new Response($this->urlGenerator->generate("user_subscription"));
        }

        $commercialAccount = $options['commercial_account'];
        $logoForm = $this->formFactory->create(BusinessLogoFormType::class, ['current_logo_proportion' => $commercialAccount->getLogoType()->value]);
        
        // Obter o formulário de perfil de negócio
        $formProfile = $this->profileUpdateAction->getForm($request, $commercialAccount);
        
        return new Response(
            $this->twig->render('@AppBusiness/business_profile/index.html.twig',[
                'logoForm' => $logoForm->createView(),
                'formProfile' => $formProfile->createView()
            ])
        );
    }
}