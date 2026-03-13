<?php

namespace WebDevelovers\Subscription\Contract;

use Cake\Chronos\ChronosDate;
use WebDevelovers\Schedule\Exception\ScheduleExpandException;
use WebDevelovers\Schedule\Holiday\HolidayProviderInterface;
use WebDevelovers\Schedule\Schedule;
use WebDevelovers\Schedule\ScheduleExpander;
use WebDevelovers\Schedule\ScheduleOccurrence;

final readonly class SubscriptionRecurrence implements SubscriptionRecurrenceInterface
{
    public function __construct(
        private Schedule $schedule,
        private HolidayProviderInterface|null $holidayProvider = null,
    ) {
    }

    /**
     * @return array<ScheduleOccurrence>
     * @throws ScheduleExpandException
     */
    public function nextOccurrences(ChronosDate $from, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        $out = [];
        foreach (ScheduleExpander::expand(
            schedule: $this->schedule,
            holidayProvider: $this->holidayProvider,
            from: $from,
        ) as $occurrence) {
            $out[] = $occurrence;

            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @return array<ScheduleOccurrence>
     * @throws ScheduleExpandException
     */
    public function occurrencesBetween(ChronosDate $from, ChronosDate $to): array
    {
        if ($to->lessThan($from)) {
            throw new \InvalidArgumentException('"to" must be greater than or equal to "from" (day-based).');
        }

        $out = [];
        foreach (ScheduleExpander::expand(
            schedule: $this->schedule,
            holidayProvider: $this->holidayProvider,
            from: $from,
            to: $to,
        ) as $occurrence) {
            $out[] = $occurrence;
        }

        return $out;
    }
}