<?php

namespace WebDevelovers\Subscription;

use Cake\Chronos\ChronosDate;
use Money\Currency;
use Money\Money;
use WebDevelovers\Schedule\Exception\ScheduleExpandException;
use WebDevelovers\Schedule\ScheduleOccurrence;

readonly class SubscriptionAggregate
{
    /**
     * @param list<Subscription> $subscriptions
     */
    public function __construct(private array $subscriptions)
    {
    }

    /**
     * @return list<Subscription>
     */
    public function all(): array
    {
        return $this->subscriptions;
    }

    /**
     * Occorrenze nel periodo, raggruppate per subscription.
     *
     * Nota: per ora includiamo solo subscription ACTIVE e con Terms che sovrappongono il periodo.
     *
     * @return array<string, list<ScheduleOccurrence>> key = (string) SubscriptionId
     */
    public function occurrencesBetween(ChronosDate $from, ChronosDate $to): array
    {
        if ($to->lessThan($from)) {
            throw new \InvalidArgumentException('"to" must be >= "from".');
        }

        $out = [];

        foreach ($this->subscriptions as $subscription) {
            $occurrences = $subscription->occurrencesBetween($from, $to);
            if ($occurrences === []) {
                continue;
            }

            $out[(string) $subscription->id] = $occurrences;
        }

        return $out;
    }

    /**
     * @return array<string, int> key = (string) SubscriptionId
     */
    public function countOccurrencesBetween(ChronosDate $from, ChronosDate $to): array
    {
        if ($to->lessThan($from)) {
            throw new \InvalidArgumentException('"to" must be >= "from".');
        }

        $counts = [];

        foreach ($this->subscriptions as $subscription) {
            $count = $subscription->occurrenceCountBetween($from, $to);
            if ($count === 0) {
                continue;
            }

            $counts[(string) $subscription->id] = $count;
        }

        return $counts;
    }

    /**
     * Ricavo stimato nel periodo: count(occurrences) * pricePerCycle.
     * Raggruppiamo per valuta (così non esplodiamo se hai multi-currency).
     *
     * @return array<string, Money> key = currency (e.g. "EUR")
     * @throws ScheduleExpandException
     */
    public function revenueBetween(ChronosDate $from, ChronosDate $to): array
    {
        if ($to->lessThan($from)) {
            throw new \InvalidArgumentException('"to" must be >= "from".');
        }

        $byCurrency = [];

        foreach ($this->subscriptions as $subscription) {
            $money = $subscription->revenueBetween($from, $to);
            if ($money === null) {
                continue;
            }

            $currencyCode = $money->getCurrency()->getCode();

            if (! isset($byCurrency[$currencyCode])) {
                $byCurrency[$currencyCode] = $money;
                continue;
            }

            $byCurrency[$currencyCode] = $byCurrency[$currencyCode]->add($money);
        }

        return $byCurrency;
    }
}