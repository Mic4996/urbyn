<?php

namespace App\Controller\User;

use App\Form\User\UserPreferenceType;
use App\Service\User\PreferenceService;
use App\Support\UI\Toast;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserPreferenceController extends AbstractController
{
    public function __construct(
        private readonly PreferenceService $preferenceService
    ) {}

    #[Route('/settings/preferences', name: 'app_preference_settings', methods: ['GET', 'POST'])]
    public function preferences(Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $preference = $user->getPreference();
        $form = $this->createForm(UserPreferenceType::class, $preference);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->preferenceService->savePreferences($preference);
            $this->addFlash(Toast::SUCCESS, 'Preferências salvas com sucesso!');

            return $this->redirectToRoute('app_preference_settings');
        }

        return $this->render('user/preference_settings.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
