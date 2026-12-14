<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Organization;
use App\Models\Reservation;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Repositories\ReservationRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public const PICKUP_WINDOW_DAYS = 3;

    public function __construct(
        private readonly ReservationRepository $reservations,
    ) {}

    /**
     * Resolve the active tenant membership for any school member (student or staff).
     *
     * @throws AuthorizationException
     */
    public function resolveMembership(User $user, ?int $schoolId = null): SchoolMember
    {
        $membership = $this->reservations->findMembership($user->id, $schoolId);

        if (! $membership instanceof SchoolMember) {
            throw new AuthorizationException('You do not have a membership for this school.');
        }

        if (! $membership->school instanceof School) {
            throw new AuthorizationException('No school tenant is associated with your membership.');
        }

        return $membership;
    }

    /**
     * Resolve the active tenant school for an authenticated student.
     *
     * @throws AuthorizationException
     */
    public function resolveStudentSchool(User $user, ?int $schoolId = null): School
    {
        $membership = $this->reservations->findStudentMembership($user->id, $schoolId);

        if (! $membership instanceof SchoolMember) {
            throw new AuthorizationException('Only students belonging to this school can perform this action.');
        }

        /** @var School|null $school */
        $school = $membership->school;

        if (! $school instanceof School) {
            throw new AuthorizationException('No school tenant is associated with your student membership.');
        }

        return $school;
    }

    /**
     * Resolve the active tenant school for a librarian or school admin.
     *
     * @throws AuthorizationException
     */
    public function resolveStaffSchool(User $user, ?int $schoolId = null): School
    {
        $membership = $this->reservations->findStaffMembership($user->id, $schoolId);

        if (! $membership instanceof SchoolMember) {
            throw new AuthorizationException('Only librarians or administrators of this school can manage reservations.');
        }

        /** @var School|null $school */
        $school = $membership->school;

        if (! $school instanceof School) {
            throw new AuthorizationException('No school tenant is associated with your staff membership.');
        }

        return $school;
    }

    /**
     * Build tenant-scoped page data for either student or staff reservations view.
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function getReservationsPageData(
        User $user,
        ?int $schoolId = null,
        ?string $search = null,
        ?string $status = null,
        int $booksPerPage = 10,
        int $reservationsPerPage = 10,
    ): array {
        $membership = $this->resolveMembership($user, $schoolId);

        /** @var School $school */
        $school = $membership->school;
        $validStatus = $status !== null && in_array($status, Reservation::STATUSES, true) ? $status : null;
        $trimmedSearch = $search !== null ? trim($search) : '';

        $common = [
            'school' => $this->formatSchool($school),
            'schools' => $this->formatUserSchools($user->id),
            'filters' => [
                'search' => $trimmedSearch,
                'status' => $validStatus ?? '',
            ],
        ];

        if ($membership->isStaff()) {
            $reservationsPaginator = $this->reservations->paginateSchoolReservations(
                schoolId: (int) $school->id,
                search: $trimmedSearch !== '' ? $trimmedSearch : null,
                status: $validStatus,
                perPage: $reservationsPerPage,
            );

            return [
                ...$common,
                'mode' => 'staff',
                'books' => null,
                'reservations' => [
                    'data' => collect($reservationsPaginator->items())
                        ->map(fn (Reservation $reservation): array => $this->formatStaffReservation($reservation))
                        ->all(),
                    'current_page' => $reservationsPaginator->currentPage(),
                    'per_page' => $reservationsPaginator->perPage(),
                    'total' => $reservationsPaginator->total(),
                ],
            ];
        }

        $booksPaginator = $this->reservations->paginateBooksForSchool(
            schoolId: (int) $school->id,
            userId: $user->id,
            search: $trimmedSearch !== '' ? $trimmedSearch : null,
            perPage: $booksPerPage,
        );

        $reservationsPaginator = $this->reservations->paginateStudentReservations(
            schoolId: (int) $school->id,
            userId: $user->id,
            status: $validStatus,
            perPage: $reservationsPerPage,
        );

        return [
            ...$common,
            'mode' => 'student',
            'books' => [
                'data' => collect($booksPaginator->items())->map(fn (Book $book): array => [
                    'id' => (int) $book->id,
                    'title' => (string) $book->title,
                    'author' => $book->author,
                    'isbn' => $book->isbn,
                    'copies_count' => (int) $book->getAttribute('copies_count'),
                    'available_copies_count' => (int) $book->getAttribute('available_copies_count'),
                    'reservable_copies_count' => (int) $book->getAttribute('reservable_copies_count'),
                    'has_active_reservation' => (bool) $book->getAttribute('has_active_reservation'),
                ])->all(),
                'current_page' => $booksPaginator->currentPage(),
                'per_page' => $booksPaginator->perPage(),
                'total' => $booksPaginator->total(),
            ],
            'reservations' => [
                'data' => collect($reservationsPaginator->items())
                    ->map(fn (Reservation $reservation): array => $this->formatStudentReservation($reservation))
                    ->all(),
                'current_page' => $reservationsPaginator->currentPage(),
                'per_page' => $reservationsPaginator->perPage(),
                'total' => $reservationsPaginator->total(),
            ],
        ];
    }

    /**
     * Create a student book reservation strictly scoped to the student's school tenant.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Book>
     * @throws ValidationException
     */
    public function reserveBook(User $user, int $bookId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStudentSchool($user, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $user, $bookId): Reservation {
            $book = $this->reservations->findBookInSchool($tenantSchoolId, $bookId);

            if (! $book instanceof Book) {
                throw (new ModelNotFoundException)->setModel(Book::class, [$bookId]);
            }

            if ((int) $book->getAttribute('reservable_copies_count') < 1) {
                throw ValidationException::withMessages([
                    'book_id' => 'This book currently has no reservable copies.',
                ]);
            }

            if ($this->reservations->hasActiveReservation($tenantSchoolId, $user->id, (int) $book->id)) {
                throw ValidationException::withMessages([
                    'book_id' => 'You already have an active reservation for this book.',
                ]);
            }

            return $this->reservations->createReservation([
                'school_id' => $tenantSchoolId,
                'user_id' => $user->id,
                'book_id' => (int) $book->id,
                'status' => Reservation::STATUS_PENDING,
                'requested_at' => now(),
            ]);
        });
    }

    /**
     * Cancel a student's own reservation within their school tenant.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function cancelReservation(User $user, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStudentSchool($user, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $user, $reservationId): Reservation {
            $reservation = $this->reservations->findStudentReservation($tenantSchoolId, $user->id, $reservationId);

            if (! $reservation instanceof Reservation) {
                throw (new ModelNotFoundException)->setModel(Reservation::class, [$reservationId]);
            }

            if (! $reservation->isCancellable()) {
                throw ValidationException::withMessages([
                    'reservation' => 'This reservation can no longer be cancelled.',
                ]);
            }

            if ($reservation->allocated_copy_id !== null) {
                $this->reservations->updateCopyStatus(
                    schoolId: $tenantSchoolId,
                    copyId: (int) $reservation->allocated_copy_id,
                    fromStatus: BookCopy::STATUS_RESERVED,
                    toStatus: BookCopy::STATUS_AVAILABLE,
                );
            }

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_CANCELLED,
                'allocated_copy_id' => null,
            ]);
        });
    }

    /**
     * Approve a pending reservation; immediately allocate a copy if one is available.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function approveReservation(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $staff, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isPending()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only pending reservations can be approved.',
                ]);
            }

            $availableCopy = $this->reservations->lockFirstAvailableCopy(
                schoolId: $tenantSchoolId,
                bookId: (int) $reservation->book_id,
            );

            if ($availableCopy instanceof BookCopy) {
                $this->reservations->updateCopyStatus(
                    schoolId: $tenantSchoolId,
                    copyId: (int) $availableCopy->id,
                    fromStatus: BookCopy::STATUS_AVAILABLE,
                    toStatus: BookCopy::STATUS_RESERVED,
                );

                return $this->reservations->updateReservation($reservation, [
                    'status' => Reservation::STATUS_READY_FOR_PICKUP,
                    'reviewed_by' => $staff->id,
                    'reviewed_at' => now(),
                    'allocated_copy_id' => (int) $availableCopy->id,
                    'pickup_expires_at' => now()->addDays(self::PICKUP_WINDOW_DAYS),
                ]);
            }

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_APPROVED,
                'reviewed_by' => $staff->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    /**
     * Allocate an available copy to an approved reservation.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function allocateCopy(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isApproved()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only approved reservations awaiting a copy can be allocated.',
                ]);
            }

            $availableCopy = $this->reservations->lockFirstAvailableCopy(
                schoolId: $tenantSchoolId,
                bookId: (int) $reservation->book_id,
            );

            if (! $availableCopy instanceof BookCopy) {
                throw ValidationException::withMessages([
                    'reservation' => 'No available copy for this book right now.',
                ]);
            }

            $this->reservations->updateCopyStatus(
                schoolId: $tenantSchoolId,
                copyId: (int) $availableCopy->id,
                fromStatus: BookCopy::STATUS_AVAILABLE,
                toStatus: BookCopy::STATUS_RESERVED,
            );

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_READY_FOR_PICKUP,
                'allocated_copy_id' => (int) $availableCopy->id,
                'pickup_expires_at' => now()->addDays(self::PICKUP_WINDOW_DAYS),
            ]);
        });
    }

    /**
     * Reject a pending or approved reservation.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function rejectReservation(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $staff, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isRejectable()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only pending or approved reservations can be rejected.',
                ]);
            }

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_REJECTED,
                'reviewed_by' => $staff->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    /**
     * Mark a ready-for-pickup reservation as fulfilled and set the allocated copy to borrowed.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function fulfillReservation(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isReadyForPickup() || $reservation->allocated_copy_id === null) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only reservations ready for pickup with an allocated copy can be fulfilled.',
                ]);
            }

            $this->reservations->updateCopyStatus(
                schoolId: $tenantSchoolId,
                copyId: (int) $reservation->allocated_copy_id,
                fromStatus: BookCopy::STATUS_RESERVED,
                toStatus: BookCopy::STATUS_BORROWED,
            );

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_FULFILLED,
            ]);
        });
    }

    /**
     * Expire a ready-for-pickup reservation and release its reserved copy back to available.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function expireReservation(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isReadyForPickup()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only reservations ready for pickup can be marked as expired.',
                ]);
            }

            if ($reservation->allocated_copy_id !== null) {
                $this->reservations->updateCopyStatus(
                    schoolId: $tenantSchoolId,
                    copyId: (int) $reservation->allocated_copy_id,
                    fromStatus: BookCopy::STATUS_RESERVED,
                    toStatus: BookCopy::STATUS_AVAILABLE,
                );
            }

            return $this->reservations->updateReservation($reservation, [
                'status' => Reservation::STATUS_EXPIRED,
                'allocated_copy_id' => null,
            ]);
        });
    }

    /**
     * Return a borrowed copy from a fulfilled reservation back to available inventory.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Reservation>
     * @throws ValidationException
     */
    public function returnBookCopy(User $staff, int $reservationId, ?int $schoolId = null): Reservation
    {
        $school = $this->resolveStaffSchool($staff, $schoolId);
        $tenantSchoolId = (int) $school->id;

        return DB::transaction(function () use ($tenantSchoolId, $reservationId): Reservation {
            $reservation = $this->findSchoolReservationOrFail($tenantSchoolId, $reservationId);

            if (! $reservation->isFulfilled() || $reservation->allocated_copy_id === null) {
                throw ValidationException::withMessages([
                    'reservation' => 'This reservation does not have a borrowed copy to return.',
                ]);
            }

            $this->reservations->updateCopyStatus(
                schoolId: $tenantSchoolId,
                copyId: (int) $reservation->allocated_copy_id,
                fromStatus: BookCopy::STATUS_BORROWED,
                toStatus: BookCopy::STATUS_AVAILABLE,
            );

            return $this->reservations->updateReservation($reservation, [
                'allocated_copy_id' => null,
            ]);
        });
    }

    /**
     * @throws ModelNotFoundException<Reservation>
     */
    private function findSchoolReservationOrFail(int $schoolId, int $reservationId): Reservation
    {
        $reservation = $this->reservations->findSchoolReservation($schoolId, $reservationId);

        if (! $reservation instanceof Reservation) {
            throw (new ModelNotFoundException)->setModel(Reservation::class, [$reservationId]);
        }

        return $reservation;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSchool(School $school): array
    {
        /** @var Organization|null $organization */
        $organization = $school->organization;

        return [
            'id' => (int) $school->id,
            'name' => (string) $school->name,
            'code' => (string) $school->code,
            'organization_name' => $organization instanceof Organization ? (string) $organization->name : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formatUserSchools(int $userId): array
    {
        return array_values(
            $this->reservations->getUserMemberships($userId)
                ->map(function (SchoolMember $membership): ?array {
                    /** @var School|null $memberSchool */
                    $memberSchool = $membership->school;

                    if (! $memberSchool instanceof School) {
                        return null;
                    }

                    return [
                        'id' => (int) $memberSchool->id,
                        'name' => (string) $memberSchool->name,
                        'code' => (string) $memberSchool->code,
                    ];
                })
                ->filter()
                ->all()
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStudentReservation(Reservation $reservation): array
    {
        /** @var Book|null $book */
        $book = $reservation->book;

        /** @var BookCopy|null $allocatedCopy */
        $allocatedCopy = $reservation->allocatedCopy;

        return [
            'id' => (int) $reservation->id,
            'book_id' => (int) $reservation->book_id,
            'book_title' => $book instanceof Book ? (string) $book->title : 'Unknown Book',
            'book_author' => $book instanceof Book ? $book->author : null,
            'book_isbn' => $book instanceof Book ? $book->isbn : null,
            'status' => (string) $reservation->status,
            'is_cancellable' => $reservation->isCancellable(),
            'requested_at' => $reservation->requested_at?->toIso8601String(),
            'pickup_expires_at' => $reservation->pickup_expires_at?->toIso8601String(),
            'allocated_copy_accession' => $allocatedCopy instanceof BookCopy
                ? (string) $allocatedCopy->accession_number
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStaffReservation(Reservation $reservation): array
    {
        /** @var User|null $student */
        $student = $reservation->user;

        /** @var User|null $reviewer */
        $reviewer = $reservation->reviewer;

        /** @var Book|null $book */
        $book = $reservation->book;

        return [
            ...$this->formatStudentReservation($reservation),
            'student_name' => $student instanceof User ? (string) $student->name : 'Unknown Student',
            'student_email' => $student instanceof User ? (string) $student->email : '',
            'reviewer_name' => $reviewer instanceof User ? (string) $reviewer->name : null,
            'available_copies_count' => $book instanceof Book
                ? (int) $book->getAttribute('available_copies_count')
                : 0,
        ];
    }
}
