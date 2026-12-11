<?php

namespace App\Enums;

enum Role: string
{
    case Tenant = 'tenant';
    case Admin = 'admin';

    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Tenant => 'catalog.index',
        };
    }
}
