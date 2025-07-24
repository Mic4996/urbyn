<?php
// src/Security/Voter/UserVoter.php

namespace App\Security\Voter;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class UserVoter extends Voter
{
    public const VIEW_PROFILE = 'VIEW_PROFILE';
    public const EDIT_PROFILE = 'EDIT_PROFILE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($attribute !== self::VIEW_PROFILE && $attribute !== self::EDIT_PROFILE) {
            return false;
        }
        
        // Agora o Voter também "suporta" verificar uma string (que será o handle).
        if (!is_string($subject)) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, Vote|null $vote = null): bool
    {
        $loggedInUser = $token->getUser();

        if (!$loggedInUser instanceof User) {
            // O usuário não está logado ou não é da nossa classe User, nega acesso.
            return false;
        }

        /** @var string $handleFromUrl */
        $handleFromUrl = $subject; // Sabemos que é uma string por causa do método supports()

        // ESTA É A SUA LÓGICA:
        // Compara diretamente o handle da URL com o handle do usuário logado
        return $loggedInUser->getHandle() === $handleFromUrl;
    }
}