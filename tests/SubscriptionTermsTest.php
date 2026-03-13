<?php

namespace WebDevelovers\Subscription\Tests;

use Cake\Chronos\ChronosDate;
use Money\Currency;
use Money\Money;
use PHPUnit\Framework\TestCase;
use WebDevelovers\Schedule\Schedule;
use WebDevelovers\Subscription\Contract\SubscriptionRecurrence;
use WebDevelovers\Subscription\SubscriptionTerms;

final class SubscriptionTermsTest extends TestCase
{
    public function testItThrowsWhenEndsOnIsBeforeStartsOn(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('endsOn must be >= startsOn.');

        new SubscriptionTerms(
            pricePerCycle: new Money('1000', new Currency('EUR')),
            recurrence: new SubscriptionRecurrence(new Schedule()),
            startsOn: new ChronosDate('2026-01-10'),
            endsOn: new ChronosDate('2026-01-09'),
        );
    }

    public function testOverlapsReturnsTrueWhenPeriodsIntersect(): void
    {
        $terms = new SubscriptionTerms(
            pricePerCycle: new Money('1000', new Currency('EUR')),
            recurrence: new SubscriptionRecurrence(new Schedule()),
            startsOn: new ChronosDate('2026-01-10'),
            endsOn: new ChronosDate('2026-01-20'),
        );

        self::assertTrue(
            $terms->overlaps(
                new ChronosDate('2026-01-15'),
                new ChronosDate('2026-01-25'),
            )
        );
    }

    public function testOverlapsReturnsFalseWhenPeriodEndsBeforeTermsStart(): void
    {
        $terms = new SubscriptionTerms(
            pricePerCycle: new Money('1000', new Currency('EUR')),
            recurrence: new SubscriptionRecurrence(new Schedule()),
            startsOn: new ChronosDate('2026-01-10'),
            endsOn: new ChronosDate('2026-01-20'),
        );

        self::assertFalse(
            $terms->overlaps(
                new ChronosDate('2026-01-01'),
                new ChronosDate('2026-01-09'),
            )
        );
    }

    public function testOverlapsReturnsFalseWhenPeriodStartsAfterTermsEnd(): void
    {
        $terms = new SubscriptionTerms(
            pricePerCycle: new Money('1000', new Currency('EUR')),
            recurrence: new SubscriptionRecurrence(new Schedule()),
            startsOn: new ChronosDate('2026-01-10'),
            endsOn: new ChronosDate('2026-01-20'),
        );

        self::assertFalse(
            $terms->overlaps(
                new ChronosDate('2026-01-21'),
                new ChronosDate('2026-01-25'),
            )
        );
    }

    public function testOverlapsThrowsWhenToIsBeforeFrom(): void
    {
        $terms = new SubscriptionTerms(
            pricePerCycle: new Money('1000', new Currency('EUR')),
            recurrence: new SubscriptionRecurrence(new Schedule()),
            startsOn: new ChronosDate('2026-01-10'),
            endsOn: new ChronosDate('2026-01-20'),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"to" must be >= "from".');

        $terms->overlaps(
            new ChronosDate('2026-01-20'),
            new ChronosDate('2026-01-10'),
        );
    }
}