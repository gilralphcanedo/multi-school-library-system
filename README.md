# Multi-school library system

One Laravel application serves every client school. Librarians lend, return, and renew physical copies. Students and teachers borrow within their school's limits, place a hold when nothing is free, and students accrue overdue fines. Each school's books, members, loans, and holds stay separate from the others.

## Tools used

Models, migrations, and much of the surrounding application code were drafted with ChatGPT and Cursor, then adjusted in the project, instead of being typed out by hand. The running app is built with:

- PHP 8.3 and Laravel 13
- Inertia and React
- MUI for the library screens
- Laravel Fortify for sign-in
- Laravel Sail for the local Docker environment
- Pest for tests, Pint for formatting, and PHPStan for static analysis

## Circulation rules

- Copy statuses are `available`, `on_loan`, `lost`, and `damaged`. Accession numbers are unique per school.
- Members are students or teachers and have an active flag. Librarians and school administrators lend, return, and renew books.
- Students may have 3 unreturned loans, each for 7 days. Teachers may have 5 unreturned loans, each for 14 days.
- A loan can be renewed once, for the same number of days, while it is not overdue and nobody is waiting for that book.
- A student fine is ₱5 for each day past the due time, capped at ₱200 per loan. Any part of a day counts. Teachers are not fined.
- A member places a hold only when the book has no lendable copy. When a copy is returned, it is reserved for the first waiting hold for 48 hours. `php artisan library:expire-holds` runs hourly and also runs when the library page is opened. An expired hold gives that copy to the next hold.

## Tenancy

School isolation lives in `App\Tenancy\SchoolScope`. `Book`, `BookCopy`, `SchoolMember`, `Loan`, and `Hold` all use that one global scope through the `BelongsToSchool` trait. Repository methods do not add their own `school_id` filters.

`SetCurrentSchool` runs before a library action. It loads the signed-in user's own memberships, rejects a `school_id` they do not belong to, and stores the chosen membership in `SchoolContext`. While that context is set, a query for another school's id matches nothing, so guessing an id returns 404. The hourly hold command calls `SchoolContext::runFor()` once per school and then uses the same scope.

## Concurrency

Lending does not check a count and then insert. It uses two conditional updates inside one transaction:

- `update book_copies set status = 'on_loan' where id = ? and status = 'available'`
- `update school_members set open_loan_count = open_loan_count + 1 where id = ? and open_loan_count < ? and is_active = 1`

The database applies each statement to the current row. A second librarian lending the same copy, or a member taking the last allowed loan at another desk, updates zero rows and the transaction rolls back. `tests/Feature/Library/ConcurrencyTest.php` covers both statements.

## Tests

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=Library
```
