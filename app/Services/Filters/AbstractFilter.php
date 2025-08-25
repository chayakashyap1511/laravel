<?php
namespace App\Services\Filters;

use App\Interfaces\FilterContractInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class AbstractFilter implements FilterContractInterface
{
    /**
     * Create a new class instance.
     */
    protected array $allowedFilters   = [];
    protected array $allowedSorts     = [];
    protected array $searchableFields = [];

    public function apply(Builder $query, array $filters): Builder
    {
        // Handle search term first if it exists
        if (! empty($filters['search'])) {
            $this->applySearch($query, $filters['search']);
        }

        // Apply filters
        foreach ($filters as $field => $value) {
            if ($field === 'search' || $field === 'sort') {
                continue;
            }

            $method = 'filter' . Str::studly($field);

            if ($value === null || $value === '') {
                continue;
            }

            if (! in_array($field, $this->allowedFilters) || ! method_exists($this, $method)) {
                continue;
            }

            $this->$method($query, $value);
        }

        // Apply sorting
        if (! empty($filters['sort'])) {
            $this->applySort($query, $filters['sort']);
        }

        return $query;
    }
    // protected function applySearch(Builder $query, string $search): void
    // {
    //     if (empty($this->searchableFields)) {
    //         return;
    //     }

    //     $query->where(function (Builder $query) use ($search) {
    //         foreach ($this->searchableFields as $index => $field) {
    //             if ($index === 0) {
    //                 $query->where($field, 'like', "%{$search}%");
    //             } else {
    //                 $query->orWhere($field, 'like', "%{$search}%");
    //             }
    //         }
    //     });
    // }

    protected function applySearch(Builder $query, string $search): void
    {
        if (empty($this->searchableFields)) {
            return;
        }

        $query->where(function (Builder $query) use ($search) {
            foreach ($this->searchableFields as $index => $field) {
                if (str_contains($field, '.')) {
                    [$relation, $relationField] = explode('.', $field, 2);
                    $query->orWhereHas($relation, function (Builder $query) use ($relationField, $search) {
                        $query->where($relationField, 'like', "%{$search}%");
                    });
                } else {
                    if ($index === 0) {
                        $query->where($field, 'like', "%{$search}%");
                    } else {
                        $query->orWhere($field, 'like', "%{$search}%");
                    }
                }
            }

            if (in_array('name', $this->searchableFields) && in_array('surname', $this->searchableFields)) {
                $query->orWhereRaw("CONCAT(name, ' ', surname) LIKE ?", ["%{$search}%"]);
            }
        });
    }

    protected function applySort(Builder $query, string $sort): void
    {
        $direction = 'asc';
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $sort      = ltrim($sort, '-');
        }

        if (in_array($sort, $this->allowedSorts)) {
            $query->orderBy($sort, $direction);
        }
    }
}
