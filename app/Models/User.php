<?php

namespace App\Models;

final class User
{
    public const ROLE_ADMIN        = 'admin';
    public const ROLE_GESTIONNAIRE = 'gestionnaire';
    public const ROLE_UTILISATEUR  = 'utilisateur';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_GESTIONNAIRE, self::ROLE_UTILISATEUR];

    public const STATUT_ACTIF     = 'actif';
    public const STATUT_INACTIF   = 'inactif';
    public const STATUT_SUSPENDU  = 'suspendu';
}