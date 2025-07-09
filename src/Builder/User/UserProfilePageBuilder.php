<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\Security\Voter\UserVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class UserProfilePageBuilder extends AbstractController implements PageBuilderInterface
{
    public function __construct(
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

        return new Response($this->twig->render("user/profile.html.twig"));
    }
}