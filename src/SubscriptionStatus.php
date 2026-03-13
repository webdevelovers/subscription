<?php

declare(strict_types=1);

namespace WebDevelovers\Subscription;

enum SubscriptionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Canceled = 'canceled';
    case Expired = 'expired';
}