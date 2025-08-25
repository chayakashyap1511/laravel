<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function paginate(array $filters = [], array $with = [], int $perPage = 10): LengthAwarePaginator;

    public function create(array $data): Model;

    public function update(int $id, array $data): Model;

    public function delete(int $id): bool;

    public function findById(int $id, array $with = []):?Model;

    public function findWhere(array $conditions, array $with = []): Collection;

    public function count(array $filters = []): int;
    public function countByCondition(array $conditions): int;
    public function countWithRelation(string $relation, array $filters = []): Collection;
    public function getWithRelationCount(string $relation, array $filters = [], int $perPage = 10): LengthAwarePaginator;
    public function countGroupedByRelation(string $relation, string $groupBy, array $filters = []): Collection;
    public function findByEmail(string $email);
    public function updateProfileImage(int $userId, string $avatarPath);

    public function restore(int $id): bool;
}
