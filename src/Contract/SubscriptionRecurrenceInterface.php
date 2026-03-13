<?php

namespace WebDevelovers\Subscription\Contract;

use Cake\Chronos\ChronosDate;
use WebDevelovers\Schedule\ScheduleOccurrence;

interface SubscriptionRecurrenceInterface
{
    /**
     * @return list<ScheduleOccurrence>
     */
    public function nextOccurrences(ChronosDate $from, int $limit): array;

    /**
     * @return list<ScheduleOccurrence>
     */
    public function occurrencesBetween(ChronosDate $from, ChronosDate $to): array;
}