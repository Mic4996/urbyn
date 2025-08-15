<?php

namespace App\Service\User;

use App\Entity\User;
use App\Entity\UserPreference;
use App\Repository\UserPreferenceRepository;
use Doctrine\ORM\EntityManagerInterface;

class PreferenceService
{
    public function __construct(
        private readonly UserPreferenceRepository $preferenceRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * Retorna as preferências do usuário, ou cria uma nova se não existir.
     *
     * @param User $user
     * @return UserPreference
     */
    public function getOrCreatePreferenceForUser(User $user): UserPreference
    {
        $preferencia = $this->preferenceRepository->findOneBy(['user' => $user]);

        if (!$preferencia) {
            $this->entityManager->wrapInTransaction(function (EntityManagerInterface $em) use ($user) {
                $preferencia = new UserPreference();
                $preferencia->setUser($user);
                $em->persist($preferencia);
            });
        }

        return $preferencia;
    }

    /**
     * Atualiza as preferências do usuário.
     *
     * @param UserPreference $preference
     * @param User $user
     * @return void
     */
    public function savePreferences(UserPreference $preference, User $user): void
    {
        if($preference->getId() === null){
            $preference->setUser($user);
        }
        $this->entityManager->wrapInTransaction(function (EntityManagerInterface $em) use ($preference) {
            $em->persist($preference);
        });
    }
}
