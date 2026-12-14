<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Organization;
use App\Repositories\OrganizationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class OrganizationService
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
    ) {}

    public function list(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->organizations->paginate($search, $perPage);
    }

    public function getById(int $id): Organization
    {
        $organization = $this->organizations->findById($id);

        if (! $organization) {
            throw (new ModelNotFoundException())->setModel(Organization::class, [$id]);
        }

        return $organization;
    }

    public function create(array $attributes): Organization
    {
        return DB::transaction(fn () => $this->organizations->create($attributes));
    }

    public function update(int $id, array $attributes): Organization
    {
        return DB::transaction(function () use ($id, $attributes) {
            $organization = $this->getById($id);

            return $this->organizations->update($organization, $attributes);
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $organization = $this->getById($id);
            $this->organizations->delete($organization);
        });
    }
}