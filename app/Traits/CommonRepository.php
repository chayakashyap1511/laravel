<?php
namespace App\Traits;

use App\Interfaces\FilterContractInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

trait CommonRepository
{
    protected Model $model;
    protected ?FilterContractInterface $filter = null;

    public function paginate(array $filters = [], array $with = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->getFilteredQuery($filters);
        return $query
            ->with($with)
            ->paginate($perPage);
    }

    public function get(array $filters = [], array $with = []): Collection
    {
        $query = $this->getFilteredQuery($filters);
        return $query->with($with)->get();
    }
    
    

    public function findById(int $id, array $with = []): ?Model
    {
        return $this->model->with($with)->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $model = $this->findById($id);
        $model->update($data);
        return $model->fresh();
    }

    public function delete(int $id): bool
    {
        return $this->findById($id)->delete();
    }

    public function findWhere(array $conditions, array $with = []): Collection
    {
        return $this->model->with($with)->where($conditions)->get();
    }

    public function count(array $filters = []): int
    {
        return $this->getFilteredQuery($filters)->count();
    }
    public function countByCondition(array $conditions): int
    {
        return $this->model->where($conditions)->count();
    }

    public function countMultipleRelations(array $relations, array $filters = []): Collection
    {
        $query = $this->getFilteredQuery($filters);

        return $query->withCount($relations)->get();
    }
    public function countWithRelation(string $relation, array $filters = []): Collection
    {
        return $this->getFilteredQuery($filters)
            ->withCount($relation)
            ->get();
    }

    public function getWithRelationCount(string $relation, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->getFilteredQuery($filters)
            ->withCount($relation)
            ->paginate($perPage);
    }

    public function countGroupedByRelation(string $relation, string $groupBy, array $filters = []): Collection
    {
        return $this->getFilteredQuery($filters)
            ->withCount($relation)
            ->groupBy($groupBy)
            ->select($groupBy, DB::raw("count(*) as total"))
            ->get();
    }
    public function setFilter(FilterContractInterface $filter): void
    {
        $this->filter = $filter;
    }

    public function getFiltered(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->query();

        if ($this->filter) {
            $query = $this->filter->apply($query, $filters);
        }

        return $query->paginate($perPage);
    }

    protected function getFilteredQuery(array $filters): Builder
    {
        $query = $this->model->query();

        if ($this->filter) {
            $query = $this->filter->apply($query, $filters);
        }

        return $query;
    }

    public function findByIdWithTrashed(int $id, array $with = []): ?Model
    {
        return $this->model->withTrashed()->with($with)->findOrFail($id);
    }

    public function restore(int $id): bool
    {
        return $this->findByIdWithTrashed($id)->restore();
    }

    public function findOrWhere(array $conditions, array $with = []) : Collection
    {
        return $this->model->with($with)->where(function ($query) use ($conditions){
            foreach($conditions as $condition){
                $query->orWhere($condition[0], $condition[1], $condition[2]);
            }
        })->get();
    }
}
