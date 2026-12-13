<?php

namespace App\Services;

use App\Models\CashLedger;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CashLedgerService
{
    public function __construct(private ActivityLogger $activity) {}

    public function add(User $user, int $branchId, string $channel, string $type, float $amount, string $date, ?string $note = null): CashLedger
    {
        if (! in_array($channel, ['cash', 'momo'], true) || ! in_array($type, ['opening', 'deposit', 'withdrawal', 'closing'], true)) {
            throw ValidationException::withMessages(['type' => 'Choose a valid float entry.']);
        }

        if ($amount < 0) {
            throw ValidationException::withMessages(['amount' => 'Amount cannot be negative.']);
        }

        $day = Carbon::parse($date)->toDateString();

        if (in_array($type, ['opening', 'closing'], true)) {
            $exists = CashLedger::query()
                ->where('branch_id', $branchId)
                ->where('channel', $channel)
                ->whereDate('entry_date', $day)
                ->where('type', $type)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['type' => 'That '.$type.' balance is already recorded for this day.']);
            }
        }

        if ($type === 'closing') {
            $opened = CashLedger::query()
                ->where('branch_id', $branchId)
                ->where('channel', $channel)
                ->whereDate('entry_date', $day)
                ->where('type', 'opening')
                ->exists();

            if (! $opened) {
                throw ValidationException::withMessages(['type' => 'Record an opening balance before closing.']);
            }
        }

        $entry = CashLedger::query()->create([
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'channel' => $channel,
            'entry_date' => $day,
            'type' => $type,
            'amount' => $amount,
            'note' => $note,
        ]);

        $this->activity->log(
            'cash.entry',
            ucfirst($channel).' '.$type.' of '.money($amount).' on '.$day,
            $entry,
            [],
            $user,
            $branchId,
        );

        return $entry;
    }

    public function summary(int $branchId, string $channel, string $date): array
    {
        $entries = CashLedger::query()
            ->where('branch_id', $branchId)
            ->where('channel', $channel)
            ->whereDate('entry_date', $date)
            ->orderBy('id')
            ->get();

        $openingEntry = $entries->firstWhere('type', 'opening');
        $opening = (float) ($openingEntry->amount ?? 0);
        $deposits = (float) $entries->where('type', 'deposit')->sum('amount');
        $withdrawals = (float) $entries->where('type', 'withdrawal')->sum('amount');
        $closing = $entries->firstWhere('type', 'closing');
        $posIn = (float) Payment::query()
            ->where('branch_id', $branchId)
            ->where('method', $channel)
            ->whereDate('paid_at', $date)
            ->sum('amount');

        $expected = round($opening + $deposits - $withdrawals + $posIn, 2);
        $actual = $closing ? (float) $closing->amount : null;

        return [
            'entries' => $entries,
            'opening' => $opening,
            'deposits' => $deposits,
            'withdrawals' => $withdrawals,
            'pos_in' => $posIn,
            'expected' => $expected,
            'actual' => $actual,
            'variance' => $actual === null ? null : round($actual - $expected, 2),
            'has_opening' => $entries->contains('type', 'opening'),
        ];
    }

    public function periodSummary(int $branchId, string $channel, Carbon $from, Carbon $to, string $search = ''): array
    {
        $entries = CashLedger::query()
            ->where('branch_id', $branchId)
            ->where('channel', $channel)
            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $needle = mb_strtolower(trim($search));
        $matched = $needle === '' ? $entries : $entries->filter(function (CashLedger $entry) use ($needle) {
            $haystack = mb_strtolower($entry->type.' '.($entry->note ?? '').' '.$entry->amount);

            return str_contains($haystack, $needle);
        })->values();

        $openingEntry = $entries->firstWhere('type', 'opening');
        $opening = (float) ($openingEntry->amount ?? 0);
        $deposits = (float) $entries->where('type', 'deposit')->sum('amount');
        $withdrawals = (float) $entries->where('type', 'withdrawal')->sum('amount');
        $closing = $entries->where('type', 'closing')->last();
        $posIn = (float) Payment::query()
            ->where('branch_id', $branchId)
            ->where('method', $channel)
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->sum('amount');

        $expected = round($opening + $deposits - $withdrawals + $posIn, 2);
        $actual = $closing ? (float) $closing->amount : null;

        return [
            'entries' => $matched,
            'opening' => $opening,
            'deposits' => $deposits,
            'withdrawals' => $withdrawals,
            'pos_in' => $posIn,
            'expected' => $expected,
            'actual' => $actual,
            'variance' => $actual === null ? null : round($actual - $expected, 2),
            'has_opening' => $entries->contains('type', 'opening'),
        ];
    }
}
