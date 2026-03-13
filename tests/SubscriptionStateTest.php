<?php

namespace WebDevelovers\Subscription\Tests;

use Cake\Chronos\ChronosDate;
use PHPUnit\Framework\TestCase;
use WebDevelovers\Subscription\SubscriptionState;
use WebDevelovers\Subscription\SubscriptionStatus;

final class SubscriptionStateTest extends TestCase
{
    public function testDraftCreatesDraftState(): void
    {
        $state = SubscriptionState::draft();

        self::assertSame(SubscriptionStatus::Draft, $state->status);
        self::assertFalse($state->isActive());
        self::assertNull($state->activatedOn);
        self::assertNull($state->pausedOn);
        self::assertNull($state->canceledOn);
    }

    public function testActivateFromDraftMakesStateActive(): void
    {
        $on = new ChronosDate('2026-01-10');

        $state = SubscriptionState::draft()->activate($on);

        self::assertSame(SubscriptionStatus::Active, $state->status);
        self::assertTrue($state->isActive());
        self::assertEquals($on, $state->activatedOn);
        self::assertNull($state->pausedOn);
        self::assertNull($state->canceledOn);
    }

    public function testPauseWorksOnlyForActiveSubscription(): void
    {
        $activatedOn = new ChronosDate('2026-01-10');
        $pausedOn = new ChronosDate('2026-01-15');

        $state = SubscriptionState::draft()
            ->activate($activatedOn)
            ->pause($pausedOn);

        self::assertSame(SubscriptionStatus::Paused, $state->status);
        self::assertEquals($activatedOn, $state->activatedOn);
        self::assertEquals($pausedOn, $state->pausedOn);
    }

    public function testPauseFromDraftThrows(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Only an active subscription can be paused.');

        SubscriptionState::draft()->pause(new ChronosDate('2026-01-15'));
    }

    public function testCancelMakesStateCanceled(): void
    {
        $activatedOn = new ChronosDate('2026-01-10');
        $canceledOn = new ChronosDate('2026-01-20');

        $state = SubscriptionState::draft()
            ->activate($activatedOn)
            ->cancel($canceledOn);

        self::assertSame(SubscriptionStatus::Canceled, $state->status);
        self::assertEquals($activatedOn, $state->activatedOn);
        self::assertEquals($canceledOn, $state->canceledOn);
    }

    public function testActivateFromCanceledThrows(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cannot activate a canceled subscription.');

        SubscriptionState::draft()
            ->cancel(new ChronosDate('2026-01-20'))
            ->activate(new ChronosDate('2026-01-21'));
    }

    public function testCancelOnCanceledStateReturnsSameInstance(): void
    {
        $state = SubscriptionState::draft()->cancel(new ChronosDate('2026-01-20'));

        self::assertSame($state, $state->cancel(new ChronosDate('2026-01-21')));
    }
}