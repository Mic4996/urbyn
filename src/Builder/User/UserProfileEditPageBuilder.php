<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\User\UserProfileDTO;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Form\User\UserDataFormType;
use App\Security\Voter\UserVoter;
use App\Service\User\UserProfileUpdater;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

final class UserProfileEditPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private UserProfileUpdater $userProfileUpdater,
        private FormFactoryInterface $formFactory,
        private Environment $twig,
        private Security $security,
        private AuthorizationCheckerInterface $authChecker,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private LoggerInterface $logger
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        /** @var User|null $user */
        $user = $this->security->getUser();
        if (!$user) {
            // Embora a rota esteja protegida, é uma boa prática verificar
            throw new AccessDeniedException('Você precisa estar logado para editar um perfil.');
        }

        // A verificação de permissão agora é mais explícita
        if (!$this->authChecker->isGranted(UserVoter::EDIT_PROFILE, $user->getHandle())) {
            // Se o usuário tentar editar um perfil que não é o seu, redireciona para o perfil correto
            return new RedirectResponse($this->urlGenerator->generate('user_profile', [
                'handle' => $user->getHandle(),
            ]));
        }

        // Cria o DTO a partir do usuário existente
        $dto = UserProfileDTO::createFromUser($user);
        $form = $this->formFactory->create(UserDataFormType::class, $dto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // O DTO validado é passado para o serviço que atualiza a entidade
                $this->userProfileUpdater->update($user, $dto);

                $this->flashBag->add(Toast::SUCCESS, 'Dados atualizados com sucesso.');
                
                // Redireciona para a mesma página para mostrar a mensagem de sucesso
                return new RedirectResponse($this->urlGenerator->generate('user_profile_edit', ['handle' => $user->getHandle()]));

            } catch (UserFacingException $e) {
                // Em caso de erro de negócio (ex: e-mail duplicado), adiciona o erro ao formulário
                // ou como uma flash message, e deixa a página ser re-renderizada.
                $this->flashBag->add(Toast::ERROR, $e->getMessage());
            } catch (\Exception $e) {
                // Para erros inesperados, adiciona uma mensagem genérica.
                $this->flashBag->add(Toast::ERROR, 'Ocorreu um erro inesperado ao salvar suas alterações.');
                $this->logger->error('Falha inesperada ao atualizar o perfil do usuário.', [
                    'user_id' => $user->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        // Renderiza a página, seja na primeira visita (GET) ou após uma submissão inválida.
        return new Response($this->twig->render("user/edit.html.twig",[
            'form' => $form->createView()
        ]));
    }
}
