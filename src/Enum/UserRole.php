<?php

namespace App\Enum;

use App\Entity\User;

/**
 * Define os cargos (roles) de utilizador disponíveis na aplicação,
 * seguindo a hierarquia definida em security.yaml.
 */
enum UserRole: string
{
    case USER = 'ROLE_USER';
    case COMMERCIAL_MANAGER = 'ROLE_COMMERCIAL_MANAGER';
    case AFFILIATE = 'ROLE_AFFILIATE';
    case ADMIN = 'ROLE_ADMIN';
    case SUPER_ADMIN = 'ROLE_SUPER_ADMIN';

    /**
     * Retorna a label legível em português para o cargo.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::USER => 'Usuário Padrão',
            self::COMMERCIAL_MANAGER => 'Gestor de Negócios',
            self::AFFILIATE => 'Afiliado',
            self::ADMIN => 'Administrador',
            self::SUPER_ADMIN => 'Super Administrador',
        };
    }

    /**
     * Retorna um array de cargos que o utilizador autenticado pode atribuir.
     * Um Super Admin pode atribuir todos os cargos, exceto o seu próprio.
     *
     * @param User $currentUser O utilizador que está a realizar a ação.
     * @return array Um array de instâncias de UserRole.
     */
    public static function getAssignableRoles(User $currentUser): array
    {
        $assignableRoles = [];

        // Se o utilizador atual for um SUPER_ADMIN...
        if (in_array(self::SUPER_ADMIN->value, $currentUser->getRoles())) {
            // ...ele pode atribuir todos os cargos, exceto o de Super Admin.
            foreach (self::cases() as $role) {
                if ($role !== self::SUPER_ADMIN) {
                    $assignableRoles[] = $role;
                }
            }
        }
        // No futuro, você poderia adicionar uma lógica para 'ROLE_ADMIN' aqui,
        // por exemplo, um admin normal poderia atribuir apenas 'ROLE_COMMERCIAL_MANAGER'.

        return $assignableRoles;
    }

    public static function isSensitive(UserRole|string $role): bool
    {
        // Converte a string para o formato do enum para uma verificação consistente.
        $roleValue = $role instanceof UserRole ? $role->value : strtoupper($role);

        // Usa um array para fácil expansão de papéis sensíveis no futuro.
        $sensitiveRoles = [
            self::SUPER_ADMIN->value,
            self::ADMIN->value,
        ];

        return in_array($roleValue, $sensitiveRoles);
    }
}
