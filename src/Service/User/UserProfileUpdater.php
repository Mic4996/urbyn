<?php

namespace App\Service\User;

use App\DTO\User\UserProfileDTO;
use App\Entity\User;
use App\Entity\UserEmailChange;
use App\Enum\TokenPurpose;
use App\Enum\UserEmailStatus;
use App\Exception\UserFacingException;
use App\Mailer\Security\EmailChangeMailer;
use App\Repository\UserRepository;
use App\Service\Security\UserTokenManager;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class UserProfileUpdater 
{
    public function __construct(
        private UserRepository $userRepository,
        private UserTokenManager $tokenManager,
        private EmailChangeMailer $mailer,
        private LoggerInterface $logger,
        private EntityManagerInterface $em,
    ) {}

    /**
     * Atualiza o perfil de um usuário a partir de um DTO.
     *
     * @throws UserFacingException Se uma regra de negócio for violada.
     * @throws \Throwable Para erros inesperados do sistema.
     */
    public function update(User $user, UserProfileDTO $dto): void 
    {
        try {
            // Envolvemos toda a operação em uma única transação para garantir a integridade.
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $dto) {
                
                // Atualiza os campos simples diretamente.
                $user->setFirstName($dto->firstName)
                     ->setLastName($dto->lastName)
                     ->setPhone($dto->phone);

                // Verifica se o e-mail foi alterado.
                if ($dto->email && $dto->email !== $user->getEmail()) {
                    // Se sim, delega para o processo de alteração de e-mail.
                    $this->initiateEmailChange($user, $dto->email, $em);
                }

                // Persiste todas as alterações feitas no objeto User.
                $em->persist($user);
            });

        } catch (UserFacingException $e) {
            // Re-lança exceções que são para o usuário, para que o Builder/Action possa tratá-las.
            throw $e;
        } catch (\Throwable $e) {
            // Captura qualquer outro erro, loga com detalhes e lança uma exceção genérica.
            $this->logger->error('Falha inesperada ao atualizar o perfil do usuário.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw new \RuntimeException('Ocorreu um erro ao salvar suas alterações. Por favor, tente novamente.', 0, $e);
        }
    }

    /**
     * Orquestra o processo de solicitação de alteração de e-mail.
     */
    private function initiateEmailChange(User $user, string $newEmail, EntityManagerInterface $em): void
    {
        // Verifica se o usuário pode alterar o e-mail agora.
        $this->ensureUserCanChangeEmail($user);

        // Verifica se o novo e-mail já está em uso.
        $existingUser = $this->userRepository->findOneBy(['email' => $newEmail]);
        if ($existingUser && $existingUser->getId() !== $user->getId()) {
            throw new UserFacingException('O e-mail informado já está em uso por outra conta.');
        }

        $change = (new UserEmailChange())
            ->setUser($user)
            ->setOldEmail($user->getEmail())
            ->setNewEmail($newEmail)
            ->setCreatedAt(new \DateTime());

        $em->persist($change);

        // Atualiza o status do usuário.
        $user->setEmailStatus(UserEmailStatus::UNCONFIRMED_NEW_ADDRESS);

        // Cria o token de verificação.
        $userToken = $this->tokenManager->createToken(
            $user, TokenPurpose::EMAIL_VERIFICATION, '+15 minutes'
        );

        // Envia o e-mail de confirmação.
        $this->mailer->send($user, $userToken);

        $this->logger->info('Processo de alteração de e-mail iniciado pelo usuário.', [
            'user_id' => $user->getId(),
            'new_email_pending' => $newEmail,
        ]);
    }

    /**
     * Valida as pré-condições para a alteração de e-mail.
     * @throws UserFacingException
     */
    private function ensureUserCanChangeEmail(User $user): void
    {
        if ($user->getPendingEmailChange() !== null) {
            throw new UserFacingException("Você já tem uma solicitação de alteração de e-mail pendente.");
        }

        if (!$user->hasNativeAuth()) {
            throw new UserFacingException("Contas criadas com login social precisam definir uma senha antes de alterar o e-mail.");
        }
    }
}
