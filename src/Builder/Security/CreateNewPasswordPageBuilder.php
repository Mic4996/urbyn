<?php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\Entity\User;
use App\Entity\UserToken;
use App\Form\Security\CreateNewPasswordFormType;
use App\Repository\UserTokenRepository;
use App\Security\Exception\InvalidPasswordResetTokenException;
use App\Service\Security\CreateNewPasswordService;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class CreateNewPasswordPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private UserTokenRepository $userTokenRepository,
        private FormFactoryInterface $formFactory,
        private CreateNewPasswordService $createNewPasswordService,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private Environment $twig,
        private EntityManagerInterface $em
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        try {
            // Valida o token e busca os objetos. Lança exceção se falhar.
            [$user, $userToken] = $this->getUserAndTokenFromRequest($request, $options);

            $form = $this->formFactory->create(CreateNewPasswordFormType::class);
            $form->handleRequest($request);

            // O form->isValid() agora cuida de TODA a validação (senha igual, etc.)
            if ($form->isSubmitted() && $form->isValid()) {
                $plainPassword = $form->get('password')->getData();
                
                // Chama o serviço para executar a ação
                $this->createNewPasswordService->execute($user, $userToken, $plainPassword);

                $this->flashBag->add(Toast::SUCCESS, sprintf("Senha redefinida com sucesso! Você pode fazer login agora, %s.", $user->getFirstName()));
                
                return new RedirectResponse($this->urlGenerator->generate("app_login"));
            }

            // Se não for POST ou se for inválido, renderiza o formulário
            return new Response($this->twig->render('security/create_new_password.html.twig', [
                "form" => $form->createView(),
                'token' => $options['token'] ?? null,
                'user_email' => $user->getEmail()
            ]));

        } catch (InvalidPasswordResetTokenException $e) {
            // Captura a exceção de token inválido e redireciona
            $this->flashBag->add(Toast::ERROR, $e->getMessage());
            return new RedirectResponse($this->urlGenerator->generate("security.forgot_password_request"));
        }
    }

    /**
     * @return array{0: User, 1: UserToken}
     * @throws InvalidPasswordResetTokenException
     */
    private function getUserAndTokenFromRequest(Request $request, array $options): array
    {
        $tokenString = $options['token'] ?? $request->query->get('token');
        if (!$tokenString) {
            throw InvalidPasswordResetTokenException::missing();
        }

        $userToken = $this->userTokenRepository->findOneBy([
            'token' => $tokenString,
            'purpose' => \App\Enum\TokenPurpose::PASSWORD_RESET
        ]);
        if (!$userToken) {
            throw InvalidPasswordResetTokenException::notFound();
        }

        if($userToken->getExpiresAt() < new \DateTimeImmutable()){
            throw InvalidPasswordResetTokenException::expired();
        }

        return [$userToken->getUser(), $userToken];
    }
}