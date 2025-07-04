<?php

namespace App\Enum;

enum UserAuthenticationMethodType: string
{
    case GOOGLE = 'google'; // Tipo de autenticação via Google
    case NATIVE = 'native'; // Tipo de autenticação nativa (usuário/senha)
}
