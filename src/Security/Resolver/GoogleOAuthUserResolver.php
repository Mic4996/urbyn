<?php

namespace App\Security\Resolver;

use App\Entity\User;
use App\Entity\UserAuthenticationMethod;
use App\Entity\UserGoogleAccount;
use App\Enum\UserAuthenticationMethodType;
use App\Enum\UserEmailStatus;
use App\Enum\UserRole;
use App\Repository\UserGoogleAccountRepository;
use App\Repository\UserRepository;
use App\Security\User\UserCryptoManager;
use App\Service\SmartSlugGenerator;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

class GoogleOAuthUserResolver {

    private FlashBagInterface $flashBag;
    public function __construct(
        private string $userSuperAdmin,
        private RequestStack $requestStack,
        private UserRepository $userRepository,
        private UserGoogleAccountRepository $googleAccountRepository,
        private LoggerInterface $logger,
        private SmartSlugGenerator $slugGenerator,
        private UserCryptoManager $userCryptoManager,
        private EntityManagerInterface $em
    ) {
        $this->flashBag = $requestStack->getSession()->getFlashBag();
    }

    public function resolveOrCreate(UserResponseInterface $response): ?User
    {
        try {
            $googleId = $response->getUserIdentifier();
            $email = $response->getEmail();

            // Primeiro tenta localizar a conta Google existente
            $googleAccount = $this->googleAccountRepository->findOneBy(['googleId' => $googleId]);
            $user = $googleAccount?->getUser();
            if ($user) {
                $update = false;

                // Verifica se precisa criar e associar uma nova conta Google
                if ($user->getGoogleAccount() === null || $user->getGoogleAccount()->getGoogleId() !== $googleId) {
                    $googleAccount = new UserGoogleAccount($user, $googleId);
                    $googleAccount
                        ->setEmail($email)
                        ->setName($response->getRealName())
                        ->setPictureUrl($response->getProfilePicture());

                    $user->setGoogleAccount($googleAccount);
                    $update = true;
                }

                if($email === $this->userSuperAdmin) {
                    $user->addRole(UserRole::SUPER_ADMIN);
                    $update = true;
                }

                if ($update) {
                    $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user) {
                        $em->persist($user);
                    });
                }

                return $user;
            }else{
                // Buscar usuario pelo e-mail
                $user = $this->userRepository->findOneBy(['email' => $email]);
                if ($user) {
                    $this->flashBag->add(
                        Toast::INFO, 
                        'O e-mail da conta Google já está associado a outro usuário. Por favor, faça login com esse usuário.'
                    );
                    return null;
                }
            }

            // Nenhum usuário encontrado, e-mail ausente
            if (!$email) {
                $this->flashBag->add(
                    Toast::ERROR, 
                    'O e-mail do Google não está disponível. Por favor, verifique suas configurações de privacidade.'
                );
                return null;
            }

            // Criação de novo usuário
            $firstName = $response->getFirstName();
            $lastName = $response->getLastName();

            $pictureUrl = $this->changeGoogleProfileImageSize(
                $response->getProfilePicture(),
                100
            );

            return $this->createUser(
                $email,
                $firstName,
                $lastName,
                $googleId,
                $pictureUrl
            );

        } catch (\Throwable $th) {
            $this->logger->error(
                'Erro ao resolver ou criar usuário do Google: ' . $th->getMessage(),
                ['exception' => $th]
            );
            $this->flashBag->add(Toast::ERROR, 'Erro ao autenticar com o Google. Por favor, tente novamente.');
        }

        return null;
    }

    private function createUser(
        string $email,
        string $firstName,
        string $lastName,
        string $googleId,
        string $pictureUrl
    ): User {

        $slug = $this->slugGenerator->generate(
            $firstName . ' ' . $lastName,
            fn(string $slug) => $this->userRepository->isUniqueHandle($slug),
            20
        );

        $user = (new User())
            ->setEmail($email)
            ->setHandle($slug)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setAvatarUrl($pictureUrl)
            ->setEmailStatus(UserEmailStatus::CONFIRMED);

        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $googleId)
        {
            $googleAccount = new UserGoogleAccount($user, $googleId);
            $googleAccount->setEmail($user->getEmail())
                ->setName($user->getFullName())
                ->setPictureUrl($user->getDisplayAvatar());
            $user->setGoogleAccount($googleAccount);

            // Methodo de autenticação do usuário
            $method = new UserAuthenticationMethod(
                $user, UserAuthenticationMethodType::GOOGLE
            );
            $user->addAuthenticationMethod($method);
            $em->persist($user);
            $em->flush(); // Necessario para gerar o id do usuario.
            
            // Tenta criar a chave — se falhar, a transação será revertida
            $this->userCryptoManager->generateAndStoreUserKey($user);
        });

        return $user;
    }

    /**
     * Altera o tamanho da imagem de perfil do Google.
     *
     * @param string $imageUrl URL da imagem de perfil do Google.
     * @param int $size Novo tamanho desejado.
     * @return string URL da imagem com o novo tamanho.
     */
    private function changeGoogleProfileImageSize(string $imageUrl, int $size): string {
        // Verifica se a URL contém o parâmetro de tamanho
        if (preg_match('/s\d+-c/', $imageUrl, $matches)) {
            // Substitui o tamanho atual pelo novo tamanho
            return str_replace($matches[0], 's' . $size . '-c', $imageUrl);
        }
        // Se não houver parâmetro de tamanho, adiciona o novo tamanho ao final da URL
        return $imageUrl . '?s' . $size . '-c';
    }
}