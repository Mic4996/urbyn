<?php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\Form\Security\RegisterFormType;
use App\Security\Resolver\EmailPasswordUserResolver;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class CreateUserAccountPageBuilder implements PageBuilderInterface
{
    private FlashBagInterface $flashBag;

    public function __construct(
        private EmailPasswordUserResolver $emailPasswordUserResolver,
        private RequestStack $requestStack,
        private FormFactoryInterface $formFactory,
        private UrlGeneratorInterface $urlGenerator,
        private Environment $twig
    ) {
        $this->flashBag = $requestStack->getSession()->getFlashBag();
    }

    public function build(Request $request, array $options = []): Response
    {
        $form = $this->formFactory->create(RegisterFormType::class);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid())
        {
            $redirect = $this->handleFormSubmission($form);
            if ($redirect instanceof RedirectResponse) {
                return $redirect;
            }
        }
        
        return new Response($this->twig->render('security/register.html.twig', [
            "form" => $form->createView()
        ]));
    }

    private function validatePassword(?string $password, ?string $confirmPassword): bool
    {
        if (empty($password) || empty($confirmPassword)) {
            $this->flashBag->add(Toast::ERROR, 'Os campos de senha não podem estar vazios.');
            return false;
        }

        if ($password !== $confirmPassword) {
            $this->flashBag->add(Toast::ERROR, 'As senhas não correspondem.');
            return false;
        }

        return true;
    }

    private function handleFormSubmission(FormInterface $form): ?RedirectResponse
    {
        $email = $form->get('email')->getData();
        $firstName = $form->get('firstName')->getData();
        $lastName = $form->get('lastName')->getData();
        $password = $form->get('password')->getData();
        $confirmPassword = $form->get('confirmPassword')->getData();

        if (!$this->validatePassword($password, $confirmPassword)) {
            return null;
        }

        $user = $this->emailPasswordUserResolver->createUser(
            $email,
            $firstName,
            $lastName,
            $password
        );

        if ($user) {
            return new RedirectResponse(
                $this->urlGenerator->generate("app_login")
            );
        }

        return null;
    }
}
