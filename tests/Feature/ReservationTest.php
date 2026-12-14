<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Reservation;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createMemberForSchool(School $school, string $role): User
{
    $user = User::factory()->create();

    SchoolMember::factory()->create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'role' => $role,
    ]);

    return $user;
}

function createStudentForSchool(School $school): User
{
    return createMemberForSchool($school, SchoolMember::ROLE_STUDENT);
}

function createLibrarianForSchool(School $school): User
{
    return createMemberForSchool($school, SchoolMember::ROLE_LIBRARIAN);
}

function createSchoolAdminForSchool(School $school): User
{
    return createMemberForSchool($school, SchoolMember::ROLE_SCHOOL_ADMIN);
}

test('guests are redirected to login when accessing reservations', function () {
    $this->get(route('reservations.index'))
        ->assertRedirect(route('login'));

    $this->post(route('reservations.store'), ['book_id' => 1])
        ->assertRedirect(route('login'));
});

test('unassigned users cannot access reservations and staff cannot create student reservations', function () {
    $school = School::factory()->create();
    $book = Book::factory()->for($school)->create();
    BookCopy::factory()->forBook($book)->create();

    $librarian = createLibrarianForSchool($school);

    $this->actingAs($librarian)
        ->get(route('reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations')
            ->where('mode', 'staff')
            ->where('school.id', $school->id)
        );

    $this->actingAs($librarian)
        ->post(route('reservations.store'), ['book_id' => $book->id])
        ->assertForbidden();

    $unassignedUser = User::factory()->create();

    $this->actingAs($unassignedUser)
        ->get(route('reservations.index'))
        ->assertForbidden();
});

