<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Builder;

interface FilterContractInterface
{
    public function apply(Builder $query, array $filters): Builder;
}
