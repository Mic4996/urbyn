<?php

namespace App\Provider;

use App\Entity\ExternalId;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use App\Repository\ExternalIdRepository;
use Psr\Log\LoggerInterface;

class UserProvider
{
    public function __construct(
        private readonly Security $security,
        private readonly ExternalIdRepository $externalIdRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Busca um identificador externo do usuário por provider.
     *
     * @param string $provider
     * @return string|null
     */
    public function getExternalId(string $provider): ?string
    {
        $user = $this->getUser();
        if ($user === null) {
            $this->logger->warning('Tentativa de obter ExternalId sem estar autenticado.');
            return null;
        }

        /** @var ExternalId|null $externalId */
        $externalId = $user->getExternalIds()
            ->filter(fn (ExternalId $id) => $id->getProvider() === $provider)
            ->first();

        if (!$externalId) {
            $this->logger->warning(sprintf(
                'Nenhum ExternalId encontrado para usuário %d e provider "%s".',
                $user->getId(),
                $provider
            ));
            return null;
        }

        return $externalId->getIdentifier();
    }

}
