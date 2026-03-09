<?php

namespace App\Controller\_User;

use App\Bundles\PaymentBundle\Form\StripeConnectAccountType;
use App\Bundles\PaymentBundle\Form\StripeConnectDisconnectType;
use App\Form\User\UserPreferenceType;
use App\Service\User\PreferenceService;
use App\Support\UI\Toast;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\FormInterface;

#[IsGranted('ROLE_USER')]
class UserPreferenceController extends AbstractController
{
    public function __construct(
        private readonly PreferenceService $preferenceService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe o formulário de preferências do usuário.
     */
    #[Route('/me/preferences', name: 'app_user.preferences', methods: ['GET'])]
    public function preferences(): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createPreferencesForm($user);

        return $this->render('user/preferences.html.twig', [
            'form' => $form->createView(),
            'connectStripeAccountForm' => $this->createForm(StripeConnectAccountType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.connect_account'),
            ])->createView(),
            'disconnectStripeAccountForm' => $this->createForm(StripeConnectDisconnectType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.disconnect_account'),
            ])->createView(),
        ]);
    }

    /**
     * Processa a submissão do formulário de preferências.
     */
    #[Route('/me/preferences/update', name: 'app_user.preferences_update', methods: ['POST'])]
    public function updatePreferences(Request $request): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createPreferencesForm($user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $preference = $form->getData();
                $this->preferenceService->savePreferences($preference, $user);
                $this->addFlash(Toast::SUCCESS, 'Preferências salvas com sucesso!');
            } catch (\Exception $e) {
                $this->logger->error('Erro ao salvar preferências do usuário.', ['exception' => $e->getMessage(), 'user_id' => $user->getId()]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao salvar as preferências. Tente novamente.');
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->warning('Formulário de preferências inválido.', ['errors' => $errors, 'user_id' => $user->getId()]);
        }

        return $this->redirectToRoute('app_user.preferences');
    }

    /**
     * Obtém o usuário logado ou redireciona para o login.
     *
     * @return User|null
     */
    private function getUserOrRedirect(): ?User
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if ($user === null) {
            $this->addFlash(Toast::ERROR, 'Sua sessão expirou ou você não está logado.');
        }

        return $user;
    }

    /**
     * Cria e retorna o formulário de preferências.
     */
    private function createPreferencesForm(User $user): FormInterface
    {
        $preference = $user->getPreference() ?? $this->preferenceService->getOrCreatePreferenceForUser($user);
        return $this->createForm(UserPreferenceType::class, $preference);
    }
}
