<?php

namespace WebDevelovers\Subscription;

use Cake\Chronos\ChronosDate;

final readonly class SubscriptionState
{
    public function __construct(
        public SubscriptionStatus $status,
        public ChronosDate|null $activatedOn = null,
        public ChronosDate|null $pausedOn = null,
        public ChronosDate|null $canceledOn = null,
    ) {
    }

    public static function draft(): self
    {
        return new self(SubscriptionStatus::Draft);
    }

    public function activate(ChronosDate $on): self
    {
        if ($this->status === SubscriptionStatus::Canceled) {
            throw new \DomainException('Cannot activate a canceled subscription.');
        }

        return new self(
            status: SubscriptionStatus::Active,
            activatedOn: $this->activatedOn ?? $on,
            pausedOn: null,
            canceledOn: null,
        );
    }

    public function pause(ChronosDate $on): self
    {
        if ($this->status !== SubscriptionStatus::Active) {
            throw new \DomainException('Only an active subscription can be paused.');
        }

        return new self(
            status: SubscriptionStatus::Paused,
            activatedOn: $this->activatedOn,
            pausedOn: $on,
            canceledOn: $this->canceledOn,
        );
    }

    public function cancel(ChronosDate $on): self
    {
        if ($this->status === SubscriptionStatus::Canceled) {
            return $this;
        }

        return new self(
            status: SubscriptionStatus::Canceled,
            activatedOn: $this->activatedOn,
            pausedOn: $this->pausedOn,
            canceledOn: $on,
        );
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }
}