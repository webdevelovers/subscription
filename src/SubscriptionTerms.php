<?php

namespace WebDevelovers\Subscription;

use Cake\Chronos\ChronosDate;
use Money\Money;
use WebDevelovers\Subscription\Contract\SubscriptionRecurrenceInterface;

class SubscriptionTerms
{
    public function __construct(
        public Money                           $pricePerCycle,
        public SubscriptionRecurrenceInterface $recurrence,
        public ChronosDate                     $startsOn,
        public ChronosDate|null                $endsOn = null,
    ) {
        if ($this->endsOn !== null && $this->endsOn->lessThan($this->startsOn)) {
            throw new \InvalidArgumentException('endsOn must be >= startsOn.');
        }
    }

    public function overlaps(ChronosDate $from, ChronosDate $to): bool
    {
        if ($to->lessThan($from)) {
            throw new \InvalidArgumentException('"to" must be >= "from".');
        }

        if ($to->lessThan($this->startsOn)) {
            return false;
        }

        if ($this->endsOn !== null && $from->greaterThan($this->endsOn)) {
            return false;
        }

        return true;
    }
}