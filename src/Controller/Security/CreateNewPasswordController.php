<?php

namespace App\Controller\Security;

use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Entity\User;
use App\Entity\UserAuthenticationMethod;
use App\Entity\UserToken;
use App\Enum\TokenPurpose;
use App\Enum\UserAuthenticationMethodType;
use App\Form\Security\CreateNewPasswordFormType;
use App\Repository\UserTokenRepository;
use App\Security\Exception\InvalidPasswordResetTokenException;
use App\Service\Security\PasswordChangedNotifier;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class CreateNewPasswordController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly UserTokenRepository $userTokenRepository,
        private readonly PasswordChangedNotifier $notifier,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly Security $security
    ) {}

    #[Route("/create-new-password/{token}", name: "security.create_new_password", methods: ["GET", "POST"])]
    public function createNewPassword(
        string $token,
        Request $request
    ): Response {
        try {

            $userToken = $this->getUserToken($token); 
            $user = $userToken->getUser();

            $form = $this->createForm(CreateNewPasswordFormType::class);
            $form->handleRequest($request);

            if ($form->isSubmitted()) {
                if ($form->isValid()) {
                    $plainPassword = $form->get('password')->getData();

                    $this->confirmChange($user, $userToken, $plainPassword);
                    // Se o usuário estiver logado, invalidamos a sessão manualmente
                    if ($this->getUser()) {
                        // Remove o token de segurança do Storage (limpa o contexto do Symfony)
                        $this->container->get('security.token_storage')->setToken(null);
                        
                        // Invalida a sessão atual no PHP/Nginx
                        $request->getSession()->invalidate();
                    }

                    $this->addFlash(Toast::SUCCESS, sprintf("Senha redefinida com sucesso! Você pode fazer login agora, %s.", $user->getFirstName()));
                    return $this->redirectToRoute('app_login');
                } else {
                    $errorMessage = $this->getFirstFormError($form);
                    $this->addFlash(Toast::ERROR, $errorMessage ?? 'Algo deu errado. Por favor, tente novamentex.');
                }
            }

            // Renderiza o formulário
            return $this->render('security/create_new_password.html.twig', [
                "form" => $form->createView(),
                'token' => $token ?? null,
                'user_email' => $user->getEmail()
            ]);
        } catch (InvalidPasswordResetTokenException $e) {
            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirectToRoute('security.forgot_password_request');
        }
    }

    /**
     * @throws InvalidPasswordResetTokenException
     */
    private function getUserToken(string $token): UserToken
    {
        if (!$token) {
            throw InvalidPasswordResetTokenException::missing();
        }

        $userToken = $this->userTokenRepository->findOneBy([
            'token' => $token,
            'purpose' => TokenPurpose::PASSWORD_RESET
        ]);
        if (!$userToken) {
            throw InvalidPasswordResetTokenException::notFound();
        }

        if ($userToken->getExpiresAt() < new \DateTimeImmutable()) {
            throw InvalidPasswordResetTokenException::expired();
        }

        return $userToken;
    }

    private function confirmChange(User $user, UserToken $userToken, string $plainPassword): void
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hashedPassword);

        // A transação garante que a senha só é alterada se o token for removido com sucesso.
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($user, $userToken) {

            if (!$user->hasNativeAuth()) {
                // Methodo de autenticação do usuário
                $method = new UserAuthenticationMethod(
                    $user,
                    UserAuthenticationMethodType::NATIVE
                );
                $user->addAuthenticationMethod($method);
            }

            $em->persist($user);
            $em->remove($userToken);
        });

        // Após a transação ser concluída com sucesso, notifica o usuário.
        try {
            $this->notifier->send($user);
        } catch (\Throwable $e) {
            // Se o e-mail de notificação falhar, não queremos quebrar a aplicação inteira.
            // O usuário já redefiniu a senha. Apenas logamos o erro.
            $this->logger->info(
                "Não foi possivel enviar o e-mail de confirmação de alteração de senha para o usuario.",
                [
                    'message' => $e->getMessage(),
                    'userId' => $user->getId()
                ]
            );
        }
    }
}