test('students only see books and their own reservations within their school tenant', function () {
    $schoolA = School::factory()->create(['name' => 'School A', 'code' => 'SCH-A']);
    $schoolB = School::factory()->create(['name' => 'School B', 'code' => 'SCH-B']);

    $studentA1 = createStudentForSchool($schoolA);
    $studentA2 = createStudentForSchool($schoolA);
    $studentB1 = createStudentForSchool($schoolB);

    $bookA = Book::factory()->for($schoolA)->create(['title' => 'Physics Alpha']);
    BookCopy::factory()->count(2)->forBook($bookA)->create();

    $bookB = Book::factory()->for($schoolB)->create(['title' => 'Physics Beta']);
    BookCopy::factory()->count(2)->forBook($bookB)->create();

    $reservationA1 = Reservation::query()->create([
        'school_id' => $schoolA->id,
        'user_id' => $studentA1->id,
        'book_id' => $bookA->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    Reservation::query()->create([
        'school_id' => $schoolA->id,
        'user_id' => $studentA2->id,
        'book_id' => $bookA->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    Reservation::query()->create([
        'school_id' => $schoolB->id,
        'user_id' => $studentB1->id,
        'book_id' => $bookB->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($studentA1)
        ->get(route('reservations.index', ['search' => 'Physics']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations')
            ->where('mode', 'student')
            ->where('school.id', $schoolA->id)
            ->has('books.data', 1)
            ->where('books.data.0.id', $bookA->id)
            ->where('books.data.0.title', 'Physics Alpha')
            ->where('books.data.0.available_copies_count', 2)
            ->where('books.data.0.has_active_reservation', true)
            ->has('reservations.data', 1)
            ->where('reservations.data.0.id', $reservationA1->id)
        );
});

test('student can reserve a book from their own school', function () {
    $school = School::factory()->create();
    $student = createStudentForSchool($school);
    $book = Book::factory()->for($school)->create();
    BookCopy::factory()->forBook($book)->create();

    $this->actingAs($student)
        ->from(route('reservations.index'))
        ->post(route('reservations.store'), ['book_id' => $book->id])
        ->assertRedirect(route('reservations.index'));

    $this->assertDatabaseHas('reservations', [
        'school_id' => $school->id,
        'user_id' => $student->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_PENDING,
    ]);
});

test('student cannot reserve a book belonging to another school tenant', function () {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $studentA = createStudentForSchool($schoolA);
    $bookB = Book::factory()->for($schoolB)->create();
    BookCopy::factory()->forBook($bookB)->create();

    $this->actingAs($studentA)
        ->post(route('reservations.store'), ['book_id' => $bookB->id])
        ->assertNotFound();

    $this->assertDatabaseCount('reservations', 0);
});

test('student cannot switch into a school tenant they do not belong to', function () {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();
    $studentA = createStudentForSchool($schoolA);

    $this->actingAs($studentA)
        ->get(route('reservations.index', ['school_id' => $schoolB->id]))
        ->assertForbidden();
});

test('student belonging to multiple schools can switch tenants cleanly', function () {
    $schoolA = School::factory()->create(['code' => 'SCH-A']);
    $schoolB = School::factory()->create(['code' => 'SCH-B']);

    $student = User::factory()->create();
    SchoolMember::factory()->student()->create(['school_id' => $schoolA->id, 'user_id' => $student->id]);
    SchoolMember::factory()->student()->create(['school_id' => $schoolB->id, 'user_id' => $student->id]);

    $bookA = Book::factory()->for($schoolA)->create(['title' => 'School A Book']);
    BookCopy::factory()->forBook($bookA)->create();

    $bookB = Book::factory()->for($schoolB)->create(['title' => 'School B Book']);
    BookCopy::factory()->forBook($bookB)->create();

    $this->actingAs($student)
        ->get(route('reservations.index', ['school_id' => $schoolB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations')
            ->where('mode', 'student')
            ->where('school.id', $schoolB->id)
            ->has('schools', 2)
            ->has('books.data', 1)
            ->where('books.data.0.id', $bookB->id)
        );

    $this->actingAs($student)
        ->post(route('reservations.store'), [
            'school_id' => $schoolB->id,
            'book_id' => $bookB->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('reservations', [
        'school_id' => $schoolB->id,
        'user_id' => $student->id,
        'book_id' => $bookB->id,
        'status' => Reservation::STATUS_PENDING,
    ]);
});

test('student cannot create duplicate active reservations for the same book', function () {
    $school = School::factory()->create();
    $student = createStudentForSchool($school);
    $book = Book::factory()->for($school)->create();
    BookCopy::factory()->forBook($book)->create();

    $this->actingAs($student)
        ->post(route('reservations.store'), ['book_id' => $book->id])
        ->assertRedirect();

    $this->actingAs($student)
        ->post(route('reservations.store'), ['book_id' => $book->id])
        ->assertSessionHasErrors('book_id');

    expect(Reservation::query()->count())->toBe(1);
});

test('student cannot reserve a book with no reservable copies', function () {
    $school = School::factory()->create();
    $student = createStudentForSchool($school);

    $bookWithoutCopies = Book::factory()->for($school)->create();
    $bookWithUnavailableCopy = Book::factory()->for($school)->create();
    BookCopy::factory()->forBook($bookWithUnavailableCopy)->unavailable()->create();

    $this->actingAs($student)
        ->post(route('reservations.store'), ['book_id' => $bookWithoutCopies->id])
        ->assertSessionHasErrors('book_id');

    $this->actingAs($student)
        ->post(route('reservations.store'), ['book_id' => $bookWithUnavailableCopy->id])
        ->assertSessionHasErrors('book_id');

    $this->assertDatabaseCount('reservations', 0);
});

test('student can cancel their own active reservation and release an allocated copy', function () {
    $school = School::factory()->create();
    $student = createStudentForSchool($school);
    $book = Book::factory()->for($school)->create();
    $copy = BookCopy::factory()->forBook($book)->reserved()->create();

    $reservation = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_READY_FOR_PICKUP,
        'requested_at' => now(),
        'allocated_copy_id' => $copy->id,
    ]);

    $this->actingAs($student)
        ->from(route('reservations.index'))
        ->patch(route('reservations.cancel', $reservation->id))
        ->assertRedirect(route('reservations.index'));

    $reservation->refresh();
    $copy->refresh();

    expect($reservation->status)->toBe(Reservation::STATUS_CANCELLED)
        ->and($reservation->allocated_copy_id)->toBeNull()
        ->and($copy->status)->toBe(BookCopy::STATUS_AVAILABLE);

    $this->actingAs($student)
        ->post(route('reservations.store'), ['book_id' => $book->id])
        ->assertRedirect();

    expect(Reservation::query()->where('status', Reservation::STATUS_PENDING)->count())->toBe(1);
});

test('student cannot cancel a fulfilled reservation', function () {
    $school = School::factory()->create();
    $student = createStudentForSchool($school);
    $book = Book::factory()->for($school)->create();
    BookCopy::factory()->forBook($book)->create();

    $reservation = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_FULFILLED,
        'requested_at' => now(),
    ]);

    $this->actingAs($student)
        ->patch(route('reservations.cancel', $reservation->id))
        ->assertSessionHasErrors('reservation');

    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_FULFILLED);
});

test('student cannot cancel another student or another school reservation', function () {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $studentA1 = createStudentForSchool($schoolA);
    $studentA2 = createStudentForSchool($schoolA);
    $studentB1 = createStudentForSchool($schoolB);

    $bookA = Book::factory()->for($schoolA)->create();
    $bookB = Book::factory()->for($schoolB)->create();

    $otherStudentReservation = Reservation::query()->create([
        'school_id' => $schoolA->id,
        'user_id' => $studentA2->id,
        'book_id' => $bookA->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $otherSchoolReservation = Reservation::query()->create([
        'school_id' => $schoolB->id,
        'user_id' => $studentB1->id,
        'book_id' => $bookB->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($studentA1)
        ->patch(route('reservations.cancel', $otherStudentReservation->id))
        ->assertNotFound();

    $this->actingAs($studentA1)
        ->patch(route('reservations.cancel', $otherSchoolReservation->id))
        ->assertNotFound();

    expect($otherStudentReservation->fresh()->status)->toBe(Reservation::STATUS_PENDING)
        ->and($otherSchoolReservation->fresh()->status)->toBe(Reservation::STATUS_PENDING);
});

test('librarian only sees reservations belonging to their own school tenant', function () {
    $schoolA = School::factory()->create(['code' => 'SCH-A']);
    $schoolB = School::factory()->create(['code' => 'SCH-B']);

    $librarianA = createLibrarianForSchool($schoolA);
    $studentA = createStudentForSchool($schoolA);
    $studentB = createStudentForSchool($schoolB);

    $bookA = Book::factory()->for($schoolA)->create(['title' => 'Chemistry A']);
    BookCopy::factory()->forBook($bookA)->create();

    $bookB = Book::factory()->for($schoolB)->create(['title' => 'Chemistry B']);
    BookCopy::factory()->forBook($bookB)->create();

    $resA = Reservation::query()->create([
        'school_id' => $schoolA->id,
        'user_id' => $studentA->id,
        'book_id' => $bookA->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    Reservation::query()->create([
        'school_id' => $schoolB->id,
        'user_id' => $studentB->id,
        'book_id' => $bookB->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $this->actingAs($librarianA)
        ->get(route('reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations')
            ->where('mode', 'staff')
            ->where('school.id', $schoolA->id)
            ->has('reservations.data', 1)
            ->where('reservations.data.0.id', $resA->id)
            ->where('reservations.data.0.student_name', $studentA->name)
            ->where('reservations.data.0.available_copies_count', 1)
        );
});

test('librarian can push a reservation through approve, fulfill, return copy, and reuse copy for next student', function () {
    $school = School::factory()->create();
    $librarian = createLibrarianForSchool($school);
    $student1 = createStudentForSchool($school);
    $student2 = createStudentForSchool($school);

    $book = Book::factory()->for($school)->create();
    $copy = BookCopy::factory()->forBook($book)->create(['accession_number' => 'ACC-1001']);

    $res1 = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student1->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $res2 = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student2->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now()->addMinute(),
    ]);

    // 1. Approve first reservation -> allocates the available copy immediately
    $this->actingAs($librarian)
        ->patch(route('reservations.approve', $res1->id))
        ->assertRedirect();

    $res1->refresh();
    $copy->refresh();

    expect($res1->status)->toBe(Reservation::STATUS_READY_FOR_PICKUP)
        ->and($res1->reviewed_by)->toBe($librarian->id)
        ->and($res1->reviewed_at)->not->toBeNull()
        ->and($res1->allocated_copy_id)->toBe($copy->id)
        ->and($res1->pickup_expires_at)->not->toBeNull()
        ->and($copy->status)->toBe(BookCopy::STATUS_RESERVED);

    // 2. Approve second reservation while no copy is available -> stays approved in queue
    $this->actingAs($librarian)
        ->patch(route('reservations.approve', $res2->id))
        ->assertRedirect();

    $res2->refresh();

    expect($res2->status)->toBe(Reservation::STATUS_APPROVED)
        ->and($res2->allocated_copy_id)->toBeNull();

    // Allocating now fails cleanly with validation error
    $this->actingAs($librarian)
        ->patch(route('reservations.allocate', $res2->id))
        ->assertSessionHasErrors('reservation');

    // 3. Fulfill first reservation -> copy becomes borrowed
    $this->actingAs($librarian)
        ->patch(route('reservations.fulfill', $res1->id))
        ->assertRedirect();

    $res1->refresh();
    $copy->refresh();

    expect($res1->status)->toBe(Reservation::STATUS_FULFILLED)
        ->and($res1->allocated_copy_id)->toBe($copy->id)
        ->and($copy->status)->toBe(BookCopy::STATUS_BORROWED);

    // 4. Return copy -> copy becomes available and allocated_copy_id cleared
    $this->actingAs($librarian)
        ->patch(route('reservations.return-copy', $res1->id))
        ->assertRedirect();

    $res1->refresh();
    $copy->refresh();

    expect($res1->status)->toBe(Reservation::STATUS_FULFILLED)
        ->and($res1->allocated_copy_id)->toBeNull()
        ->and($copy->status)->toBe(BookCopy::STATUS_AVAILABLE);

    // 5. Allocate returned copy to the second queued reservation -> ready_for_pickup without unique constraint clash
    $this->actingAs($librarian)
        ->patch(route('reservations.allocate', $res2->id))
        ->assertRedirect();

    $res2->refresh();
    $copy->refresh();

    expect($res2->status)->toBe(Reservation::STATUS_READY_FOR_PICKUP)
        ->and($res2->allocated_copy_id)->toBe($copy->id)
        ->and($copy->status)->toBe(BookCopy::STATUS_RESERVED);
});

test('school admin can reject pending reservations and expire ready-for-pickup reservations', function () {
    $school = School::factory()->create();
    $admin = createSchoolAdminForSchool($school);
    $student1 = createStudentForSchool($school);
    $student2 = createStudentForSchool($school);

    $book = Book::factory()->for($school)->create();
    $copy = BookCopy::factory()->forBook($book)->reserved()->create();

    $pending = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student1->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $ready = Reservation::query()->create([
        'school_id' => $school->id,
        'user_id' => $student2->id,
        'book_id' => $book->id,
        'status' => Reservation::STATUS_READY_FOR_PICKUP,
        'requested_at' => now(),
        'allocated_copy_id' => $copy->id,
        'pickup_expires_at' => now()->subHour(),
    ]);

    $this->actingAs($admin)
        ->patch(route('reservations.reject', $pending->id))
        ->assertRedirect();

    expect($pending->fresh()->status)->toBe(Reservation::STATUS_REJECTED)
        ->and($pending->fresh()->reviewed_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->patch(route('reservations.expire', $ready->id))
        ->assertRedirect();

    $ready->refresh();
    $copy->refresh();

    expect($ready->status)->toBe(Reservation::STATUS_EXPIRED)
        ->and($ready->allocated_copy_id)->toBeNull()
        ->and($copy->status)->toBe(BookCopy::STATUS_AVAILABLE);
});

test('students cannot perform staff reservation actions and staff cannot manage other school tenants', function () {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $studentA = createStudentForSchool($schoolA);
    $librarianA = createLibrarianForSchool($schoolA);
    $studentB = createStudentForSchool($schoolB);

    $bookA = Book::factory()->for($schoolA)->create();
    BookCopy::factory()->forBook($bookA)->create();

    $bookB = Book::factory()->for($schoolB)->create();
    BookCopy::factory()->forBook($bookB)->create();

    $resA = Reservation::query()->create([
        'school_id' => $schoolA->id,
        'user_id' => $studentA->id,
        'book_id' => $bookA->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    $resB = Reservation::query()->create([
        'school_id' => $schoolB->id,
        'user_id' => $studentB->id,
        'book_id' => $bookB->id,
        'status' => Reservation::STATUS_PENDING,
        'requested_at' => now(),
    ]);

    // Student cannot invoke any staff action
    foreach (['approve', 'allocate', 'reject', 'fulfill', 'expire', 'return-copy'] as $action) {
        $this->actingAs($studentA)
            ->patch(route("reservations.{$action}", $resA->id))
            ->assertForbidden();
    }

    // Librarian A cannot act on School B's reservation
    foreach (['approve', 'allocate', 'reject', 'fulfill', 'expire', 'return-copy'] as $action) {
        $this->actingAs($librarianA)
            ->patch(route("reservations.{$action}", $resB->id))
            ->assertNotFound();
    }

    // Librarian A cannot impersonate School B via school_id
    $this->actingAs($librarianA)
        ->patch(route('reservations.approve', $resB->id), ['school_id' => $schoolB->id])
        ->assertForbidden();

    expect($resA->fresh()->status)->toBe(Reservation::STATUS_PENDING)
        ->and($resB->fresh()->status)->toBe(Reservation::STATUS_PENDING);
});
