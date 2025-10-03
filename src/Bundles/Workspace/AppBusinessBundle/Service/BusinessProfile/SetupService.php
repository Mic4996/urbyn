<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\SmartSlugGenerator;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;

class SetupService
{

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly UserRepository $userRepository,
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly SmartSlugGenerator $slugGenerator,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Cria um novo perfil comercial para o usuário.
     *
     * @param FormInterface $form O formulário com os dados do perfil.
     * @param User $user O usuário para o qual o perfil será criado.
     * @return CommercialAccount O perfil comercial criado.
     * @throws UserFacingException Em caso de erro de negócio (ex: handle já em uso).
     * @throws \Throwable Em caso de erro inesperado.
     */
    public function create(FormInterface $form, User $user): CommercialAccount
    {
        try {

            /** @var CommercialAccount|null $commercialAccount */
            $commercialAccount = $this->commercialAccountRepository->findOneBy(['user' => $user]);
            if ($commercialAccount !== null) {
                throw new UserFacingException("Este usuário já possui um perfil comercial associado.");
            }

            // Gerar handle único
            $handle = $this->slugGenerator->generate(
                $form->get('name')->getData(),
                fn(string $slug) => $this->commercialAccountRepository->findOneBy(['handle' => $slug]) === null,
                SmartSlugGenerator::MAX_LENGTH_COMMERCIAL_HANDLE
            );

            $commercialAccount = (new CommercialAccount())
                ->setUser($user)
                ->setName($form->get('name')->getData())
                ->setSlogan($form->get('slogan')->getData())
                ->setCategory($form->get('category')->getData())
                ->setSubcategory($form->get('subcategory')->getData())
                ->setHandle($handle);

            // Persiste o perfil comercial
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commercialAccount) {
                $em->persist($commercialAccount);
            });

            return $commercialAccount;

        } catch (UserFacingException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->logger->error("Algo deu errado, Não foi possível criar o perfil comercial.", [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
                'user_id' => $user->getId(),
            ]);
            throw new UserFacingException("Algo deu errado, Não foi possível criar o perfil comercial.");
        }
    }
}
