<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\Security\RequestPasswordResetDTO;
use App\Form\Security\ConfirmActionFormType;
use App\Form\Security\ForgotPasswordRequestFormType;
use App\Form\User\UserPictureFormType;
use App\Security\Voter\UserVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class UserProfilePageBuilder extends AbstractController implements PageBuilderInterface
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): array|Response
    {

        if (!$this->isGranted(UserVoter::VIEW_PROFILE, $options['handle'])) 
        {
            /** @var \App\Entity\User $loggedInUser */
            $loggedInUser = $this->getUser();
            return $this->redirectToRoute('user_profile', [
                'handle' => $loggedInUser->getHandle(),
            ]);
        }

        $pictureForm = $this->formFactory->create(UserPictureFormType::class);
        $passwordRequestForm = $this->formFactory->create(ConfirmActionFormType::class);

        return new Response($this->twig->render("user/profile.html.twig",[
            'pictureForm' => $pictureForm->createView(),
            'passwordRequestForm' => $passwordRequestForm->createView()
        ]));
    }
}