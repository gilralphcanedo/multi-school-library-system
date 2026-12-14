# Review

Notes on a loan-creation example, kept here for review.

| # | Severity | Problem |
| --- | --- | --- |
| 1 | Blocker | `$request->member_id` and `$request->accession_no` could be invalid or missing and might cause errors |
| 2 | Major | `Member::find()` can return null |
| 3 | Major | Since `$copy` might return null, accessing `$copy->status` will cause an error |
| 4 | Minor | `($count > 3)` and `now()->addDays(7)`. It is better to utilize constants rather than static data / hardcoded code |
| 5 | Minor | `Loan::create($request->all())`, then `$loan->due_at = now()->addDays(7)`, `$loan->save()`, `$copy->status = 'on_loan'`, and `$copy->save()`. Create already saves the record, so these are additional queries |
| 6 | Minor | `Mail::to($member->email)->send(new LoanReceipt($loan))`. Better to use a queue for a faster request response |
| 7 | Major | Not placed inside a transaction. An error during the process may leave dirty data, or some steps may proceed and others may not |

If this code were rewritten, it would look like this:

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class LoanController extends Controller
{
    private const MAX_ACTIVE_LOANS = 3;
    private const LOAN_DURATION_DAYS = 7;

    public function store(Request $request)
    {
        // Validate request
        $validated = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'accession_no' => ['required', 'exists:copies,accession_no'],
        ]);

        // Find member and copy
        $member = Member::findOrFail($validated['member_id']);

        $copy = Copy::where(
            'accession_no',
            $validated['accession_no']
        )->firstOrFail();

        // Check copy availability
        if ($copy->status !== 'available') {
            return back()->with('error', 'Copy not available');
        }

        // Check active loan limit
        $count = Loan::where('member_id', $member->id)
            ->whereNull('returned_at')
            ->count();

        if ($count >= self::MAX_ACTIVE_LOANS) {
            return back()->with('error', 'Limit reached');
        }

        // Create loan and update copy inside a transaction
        $loan = DB::transaction(function () use ($member, $copy) {
            $loan = Loan::create([
                'member_id' => $member->id,
                'copy_id' => $copy->id,
                'due_at' => now()->addDays(self::LOAN_DURATION_DAYS),
            ]);

            $copy->update([
                'status' => 'on_loan',
            ]);

            return $loan;
        });

        // Queue loan receipt after successful transaction
        Mail::to($member->email)
            ->queue(new LoanReceipt($loan));

        return redirect('/loans');
    }
}
```
