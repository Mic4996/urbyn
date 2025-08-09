<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\ProfileUpdaterService;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use App\Exception\UserFacingException;

class ProfileUpdaterPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly ProfileUpdaterService $profileUpdaterService,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly FormFactoryInterface $formFactory,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();

        if ($commercialAccount === null) {
            $this->flashBag->add(Toast::ERROR, "Perfil comercial não encontrado.");
            return new RedirectResponse($this->urlGenerator->generate('app_business.workspace'));
        }

        $form = $this->formFactory->create(BusinessProfileFormType::class, $commercialAccount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->profileUpdaterService->update($form, $commercialAccount);
                $this->flashBag->add(Toast::SUCCESS, "Perfil atualizado com sucesso!");
                return new RedirectResponse($this->urlGenerator->generate('app_business.profile_edit'));
            } catch (UserFacingException $e) {
                $this->flashBag->add(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                $this->flashBag->add(Toast::ERROR, "Erro inesperado ao atualizar o perfil.");
            }
        }

        return new Response(
            $this->twig->render('@AppBusiness/business_profile/edit.html.twig', [
                'form' => $form->createView(),
                'commercial_account' => $commercialAccount,
            ])
        );
    }
}
