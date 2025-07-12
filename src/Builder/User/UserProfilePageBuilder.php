<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\Form\Security\ConfirmActionFormType;
use App\Form\User\UserPictureFormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class UserProfilePageBuilder implements PageBuilderInterface
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): array|Response
    {
        $pictureForm = $this->formFactory->create(UserPictureFormType::class);
        $passwordRequestForm = $this->formFactory->create(ConfirmActionFormType::class);

        return new Response($this->twig->render("user/profile.html.twig",[
            'pictureForm' => $pictureForm->createView(),
            'passwordRequestForm' => $passwordRequestForm->createView()
        ]));
    }
}