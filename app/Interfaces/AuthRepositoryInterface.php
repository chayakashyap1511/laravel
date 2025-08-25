<?php

namespace App\Interfaces;

use Illuminate\Contracts\Auth\Authenticatable;

interface AuthRepositoryInterface
{
    public function validateCredentials(array $credentials): bool;
    public function generateTokenForUser(Authenticatable $user): string;
}
