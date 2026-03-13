<?php

namespace WebDevelovers\Subscription\Tests;

use Cake\Chronos\ChronosDate;
use Cake\Chronos\ChronosTime;
use Money\Currency;
use Money\Money;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;
use WebDevelovers\Schedule\Enum\ScheduleInterval;
use WebDevelovers\Schedule\Exception\ScheduleException;
use WebDevelovers\Schedule\Schedule;
use WebDevelovers\Schedule\ScheduleOccurrence;
use WebDevelovers\Subscription\Contract\SubscriptionRecurrence;
use WebDevelovers\Subscription\Subscription;
use WebDevelovers\Subscription\SubscriptionAggregate;
use WebDevelovers\Subscription\SubscriptionId;
use WebDevelovers\Subscription\SubscriptionTerms;

final class SubscriptionAggregateTest extends TestCase
{
    public function testAllReturnsSubscriptions(): void
    {
        $subscriptionA = $this->activeSubscription('sub-a', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $subscriptionB = $this->activeSubscription('sub-b', '2000', 'EUR', '2026-01-01', '2026-01-02');

        $aggregate = new SubscriptionAggregate([$subscriptionA, $subscriptionB]);

        self::assertSame([$subscriptionA, $subscriptionB], $aggregate->all());
    }

    public function testOccurrencesBetweenReturnsOccurrencesGroupedBySubscriptionId(): void
    {
        $subscriptionA = $this->activeSubscription('sub-a', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $subscriptionB = $this->activeSubscription('sub-b', '1000', 'EUR', '2026-01-02', '2026-01-03');

        $aggregate = new SubscriptionAggregate([$subscriptionA, $subscriptionB]);

        $occurrences = $aggregate->occurrencesBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-03'),
        );

        self::assertArrayHasKey('sub-a', $occurrences);
        self::assertArrayHasKey('sub-b', $occurrences);
        self::assertCount(3, $occurrences['sub-a']);
        self::assertCount(2, $occurrences['sub-b']);
        self::assertContainsOnlyInstancesOf(ScheduleOccurrence::class, $occurrences['sub-a']);
        self::assertContainsOnlyInstancesOf(ScheduleOccurrence::class, $occurrences['sub-b']);
    }

    public function testOccurrencesBetweenSkipsInactiveSubscriptions(): void
    {
        $active = $this->activeSubscription('sub-active', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $draft = $this->draftSubscription('sub-draft', '1000', 'EUR', '2026-01-01', '2026-01-03');

        $aggregate = new SubscriptionAggregate([$active, $draft]);

        $occurrences = $aggregate->occurrencesBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-03'),
        );

        self::assertArrayHasKey('sub-active', $occurrences);
        self::assertArrayNotHasKey('sub-draft', $occurrences);
    }

    public function testOccurrencesBetweenSkipsSubscriptionsOutsideTheRequestedPeriod(): void
    {
        $inside = $this->activeSubscription('sub-inside', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $outside = $this->activeSubscription('sub-outside', '1000', 'EUR', '2026-02-01', '2026-02-03');

        $aggregate = new SubscriptionAggregate([$inside, $outside]);

        $occurrences = $aggregate->occurrencesBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-31'),
        );

        self::assertArrayHasKey('sub-inside', $occurrences);
        self::assertArrayNotHasKey('sub-outside', $occurrences);
    }

    public function testOccurrencesBetweenThrowsForInvalidRange(): void
    {
        $aggregate = new SubscriptionAggregate([]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"to" must be >= "from".');

        $aggregate->occurrencesBetween(
            new ChronosDate('2026-01-10'),
            new ChronosDate('2026-01-01'),
        );
    }

    public function testCountOccurrencesBetweenReturnsCountsBySubscriptionId(): void
    {
        $subscriptionA = $this->activeSubscription('sub-a', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $subscriptionB = $this->activeSubscription('sub-b', '1000', 'EUR', '2026-01-02', '2026-01-03');

        $aggregate = new SubscriptionAggregate([$subscriptionA, $subscriptionB]);

        $counts = $aggregate->countOccurrencesBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-03'),
        );

        self::assertSame([
            'sub-a' => 3,
            'sub-b' => 2,
        ], $counts);
    }

    public function testRevenueBetweenReturnsRevenueGroupedByCurrency(): void
    {
        $subscriptionA = $this->activeSubscription('sub-a', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $subscriptionB = $this->activeSubscription('sub-b', '250', 'EUR', '2026-01-02', '2026-01-03');

        $aggregate = new SubscriptionAggregate([$subscriptionA, $subscriptionB]);

        $revenue = $aggregate->revenueBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-03'),
        );

        self::assertEquals(
            new Money('3500', new Currency('EUR')),
            $revenue['EUR'],
        );
    }

    public function testRevenueBetweenSeparatesDifferentCurrencies(): void
    {
        $eurSubscription = $this->activeSubscription('sub-eur', '1000', 'EUR', '2026-01-01', '2026-01-02');
        $usdSubscription = $this->activeSubscription('sub-usd', '500', 'USD', '2026-01-01', '2026-01-03');

        $aggregate = new SubscriptionAggregate([$eurSubscription, $usdSubscription]);

        $revenue = $aggregate->revenueBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-01'),
        );

        self::assertEquals(new Money('1000', new Currency('EUR')), $revenue['EUR']);
        self::assertEquals(new Money('500', new Currency('USD')), $revenue['USD']);
    }

    public function testRevenueBetweenSkipsInactiveSubscriptionsAndSubscriptionsWithoutOccurrences(): void
    {
        $activeWithOccurrences = $this->activeSubscription('sub-active', '1000', 'EUR', '2026-01-01', '2026-01-03');
        $draftWithOccurrences = $this->draftSubscription('sub-draft', '9999', 'EUR', '2026-01-01', '2026-01-03');
        $activeWithoutOccurrences = $this->activeSubscription('sub-empty', '7000', 'EUR', '2026-02-01', '2026-02-03');

        $aggregate = new SubscriptionAggregate([
            $activeWithOccurrences,
            $draftWithOccurrences,
            $activeWithoutOccurrences,
        ]);

        $revenue = $aggregate->revenueBetween(
            new ChronosDate('2026-01-01'),
            new ChronosDate('2026-01-03'),
        );

        self::assertSame(['EUR'], array_keys($revenue));
        self::assertEquals(new Money('3000', new Currency('EUR')), $revenue['EUR']);
    }

    private function activeSubscription(
        string $id,
        string $amount,
        string $currency,
        string $startsOn,
        ?string $endsOn = null,
    ): Subscription {
        $subscription = Subscription::draft(
            id: new SubscriptionId($id),
            terms: $this->terms($amount, $currency, $startsOn, $endsOn),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );

        $subscription->activate(new ChronosDate($startsOn));

        return $subscription;
    }

    private function draftSubscription(
        string $id,
        string $amount,
        string $currency,
        string $startsOn,
        ?string $endsOn = null,
    ): Subscription {
        return Subscription::draft(
            id: new SubscriptionId($id),
            terms: $this->terms($amount, $currency, $startsOn, $endsOn),
            createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
        );
    }

    /** @throws ScheduleException */
    private function terms(
        string $amount,
        string $currency,
        string $startsOn,
        ?string $endsOn = null,
    ): SubscriptionTerms {
        return new SubscriptionTerms(
            pricePerCycle: new Money($amount, new Currency($currency)),
            recurrence: new SubscriptionRecurrence(
                new Schedule(
                    repeatInterval: ScheduleInterval::DAILY,
                    startDate: new ChronosDate($startsOn),
                    endDate: $endsOn !== null ? new ChronosDate($endsOn) : null,
                    startTime: new ChronosTime('00:00:00'),
                    endTimeOrDuration: 'PT1H',
                    timezone: 'UTC',
                ),
            ),
            startsOn: new ChronosDate($startsOn),
            endsOn: $endsOn !== null ? new ChronosDate($endsOn) : null,
        );
    }
}