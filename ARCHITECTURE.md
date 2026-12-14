# Architecture

How this library module sits inside a larger school platform: one sign-on across several apps, 300 schools, about 2 million loans a year.

## Tenancy

Keep shared tables with `school_id`. `books`, `book_copies`, `school_members`, and `reservations` already do this. Each has a unique `(school_id, id)`, and reservations point at books, copies, and members through composite foreign keys, so a reservation in one school cannot reference another school's book or copy.

A schema or database per school costs more in migrations and connections than it buys. The loan write rate at this volume is a few per second. About 10 million loan rows after five years is still one database.

The risk is a query that forgets `school_id`. Isolation today is `where school_id = ?` in `ReservationRepository`, after `ReservationService` resolves the user's `school_members` row and rejects a school they do not belong to. Add a global scope on top of those filters so a missing `where` returns nothing. Offboarding one school is an export of that `school_id`, not a database detach. Move a single school out later only if it outgrows the rest.

## Single sign-on

The platform owns identity. This app owns what that person may do in a school. Roles stay on `school_members` (`super_admin`, `school_admin`, `librarian`, `student`), unique per `(school_id, user_id)`.

Log in with OpenID Connect. Validate the ID token against the platform's signing keys, cache those keys, and store the platform subject on `users`. Upsert `school_members` from the token or a directory sync, and delete memberships the platform no longer sends. Resolve the platform school id through `schools.code`.

The browser may send `school_id`. The role comes only from the membership row. Re-check memberships every few minutes so a removed librarian loses access before the session ends. If the identity provider is down, keep serving sessions already issued until they expire.

Stop accepting Fortify passwords for platform accounts. `super_admin` is a platform operator claim, written only by the sync job.

`HandleInertiaRequests` currently shares `schoolMembers()->first()`. With several memberships that label must be the school in the session. The organizations API in `routes/api.php` has no auth; close it before this module sits next to student records.

## What breaks first

Lending does not break first. The conditional status update on the copy stays correct at a few writes per second.

Search breaks first. `Book::scopeSearch` is `LIKE '%term%'` on title, author, and ISBN, so `(school_id, title)` cannot serve it. The staff reservation list is worse: `whereHas('user')` matches name and email with a leading wildcard and never restricts those users to the school.

Every request also looks up `school_members` by `user_id`, while the unique key leads with `school_id`. At a few hundred thousand memberships that lookup is the hottest query in the app.

Handle it in this order:

- Add an index on `school_members (user_id, school_id)`.
- Search members through `school_members` for that school. Give the catalog a school-scoped full-text index. Every catalog query still requires `school_id`.
- Keep an availability counter on `books`, updated in the same transaction that changes `book_copies.status`. The list reads the counter. Lending still uses the conditional update as the source of truth. Do not cache "this copy is available."
- Run expiry, mail, and exports on a queue, with `school_id` on the job. Expire from a scheduled command with an index on `(school_id, status, pickup_expires_at)`, not from the library page.
- Build dashboards from a nightly rollup of loans, returns, and overdue counts per school per day. Point that read load at a replica. Set a statement timeout so one report cannot hold the primary.

## Schema changes without downtime

One shared database means one bad `ALTER` stops all 300 schools. Two app versions run during a deploy, so both must work against the schema you are migrating.

1. Add a nullable column or a new table. Backfill in batches of a few thousand rows. A single update on a 10 million row loan table stalls the replica.
2. Deploy code that writes the new column and still reads the old one.
3. Deploy code that reads the new column. Keep writing both until every process is on that release.
4. Stop writing the old column. Drop it in a later release.

## Backups and monitoring

Take continuous log backups so you can restore to a minute.

A single-school restore is an export of that `school_id` from a point-in-time copy. Write that runbook before you need it. A full-cluster restore to fix one school rewinds the other 299.

## Team

Two mid-level developers, two juniors.

| Who | Owns |
| --- | --- |
| Mid A | Sign-on, platform user id, membership sync, session school choice. Done when a token for school A cannot pass `school_id` for school B. |
| Mid B | The `user_id` index, search, copy counters, queue, expiry job, replica for reports. Done when those queries use a leading `school_id` or `user_id` index, and expiry no longer runs inside the page. |
| Junior A | Reservation and catalog screens against the existing service methods, with a feature test that uses two schools. |
| Junior B | A staging seed at one large school's volume, the queue dashboard, alert wiring, and the restore script. |

Review these yourself before they merge: any query that does not lead with `school_id`, the sign-on claim mapping, migrations, the conditional status update and its concurrency tests, and jobs that must stay idempotent when run twice. Juniors do not merge a migration, an auth change, or an edit inside the reservation transaction without that review.
