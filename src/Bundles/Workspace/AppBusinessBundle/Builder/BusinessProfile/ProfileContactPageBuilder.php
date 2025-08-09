<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileContactFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\ContactService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Twig\Environment;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

class ProfileContactPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly FormFactoryInterface $formFactory,
        private readonly ContactService $contactService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly FlashBagInterface $flashBag,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        /** @var CommercialAccount|null $profile */
        $profile = $this->businessContext->getCommercialAccount();

        if ($profile === null) {
            $this->flashBag->add(Toast::ERROR, "Perfil comercial não encontrado.");
            return new RedirectResponse($this->urlGenerator->generate('app_business.workspace'));
        }

        $form = $this->formFactory->create(ProfileContactFormType::class, $profile->getContact());
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->contactService->saveContact($form, $profile);
                $this->flashBag->add(Toast::SUCCESS, "Dados de contato salvos com sucesso.");
                return new RedirectResponse($this->urlGenerator->generate('app_business.contact'));
            } catch(UserFacingException $ufe) {
                $this->flashBag->add(Toast::ERROR, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->flashBag->add(Toast::ERROR, "Algo deu errado, não foi possivel atualizar os dados de contato.");
            }
            
            // Em caso de erro, renderiza a página novamente com os dados do formulário
            return new Response(
                $this->twig->render('@AppBusiness/business_profile/contact.html.twig', [
                    'profile' => $profile,
                    'form' => $form->createView()
                ])
            );
        }

        // Requisição GET inicial ou formulário com erros
        return new Response(
            $this->twig->render('@AppBusiness/business_profile/contact.html.twig', [
                'profile' => $profile,
                'form' => $form->createView()
            ])
        );
    }
}
