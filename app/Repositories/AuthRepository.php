<?php

namespace App\Repositories;

use App\Interfaces\AuthRepositoryInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Traits\CommonRepository;

class AuthRepository implements AuthRepositoryInterface
{
     use CommonRepository;
    /**
     * Create a new class instance.
     */
    public function validateCredentials(array $credentials): bool
    {
        return auth()->validate($credentials);
    }
    public function generateTokenForUser(Authenticatable $user): string
    {
        return JWTAuth::fromUser($user);
    }
}
