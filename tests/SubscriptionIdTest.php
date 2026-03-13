<?php

declare(strict_types=1);

namespace WebDevelovers\Subscription\Tests;

use PHPUnit\Framework\TestCase;
use WebDevelovers\Subscription\SubscriptionId;

final class SubscriptionIdTest extends TestCase
{
    public function testItCreatesAValidId(): void
    {
        $id = new SubscriptionId('sub-123');

        self::assertSame('sub-123', $id->value);
        self::assertSame('sub-123', (string) $id);
    }

    public function testItThrowsForEmptyString(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SubscriptionId cannot be empty.');

        new SubscriptionId('');
    }

    public function testItThrowsForWhitespaceOnlyString(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SubscriptionId cannot be empty.');

        new SubscriptionId('   ');
    }

    public function testItShouldStoreTrimmedValue(): void
    {
        $id = new SubscriptionId('  sub-123  ');

        self::assertSame('sub-123', $id->value);
    }
}