<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BookCopy;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $schoolId = $request->filled('school_id') ? $request->integer('school_id') : null;
        $search = $request->string('search')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;

        $data = $this->reservationService->getReservationsPageData(
            user: $user,
            schoolId: $schoolId,
            search: $search,
            status: $status,
            booksPerPage: $request->integer('books_per_page', 10),
            reservationsPerPage: $request->integer('reservations_per_page', 10),
        );

        return Inertia::render('reservations', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'min:1'],
            'school_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->reservationService->reserveBook(
            user: $user,
            bookId: (int) $validated['book_id'],
            schoolId: isset($validated['school_id']) ? (int) $validated['school_id'] : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Book reserved successfully.',
        ]);

        return back();
    }

    public function cancel(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $schoolId = $this->validatedSchoolId($request);

        $this->reservationService->cancelReservation(
            user: $user,
            reservationId: $reservation,
            schoolId: $schoolId,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Reservation cancelled.',
        ]);

        return back();
    }

    public function approve(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $this->reservationService->approveReservation(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        /** @var BookCopy|null $copy */
        $copy = $updated->allocatedCopy;

        $message = $updated->status === Reservation::STATUS_READY_FOR_PICKUP && $copy instanceof BookCopy
            ? "Approved and copy {$copy->accession_number} allocated for pickup."
            : 'Reservation approved. Waiting for an available copy.';

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message,
        ]);

        return back();
    }

    public function allocate(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $this->reservationService->allocateCopy(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        /** @var BookCopy|null $copy */
        $copy = $updated->allocatedCopy;

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $copy instanceof BookCopy
                ? "Copy {$copy->accession_number} allocated for pickup."
                : 'Copy allocated for pickup.',
        ]);

        return back();
    }

    public function reject(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->reservationService->rejectReservation(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Reservation rejected.',
        ]);

        return back();
    }

    public function fulfill(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->reservationService->fulfillReservation(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Reservation fulfilled and copy marked as borrowed.',
        ]);

        return back();
    }

    public function expire(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->reservationService->expireReservation(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Reservation marked as expired and copy released.',
        ]);

        return back();
    }

    public function returnCopy(Request $request, int $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->reservationService->returnBookCopy(
            staff: $user,
            reservationId: $reservation,
            schoolId: $this->validatedSchoolId($request),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Book copy returned to available inventory.',
        ]);

        return back();
    }

    private function validatedSchoolId(Request $request): ?int
    {
        $validated = $request->validate([
            'school_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return isset($validated['school_id']) ? (int) $validated['school_id'] : null;
    }
}
