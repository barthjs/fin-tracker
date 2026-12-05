<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Chartable;
use App\Enums\NotificationEventType;
use App\Enums\PeriodUnit;
use App\Filament\Resources\Transactions\Pages\ListTransactions;
use App\Jobs\ProcessDueSubscriptionJob;
use App\Jobs\SendSubscriptionReminderJob;
use App\Models\Subscription;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

final readonly class SubscriptionService
{
    private const float DAYS_IN_YEAR = 365.2425;

    private const float WEEKS_IN_YEAR = 52.1775;

    public function __construct(
        private TransactionService $transactionService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Subscription
    {
        return DB::transaction(function () use ($data): Subscription {
            $subscription = new Subscription();

            $reminderTargets = $subscription->extractNotificationTargets($data, 'reminder_targets');

            if (isset($data['next_payment_date']) && is_string($data['next_payment_date'])) {
                $data['day_of_month'] = Date::parse($data['next_payment_date'])->day;
            }

            $subscription->fill($data);
            $subscription->save();

            if ($reminderTargets !== []) {
                $subscription->syncNotificationAssignments(
                    NotificationEventType::SUBSCRIPTION_REMINDER,
                    $reminderTargets
                );
            }

            $this->triggerProcessJobIfDue($subscription);

            return $subscription;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Subscription $subscription, array $data): Subscription
    {
        return DB::transaction(function () use ($subscription, $data): Subscription {
            $reminderTargets = $subscription->extractNotificationTargets($data, 'reminder_targets');

            if (isset($data['next_payment_date']) && is_string($data['next_payment_date'])) {
                $data['day_of_month'] = Date::parse($data['next_payment_date'])->day;
            }

            $subscription->update($data);

            if ($reminderTargets !== []) {
                $subscription->syncNotificationAssignments(
                    NotificationEventType::SUBSCRIPTION_REMINDER,
                    $reminderTargets
                );
            }

            $refreshed = $subscription->fresh();
            if ($refreshed instanceof Subscription) {
                $this->triggerProcessJobIfDue($refreshed);
            }

            return $subscription;
        });
    }

    /**
     * Dispatches notifications for subscriptions that are due for a reminder.
     */
    public function dispatchReminders(): void
    {
        /** @var \Illuminate\Support\Collection<int, string> $timezones */
        $timezones = DB::table('accounts')
            ->join('sys_users', 'accounts.user_id', '=', 'sys_users.id')
            ->distinct()
            ->pluck('sys_users.timezone');

        foreach ($timezones as $userTz) {
            // Calculate "today" in the user's timezone
            $nowInUserTz = now()->setTimezone($userTz);
            $todayLocalStart = $nowInUserTz->copy()->startOfDay();
            $tomorrowLocalStart = $nowInUserTz->copy()->addDay()->startOfDay();

            // Convert to UTC for database comparison
            $todayUtc = $todayLocalStart->setTimezone('UTC')->toDateString();
            $tomorrowUtc = $tomorrowLocalStart->setTimezone('UTC')->toDateString();

            Subscription::query()
                ->with(['user', 'notificationAssignments.target'])
                ->whereHas('user', function (Builder $query) use ($userTz): void {
                    $query->where('timezone', $userTz);
                })
                ->where('is_active', true)
                ->where('remind_before_payment', true)
                ->whereRaw('next_payment_date - reminder_days_before <= ?::date', [$tomorrowUtc])
                ->where(function (Builder $query): void {
                    $query->whereNull('last_reminded_at')
                        ->orWhereRaw('last_reminded_at < next_payment_date - reminder_days_before');
                })
                ->where(function (Builder $query) use ($todayUtc): void {
                    $query->whereNull('ended_at')
                        ->orWhere('ended_at', '>=', $todayUtc);
                })
                ->chunkById(100, function (Collection $subscriptions): void {
                    /** @var Collection<int, Subscription> $subscriptions */
                    foreach ($subscriptions as $subscription) {
                        dispatch(new SendSubscriptionReminderJob($subscription));
                    }
                });
        }
    }

    /**
     * Dispatches jobs to generate transactions for subscriptions that are due.
     */
    public function dispatchDueSubscriptions(): void
    {
        /** @var \Illuminate\Support\Collection<int, string> $timezones */
        $timezones = DB::table('accounts')
            ->join('sys_users', 'accounts.user_id', '=', 'sys_users.id')
            ->distinct()
            ->pluck('sys_users.timezone');

        foreach ($timezones as $userTz) {
            // Calculate "today" in the user's timezone
            $nowInUserTz = now()->setTimezone($userTz);
            $todayLocalStart = $nowInUserTz->copy()->startOfDay();
            $tomorrowLocalStart = $nowInUserTz->copy()->addDay()->startOfDay();

            // Convert to UTC for database comparison
            $todayUtc = $todayLocalStart->setTimezone('UTC')->toDateString();
            $tomorrowUtc = $tomorrowLocalStart->setTimezone('UTC')->toDateString();

            Subscription::query()
                ->with(['account', 'category', 'user'])
                ->whereHas('user', function (Builder $query) use ($userTz): void {
                    $query->where('timezone', $userTz);
                })
                ->where('is_active', true)
                ->where('auto_generate_transaction', true)
                ->where('next_payment_date', '<=', $tomorrowUtc)
                ->where(function (Builder $query): void {
                    $query->whereNull('last_generated_at')
                        ->orWhereRaw('last_generated_at::date < next_payment_date');
                })
                ->where(function (Builder $query) use ($todayUtc): void {
                    $query->whereNull('ended_at')
                        ->orWhere('ended_at', '>=', $todayUtc);
                })
                ->chunkById(100, function (Collection $subscriptions): void {
                    /** @var Collection<int, Subscription> $subscriptions */
                    foreach ($subscriptions as $subscription) {
                        dispatch(new ProcessDueSubscriptionJob($subscription));
                    }
                });
        }
    }

    public function generateTransaction(Subscription $subscription): ?Transaction
    {
        return DB::transaction(function () use ($subscription): ?Transaction {
            $userTz = $subscription->user->timezone;
            $nowLocal = now()->setTimezone($userTz)->startOfDay();
            $lastCreatedTransaction = null;
            $generatedCount = 0;

            while (true) {
                // Interpret the stored date as the local day (00:00) in the user's timezone.
                $nextDueLocal = $subscription->next_payment_date->shiftTimezone($userTz)->startOfDay();

                if ($nextDueLocal->greaterThan($nowLocal)) {
                    break;
                }

                if ($subscription->ended_at !== null) {
                    $endedAtLocal = $subscription->ended_at->shiftTimezone($userTz)->startOfDay();
                    if ($nextDueLocal->greaterThan($endedAtLocal)) {
                        break;
                    }
                }

                // Convert the local moment to UTC for the transaction's date_time column.
                $transactionDate = $nextDueLocal->setTimezone('UTC');

                $lastCreatedTransaction = $this->transactionService->create([
                    'date_time' => $transactionDate,
                    'type' => $subscription->category->type,
                    'amount' => $subscription->amount,
                    'payee' => $subscription->name,
                    'account_id' => $subscription->account_id,
                    'category_id' => $subscription->category_id,
                    'subscription_id' => $subscription->id,
                    'notes' => $subscription->description !== null && $subscription->description !== ''
                        ? $subscription->description
                        : __('subscription.generated_note', ['date' => $subscription->next_payment_date->toDateString()]),
                ]);

                $subscription->next_payment_date = $this->calculateNextDate($subscription);
                $subscription->last_generated_at = now();
                $subscription->save();

                $generatedCount++;

                if ($generatedCount >= 100) {
                    // @codeCoverageIgnoreStart
                    break;
                    // @codeCoverageIgnoreEnd
                }
            }

            if ($generatedCount > 0) {
                $this->sendGenerationNotification($subscription, $generatedCount);
            }

            return $lastCreatedTransaction;
        });
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     * @return array{
     *     monthly_avg: float,
     *     yearly_avg: float,
     *     due_this_month: float,
     *     daily_chart: array<int, float>
     * }
     */
    public function calculateStats(Collection $subscriptions): array
    {
        $monthlyAvg = 0.0;
        $dueThisMonth = 0.0;

        $userTz = auth()->user()->timezone;

        $now = CarbonImmutable::now()->setTimezone($userTz);
        $monthEnd = $now->endOfMonth();

        $dailyChart = array_fill(0, $now->daysInMonth, 0.0);

        foreach ($subscriptions as $sub) {
            if ($sub->period_frequency < 1) {
                continue;
            }

            $monthlyAvg += $this->calculateMonthlyEquivalent($sub);

            $cursor = $sub->next_payment_date;

            if ($cursor->lt($now->subYear())) {
                continue;
            }

            while ($cursor->lte($monthEnd)) {
                if ($cursor->gte($now->startOfDay())) {
                    $dueThisMonth += $sub->amount;
                }

                if ($cursor->month === $now->month && $cursor->year === $now->year) {
                    $dailyChart[$cursor->day - 1] += $sub->amount;
                }

                $cursor = $this->simulateNextDate($cursor, $sub);
            }
        }

        return [
            'monthly_avg' => $monthlyAvg,
            'yearly_avg' => $monthlyAvg * 12,
            'due_this_month' => $dueThisMonth,
            'daily_chart' => $dailyChart,
        ];
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     * @param  'category'|'account'  $relation
     * @return array{
     *     labels: array<string>,
     *     datasets: array<array{
     *         data: array<float>,
     *         backgroundColor: array<string>,
     *         hoverOffset: 4,
     *      }>
     * }
     */
    public function getChartAllocation(Collection $subscriptions, string $relation): array
    {
        $grouped = [];

        foreach ($subscriptions as $sub) {
            if ($sub->period_frequency < 1) {
                continue;
            }

            $relatedModel = $sub->getRelationValue($relation);

            // @codeCoverageIgnoreStart
            if (! $relatedModel instanceof Chartable) {
                continue;
            }

            // @codeCoverageIgnoreEnd

            $key = $relatedModel->getKey();

            $grouped[$key] ??= [
                'label' => $relatedModel->getChartLabel(),
                'color' => $relatedModel->getChartColor(),
                'sum' => 0.0,
            ];

            $grouped[$key]['sum'] += $this->calculateMonthlyEquivalent($sub);
        }

        uasort($grouped, fn (array $a, array $b): int => $b['sum'] <=> $a['sum']);

        return [
            'labels' => array_column($grouped, 'label'),
            'datasets' => [
                [
                    'data' => array_column($grouped, 'sum'),
                    'backgroundColor' => array_column($grouped, 'color'),
                    'hoverOffset' => 4,
                ],
            ],
        ];
    }

    private function triggerProcessJobIfDue(Subscription $subscription): void
    {
        if (! $subscription->is_active || ! $subscription->auto_generate_transaction) {
            return;
        }

        $userTz = $subscription->user->timezone;
        $nowLocal = Date::now()->setTimezone($userTz)->startOfDay();
        $nextDueLocal = $subscription->next_payment_date->shiftTimezone($userTz)->startOfDay();

        $shouldDispatch = false;

        // @codeCoverageIgnoreStart
        if ($nextDueLocal->lessThan($nowLocal)) {
            $shouldDispatch = true;
        } elseif ($nextDueLocal->equalTo($nowLocal)) {
            $lastGenerated = $subscription->last_generated_at;
            if ($lastGenerated === null || $lastGenerated->lessThan($nowLocal)) {
                $shouldDispatch = true;
            }
        }

        // @codeCoverageIgnoreEnd

        if ($shouldDispatch) {
            DB::afterCommit(fn (): PendingDispatch => dispatch(new ProcessDueSubscriptionJob($subscription)));
        }
    }

    private function calculateNextDate(Subscription $subscription): CarbonImmutable
    {
        $currentDate = $subscription->next_payment_date->copy();
        $unit = $subscription->period_unit;
        $freq = $subscription->period_frequency;
        $anchorDay = $subscription->day_of_month;

        // @codeCoverageIgnoreStart
        $newDate = match ($unit) {
            PeriodUnit::Day => $currentDate->addDays($freq),
            PeriodUnit::Week => $currentDate->addWeeks($freq),
            PeriodUnit::Month => $currentDate->addMonthsNoOverflow($freq),
            PeriodUnit::Year => $currentDate->addYearsNoOverflow($freq),
        };

        // Re-align to the original intended day if the target month allows it.
        // This prevents a subscription starting on the 31st from getting "stuck" on the 28th/30th.
        if ($unit === PeriodUnit::Month || $unit === PeriodUnit::Year) {
            return $newDate->day(min($anchorDay, $newDate->daysInMonth));
        }

        return $newDate;
        // @codeCoverageIgnoreEnd
    }

    private function simulateNextDate(CarbonImmutable $date, Subscription $sub): CarbonImmutable
    {
        return match ($sub->period_unit) {
            PeriodUnit::Day => $date->addDays($sub->period_frequency),
            PeriodUnit::Week => $date->addWeeks($sub->period_frequency),
            PeriodUnit::Month => $date->addMonths($sub->period_frequency),
            PeriodUnit::Year => $date->addYears($sub->period_frequency),
        };
    }

    private function calculateMonthlyEquivalent(Subscription $sub): float
    {
        return match ($sub->period_unit) {
            PeriodUnit::Day => $sub->amount * ((self::DAYS_IN_YEAR / 12) / $sub->period_frequency),
            PeriodUnit::Week => $sub->amount * ((self::WEEKS_IN_YEAR / 12) / $sub->period_frequency),
            PeriodUnit::Month => $sub->amount / $sub->period_frequency,
            PeriodUnit::Year => $sub->amount / (12 * $sub->period_frequency),
        };
    }

    private function sendGenerationNotification(Subscription $subscription, int $count): void
    {
        $user = $subscription->user;

        if ($count === 1) {
            $title = __('subscription.notifications.generated_title');
            $body = __('subscription.notifications.generated_body', [
                'name' => $subscription->name,
                'amount' => Number::currency($subscription->amount, $subscription->account->currency->value),
            ]);
        } else {
            $title = __('subscription.notifications.catch_up_title', ['count' => $count]);
            $body = __('subscription.notifications.catch_up_body', [
                'count' => $count,
                'name' => $subscription->name,
                'amount' => Number::currency($subscription->amount * $count, $subscription->account->currency->value),
            ]);
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->success()
            ->actions([
                Action::make('view')
                    ->label(__('fields.view'))
                    ->url(fn (): string => ListTransactions::getNavigationUrl()),
            ])
            ->sendToDatabase($user);
    }
}
