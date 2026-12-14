<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationRequest;
use App\Http\Resources\OrganizationResource;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly OrganizationService $organizationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $organizations = $this->organizationService->list(
            search: $request->string('search')->toString() ?: null,
            perPage: (int) $request->integer('per_page', 15),
        );

        return OrganizationResource::collection($organizations);
    }

    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = $this->organizationService->create($request->validated());

        return (new OrganizationResource($organization))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(int $organization): OrganizationResource
    {
        return new OrganizationResource(
            $this->organizationService->getById($organization)
        );
    }

    public function update(UpdateOrganizationRequest $request, int $organization): OrganizationResource
    {
        $updated = $this->organizationService->update($organization, $request->validated());

        return new OrganizationResource($updated);
    }

    public function destroy(int $organization): Response
    {
        $this->organizationService->delete($organization);

        return response()->noContent();
    }
}
