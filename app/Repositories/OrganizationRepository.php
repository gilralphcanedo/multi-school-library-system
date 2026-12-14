<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrganizationRepository
{
    public function __construct(
        private readonly Organization $model,
    ) {}

    public function paginate(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->model->newQuery()
            ->when($search, fn ($query, string $term) => $query->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): ?Organization
    {
        return $this->model->newQuery()->find($id);
    }

    public function create(array $data): Organization
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(Organization $organization, array $data): Organization
    {
        $organization->update($data);

        return $organization->fresh();
    }

    public function delete(Organization $organization): bool
    {
        return (bool) $organization->delete();
    }
}