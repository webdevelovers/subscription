<?php

namespace WebDevelovers\Subscription\Tests;

use Cake\Chronos\ChronosDate;
use Cake\Chronos\ChronosTime;
use Money\Currency;
use Money\Money;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;
use WebDevelovers\Schedule\Enum\ScheduleInterval;
use WebDevelovers\Schedule\Schedule;
use WebDevelovers\Subscription\Contract\SubscriptionRecurrence;
use WebDevelovers\Subscription\Subscription;
use WebDevelovers\Subscription\SubscriptionId;
use WebDevelovers\Subscription\SubscriptionStatus;
use WebDevelovers\Subscription\SubscriptionTerms;

final class SubscriptionTest extends TestCase
{
    public function testDraftCreatesSubscriptionInDraftState(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
            metadata: ['source' => 'test'],
        );

        self::assertSame(SubscriptionStatus::Draft, $subscription->state->status);
        self::assertSame(['source' => 'test'], $subscription->metadata);
    }

    public function testActivateUpdatesState(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-01-02'));

        self::assertSame(SubscriptionStatus::Active, $subscription->state->status);
        self::assertTrue($subscription->state->isActive());
    }

    public function testPauseUpdatesState(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-01-02'));
        $subscription->pause(new ChronosDate('2026-01-03'));

        self::assertSame(SubscriptionStatus::Paused, $subscription->state->status);
    }

    public function testCancelUpdatesState(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->cancel(new ChronosDate('2026-01-03'));

        self::assertSame(SubscriptionStatus::Canceled, $subscription->state->status);
    }

    public function testIsActiveInPeriodReturnsTrueForActiveOverlappingSubscription(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(startsOn: '2026-01-01', endsOn: '2026-01-03'),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-01-01'));

        self::assertTrue(
            $subscription->isActiveInPeriod(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-03'),
            )
        );
    }

    public function testOccurrencesBetweenReturnsEmptyArrayForInactiveSubscription(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(startsOn: '2026-01-01', endsOn: '2026-01-03'),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        self::assertSame(
            [],
            $subscription->occurrencesBetween(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-03'),
            )
        );
    }

    public function testOccurrenceCountBetweenReturnsNumberOfOccurrences(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(startsOn: '2026-01-01', endsOn: '2026-01-03'),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-01-01'));

        self::assertSame(
            3,
            $subscription->occurrenceCountBetween(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-03'),
            )
        );
    }

    public function testRevenueBetweenReturnsExpectedMoney(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(amount: '1000', startsOn: '2026-01-01', endsOn: '2026-01-03'),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-01-01'));

        self::assertEquals(
            new Money('3000', new Currency('EUR')),
            $subscription->revenueBetween(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-03'),
            )
        );
    }

    public function testRevenueBetweenReturnsNullWhenThereAreNoOccurrences(): void
    {
        $subscription = Subscription::draft(
            id: new SubscriptionId('sub-1'),
            terms: $this->terms(startsOn: '2026-02-01', endsOn: '2026-02-03'),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate('2026-02-01'));

        self::assertNull(
            $subscription->revenueBetween(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-03'),
            )
        );
    }

    private function terms(
        string $amount = '1000',
        string $currency = 'EUR',
        string $startsOn = '2026-01-01',
        ?string $endsOn = null,
    ): SubscriptionTerms {
        return new SubscriptionTerms(
            pricePerCycle: new Money($amount, new Currency($currency)),
            recurrence: new SubscriptionRecurrence(
                new Schedule(
                    repeatInterval: ScheduleInterval::DAILY,
                    startDate: new ChronosDate($startsOn),
                    startTime: new ChronosTime('00:00:00'),
                    endDate: $endsOn !== null ? new ChronosDate($endsOn) : null,
                    endTimeOrDuration: 'PT1H',
                    timezone: 'UTC',
                ),
            ),
            startsOn: new ChronosDate($startsOn),
            endsOn: $endsOn !== null ? new ChronosDate($endsOn) : null,
        );
    }
}