<?php

namespace App\Contracts;

use App\Entity\User;

interface EncryptedFieldInterface
{
    public function getUser(): ?User;
}