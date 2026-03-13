<?php

namespace WebDevelovers\Subscription;

use Cake\Chronos\ChronosDate;
use Money\Money;
use Safe\DateTimeImmutable;
use WebDevelovers\Schedule\ScheduleOccurrence;

class Subscription
{
    /**
     * @param array<string, scalar|null> $metadata
     */
    public function __construct(
        private(set) readonly SubscriptionId    $id,
        private(set) readonly SubscriptionTerms $terms,
        private(set) SubscriptionState          $state,
        private(set) readonly DateTimeImmutable $createdAt,
        private(set) readonly array             $metadata = [],
    ) {
    }

    /**
     * @param array<string, scalar|null> $metadata
     */
    public static function draft(
        SubscriptionId $id,
        SubscriptionTerms $terms,
        DateTimeImmutable $createdAt,
        array $metadata = [],
    ): self {
        return new self(
            id: $id,
            terms: $terms,
            state: SubscriptionState::draft(),
            createdAt: $createdAt,
            metadata: $metadata,
        );
    }

    public function activate(ChronosDate $on): void
    {
        $this->state = $this->state->activate($on);
    }

    public function pause(ChronosDate $on): void
    {
        $this->state = $this->state->pause($on);
    }

    public function cancel(ChronosDate $on): void
    {
        $this->state = $this->state->cancel($on);
    }

    public function isActiveInPeriod(ChronosDate $from, ChronosDate $to): bool
    {
        return $this->state->isActive() && $this->terms->overlaps($from, $to);
    }

    /**
     * @return list<ScheduleOccurrence>
     */
    public function occurrencesBetween(ChronosDate $from, ChronosDate $to): array
    {
        if (! $this->isActiveInPeriod($from, $to)) {
            return [];
        }

        return $this->terms->recurrence->occurrencesBetween($from, $to);
    }

    public function occurrenceCountBetween(ChronosDate $from, ChronosDate $to): int
    {
        return count($this->occurrencesBetween($from, $to));
    }

    public function revenueBetween(ChronosDate $from, ChronosDate $to): Money|null
    {
        $occurrenceCount = $this->occurrenceCountBetween($from, $to);
        if ($occurrenceCount === 0) {
            return null;
        }

        return $this->terms->pricePerCycle->multiply($occurrenceCount);
    }
}