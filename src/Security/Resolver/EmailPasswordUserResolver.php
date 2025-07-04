<?php

namespace App\Security\Resolver;

use App\Entity\User;
use App\Entity\UserAuthenticationMethod;
use App\Enum\UserAuthenticationMethodType;
use App\Repository\UserRepository;
use App\Security\User\UserCryptoManager;
use App\Service\SmartSlugGenerator;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class EmailPasswordUserResolver
{
    private FlashBagInterface $flashBag;

    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private SmartSlugGenerator $slugGenerator,
        private UserCryptoManager $userCryptoManager,
        private RequestStack $requestStack,
        private LoggerInterface $logger,
        private EntityManagerInterface $em
    ) {
        $this->flashBag = $requestStack->getSession()->getFlashBag();
    }  
    
    public function createUser(string $email, string $firstName, string $lastName, string $plainPassword): ?User
    {
        if ($this->userRepository->findOneBy(['email' => $email])) {
            $this->flashBag->add(Toast::ERROR, 'Este e-mail já está em uso.');
            return null;
        }

        try {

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

            $this->flashBag->add(Toast::SUCCESS, "Conta criada com sucesso! Você pode fazer login agora, $firstName.");
            return $user;

        } catch (\Throwable $th) {
            $this->logger->error(
                'Erro ao criar usuário com e-mail e senha: ' . $th->getMessage(),
                ['exception' => $th]
            );
            $this->flashBag->add(Toast::ERROR, 'Erro ao criar sua conta. Por favor, tente novamente mais tarde.');
            return null;
        }
    }
}