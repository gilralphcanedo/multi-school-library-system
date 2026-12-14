<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Reservation;
use App\Models\SchoolMember;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ReservationRepository
{
    public function __construct(
        private readonly Reservation $reservation,
        private readonly Book $book,
        private readonly BookCopy $bookCopy,
        private readonly SchoolMember $schoolMember,
    ) {}

    public function findMembership(int $userId, ?int $schoolId = null): ?SchoolMember
    {
        return $this->schoolMember->newQuery()
            ->with('school.organization')
            ->where('user_id', $userId)
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId))
            ->orderBy('id')
            ->first();
    }

    public function findStudentMembership(int $userId, ?int $schoolId = null): ?SchoolMember
    {
        return $this->schoolMember->newQuery()
            ->with('school.organization')
            ->where('user_id', $userId)
            ->where('role', SchoolMember::ROLE_STUDENT)
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId))
            ->orderBy('id')
            ->first();
    }

    public function findStaffMembership(int $userId, ?int $schoolId = null): ?SchoolMember
    {
        return $this->schoolMember->newQuery()
            ->with('school.organization')
            ->where('user_id', $userId)
            ->whereIn('role', SchoolMember::STAFF_ROLES)
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId))
            ->orderBy('id')
            ->first();
    }

    /**
     * @return Collection<int, SchoolMember>
     */
    public function getUserMemberships(int $userId): Collection
    {
        return $this->schoolMember->newQuery()
            ->with('school')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Book>
     */
    public function paginateBooksForSchool(
        int $schoolId,
        int $userId,
        ?string $search = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $perPage = min(max($perPage, 1), 100);

        return $this->book->newQuery()
            ->where('school_id', $schoolId)
            ->withCount([
                'copies',
                'availableCopies',
                'copies as reservable_copies_count' => fn ($query) => $query
                    ->where('school_id', $schoolId)
                    ->where('status', '!=', BookCopy::STATUS_UNAVAILABLE),
            ])
            ->withExists([
                'reservations as has_active_reservation' => fn ($query) => $query
                    ->where('school_id', $schoolId)
                    ->where('user_id', $userId)
                    ->whereIn('status', Reservation::ACTIVE_STATUSES),
            ])
            ->when($search !== null && $search !== '', fn ($query) => $query->search($search))
            ->orderBy('title')
            ->paginate($perPage, ['*'], 'books_page');
    }

    public function findBookInSchool(int $schoolId, int $bookId): ?Book
    {
        return $this->book->newQuery()
            ->where('school_id', $schoolId)
            ->where('id', $bookId)
            ->withCount([
                'copies as reservable_copies_count' => fn ($query) => $query
                    ->where('school_id', $schoolId)
                    ->where('status', '!=', BookCopy::STATUS_UNAVAILABLE),
            ])
            ->first();
    }

    public function hasActiveReservation(int $schoolId, int $userId, int $bookId): bool
    {
        return $this->reservation->newQuery()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->where('book_id', $bookId)
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createReservation(array $data): Reservation
    {
        return $this->reservation->newQuery()->create($data);
    }

    /**
     * @return LengthAwarePaginator<int, Reservation>
     */
    public function paginateStudentReservations(
        int $schoolId,
        int $userId,
        ?string $status = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $perPage = min(max($perPage, 1), 100);

        return $this->reservation->newQuery()
            ->with(['book', 'allocatedCopy'])
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->latest('requested_at')
            ->latest('id')
            ->paginate($perPage, ['*'], 'reservations_page');
    }

    /**
     * @return LengthAwarePaginator<int, Reservation>
     */
    public function paginateSchoolReservations(
        int $schoolId,
        ?string $search = null,
        ?string $status = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $perPage = min(max($perPage, 1), 100);

        return $this->reservation->newQuery()
            ->with([
                'user',
                'reviewer',
                'allocatedCopy',
                'book' => fn ($query) => $query
                    ->where('school_id', $schoolId)
                    ->withCount('availableCopies'),
            ])
            ->where('school_id', $schoolId)
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== null && $search !== '', function ($query) use ($search, $schoolId) {
                $query->where(function ($nested) use ($search, $schoolId) {
                    $nested->whereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('book', fn ($bookQuery) => $bookQuery
                            ->where('school_id', $schoolId)
                            ->where(function ($textQuery) use ($search) {
                                $textQuery->where('title', 'like', "%{$search}%")
                                    ->orWhere('author', 'like', "%{$search}%")
                                    ->orWhere('isbn', 'like', "%{$search}%");
                            }));
                });
            })
            ->latest('requested_at')
            ->latest('id')
            ->paginate($perPage, ['*'], 'reservations_page');
    }

    public function findStudentReservation(int $schoolId, int $userId, int $reservationId): ?Reservation
    {
        return $this->reservation->newQuery()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->where('id', $reservationId)
            ->lockForUpdate()
            ->first();
    }

    public function findSchoolReservation(int $schoolId, int $reservationId): ?Reservation
    {
        return $this->reservation->newQuery()
            ->with('allocatedCopy')
            ->where('school_id', $schoolId)
            ->where('id', $reservationId)
            ->lockForUpdate()
            ->first();
    }

    public function lockFirstAvailableCopy(int $schoolId, int $bookId): ?BookCopy
    {
        return $this->bookCopy->newQuery()
            ->where('school_id', $schoolId)
            ->where('book_id', $bookId)
            ->where('status', BookCopy::STATUS_AVAILABLE)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateReservation(Reservation $reservation, array $attributes): Reservation
    {
        $reservation->update($attributes);

        /** @var Reservation $fresh */
        $fresh = $reservation->fresh(['book', 'user', 'allocatedCopy', 'reviewer']);

        return $fresh;
    }

    public function updateCopyStatus(
        int $schoolId,
        int $copyId,
        string $fromStatus,
        string $toStatus,
    ): bool {
        return $this->bookCopy->newQuery()
            ->where('school_id', $schoolId)
            ->where('id', $copyId)
            ->where('status', $fromStatus)
            ->update([
                'status' => $toStatus,
            ]) > 0;
    }
}
