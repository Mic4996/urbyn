<?php

namespace App\Bundles\Workspace\Commercial\Service;

use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Entity\User;
use App\Service\SmartSlugGenerator;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class SetupService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly WorkspaceProfileRepository $profileRepository,
        private readonly SmartSlugGenerator $slugGenerator,
        private readonly EntityManagerInterface $em,
    ) {}

    public function create(CommercialAccount $account, User $user): CommercialAccount
    {
        // Validação de Regra de Negócio (Idempotência)
        $this->ensureUserHasNoProfile($user);

        try {
            // Geração de Identificador Único (Slug)
            $slug = $this->generateUniqueSlug($account->getName());

            $account->setUser($user)
                ->setSlug($slug);

            // Persistência
            $this->em->persist($account);
            $this->em->flush();

            return $account;

        } catch (\Throwable $th) {
            $this->logger->error("Falha crítica na criação do perfil comercial.", [
                'exception' => $th->getMessage(),
                'user_id' => $user->getId(),
            ]);
            
            throw new UserFacingException("Não foi possível concluir a criação do seu perfil. Tente novamente em instantes.");
        }
    }

    private function ensureUserHasNoProfile(User $user): void
    {
        if ($this->profileRepository->findOneBy(['user' => $user])) {
            throw new UserFacingException("Você já possui um perfil associado a esta conta.");
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        return $this->slugGenerator->generate(
            $name,
            fn(string $s) => $this->profileRepository->findOneBy(['slug' => $s]) === null,
            SmartSlugGenerator::MAX_LENGTH_COMMERCIAL_HANDLE
        );
    }
}