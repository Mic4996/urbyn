<?php
// src/EventListener/Security/DoctrineEncryptListener.php

namespace App\EventListener\Security;

use App\Contracts\EncryptedFieldInterface;
use App\Security\Crypto\EncryptedField;
use App\Security\User\UserCryptoManager;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use ReflectionClass;
use ReflectionProperty;

#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::preUpdate)]
#[AsDoctrineListener(event: Events::postLoad)]
class DoctrineEncryptListener
{
    public function __construct(private UserCryptoManager $cryptoManager) {}

    public function prePersist(PrePersistEventArgs $args): void
    {
        $this->processFields($args->getObject(), true);
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $this->processFields($args->getObject(), true);
    }

    public function postLoad(PostLoadEventArgs $args): void
    {
        $this->processFields($args->getObject(), false);
    }

    private function processFields(object $entity, bool $isEncrypting): void
    {
        $reflection = new ReflectionClass($entity);

        // Verfifcar se a entidade implementa EncryptedFieldInterface
        if (!($entity instanceof EncryptedFieldInterface)) {
            return;
        }

        foreach ($reflection->getProperties() as $property) {
            if (!$this->isEncryptedField($property)) {
                continue;
            }

            $property->setAccessible(true);
            $value = $property->getValue($entity);

            if ($value === null) {
                continue;
            }

            // Validação para garantir que a entidade tem o método getUser()
            if (!method_exists($entity, 'getUser') || !$user = $entity->getUser()) {
                throw new \RuntimeException(sprintf('A entidade %s com um campo criptografado deve ter um método getUser() que retorna um objeto User.', get_class($entity)));
            }

            if ($isEncrypting) {
                // ENCRIPTAR: Pega a string e a encripta
                $newValue = $this->cryptoManager->encrypt((string) $value, $user);
            } else {
                // DECRIPTAR: Converte o recurso para string e depois decripta
                if (is_resource($value)) {
                    $value = stream_get_contents($value);
                }
                $newValue = $this->cryptoManager->decrypt((string) $value, $user);
            }
            
            $property->setValue($entity, $newValue);
        }
    }

    private function isEncryptedField(ReflectionProperty $property): bool
    {
        return count($property->getAttributes(EncryptedField::class)) > 0;
    }
}
