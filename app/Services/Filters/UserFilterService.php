<?php
namespace App\Services\Filters;

use Illuminate\Database\Eloquent\Builder;

class UserFilterService extends AbstractFilter
{
    public array $allowedFilters = [
        'name',
        'email',
        'user_type',
        'status',
        'created_at',
    ];

    public array $allowedSorts = [
        'name',
        'email',
        'user_type',
        'status',
        'created_at',
    ];

    protected array $searchableFields = [
        'name',
        'email',
    ];

    protected function filterName(Builder $query, $value): void
    {
        $query->where('name', 'like', "%{$value}%");
    }
    
    protected function filterEmail(Builder $query, $value): void
    {
        $query->where('email', 'like', "%{$value}%");
    }

    protected function filterUserType(Builder $query, $value): void
    {
        $query->where('user_type', $value);
    }
}
