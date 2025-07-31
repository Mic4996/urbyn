<?php

namespace App\Enum;

enum ProductProfileType: string
{
    case BUSINESS = 'business';
    case AFFILIATE = 'affiliate';
    //case PROFESSIONAL = 'professional';

    /**
     * Retorna o nome legível para o tipo de perfil.
     *
     * @return string
     */
    public function getName(): string
    {
        return match ($this) {
            self::BUSINESS => 'Comercial',
            self::AFFILIATE => 'Afiliado',
            //self::PROFESSIONAL => 'Profissional',
        };
    }

    /**
     * Retorna o nome da role que gerencia o plano.
     *
     * @return UserRole
     */
    public function getRole(): UserRole
    {
        return match($this) {
            self::AFFILIATE => UserRole::AFFILIATE,
            //self::PROFESSIONAL => 'ROLE_PROFESSIONAL_MANAGER',
            self::BUSINESS => UserRole::BUSINESS_MANAGER
        };
    }

    /**
     * Retorna o nome da rota do painel que corresponde ao plano.
     * 
     * @param bool $forCreation Se for true, retorna a rota para criação do perfil.
     * @return null|string
     */
   /*  public function getPanelRoute(bool $forCreation = true): ?string
    {
        return match($this) {
            self::AFFILIATE => null,
            self::PROFESSIONAL => null,
            self::BUSINESS => null //$forCreation ? 'business_profile_create' : 'workspace',
        };
    } */

    /**
     * Retorna a imagem padrão do perfil.
     */
   /*  public function getDefaultPicturePath(): string
    {
        return match($this) {
            self::AFFILIATE => '/src/images/icons/affiliate.png',
            self::PROFESSIONAL => '/src/images/icons/professional.png',
            self::BUSINESS => '/src/images/icons/business.png',
        };
    } */
    
}
