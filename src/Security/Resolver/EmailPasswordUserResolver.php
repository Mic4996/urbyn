<?php

namespace App\Security\Resolver;

use App\Entity\User;
use App\Entity\UserAuthenticationMethod;
use App\Enum\UserAuthenticationMethodType;
use App\Repository\UserRepository;
use App\Security\Exception\EmailAlreadyInUseException;
use App\Security\User\UserCryptoManager;
use App\Service\SmartSlugGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class EmailPasswordUserResolver
{

    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private SmartSlugGenerator $slugGenerator,
        private UserCryptoManager $userCryptoManager,
        private LoggerInterface $logger,
        private EntityManagerInterface $em
    ) {}  

    /**
     * @throws EmailAlreadyInUseException se o e-mail já existir.
     */
    public function resolve(string $email, string $firstName, string $lastName, string $plainPassword): ?User
    {
        try {

            // Verifica se já existe um usuário com este e-mail.
            $existingUser = $this->userRepository->findOneBy(['email' => $email]);
            
            if ($existingUser) {
                throw new EmailAlreadyInUseException($email);
            }

            $slug = $this->slugGenerator->generate(
                $firstName . ' ' . $lastName,
                fn(string $slug) => $this->userRepository->isUniqueHandle($slug),
                20
            );

            $user = (new User())
                ->setEmail($email)
                ->setHandle($slug)
                ->setFirstName($firstName)
                ->setLastName($lastName);

            $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);

            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user) {

                // Methodo de autenticação do usuário
                $method = new UserAuthenticationMethod(
                    $user, UserAuthenticationMethodType::NATIVE
                );
                $user->addAuthenticationMethod($method);

                $em->persist($user);
                $em->flush(); // Necessario para gerar o id do usuario.

                // Tenta criar a chave — se falhar, a transação será revertida
                $this->userCryptoManager->generateAndStoreUserKey($user);
            });
            return $user;

        } catch (\Throwable $th) {
            $this->logger->error(
                'Erro ao criar usuário com e-mail e senha: ' . $th->getMessage(),
                ['exception' => $th]
            );
            throw $th;
        }
    }
}