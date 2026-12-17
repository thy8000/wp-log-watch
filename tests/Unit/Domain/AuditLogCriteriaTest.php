<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ThunayAuditTrailMonitor\Domain\Exceptions\InvalidAuditLogException;
use ThunayAuditTrailMonitor\Domain\Queries\AuditLogCriteria;
use ThunayAuditTrailMonitor\Domain\ValueObjects\EventType;
use ThunayAuditTrailMonitor\Domain\ValueObjects\ResourceType;

final class AuditLogCriteriaTest extends TestCase
{
    public function testRejectsNonAllowlistedOrderBy(): void
    {
        $this->expectException(InvalidAuditLogException::class);

        new AuditLogCriteria(orderBy: 'created_at; DROP TABLE wp_users');
    }

    public function testRejectsInvalidOrderDirection(): void
    {
        $this->expectException(InvalidAuditLogException::class);

        new AuditLogCriteria(order: 'SIDEWAYS');
    }

    public function testRejectsSearchLongerThan255Characters(): void
    {
        $this->expectException(InvalidAuditLogException::class);

        new AuditLogCriteria(search: str_repeat('a', 256));
    }

    public function testRejectsPerPageAboveMaximum(): void
    {
        $this->expectException(InvalidAuditLogException::class);

        new AuditLogCriteria(perPage: 101);
    }

    public function testRejectsNonPositiveIdentifiers(): void
    {
        $this->expectException(InvalidAuditLogException::class);

        new AuditLogCriteria(actorId: 0);
    }

    public function testNormalizesOrderDirectionAndOffset(): void
    {
        $criteria = new AuditLogCriteria(
            eventType: EventType::fromString(EventType::USER_LOGIN),
            resourceType: ResourceType::fromString(ResourceType::USER),
            search: 'admin',
            page: 3,
            perPage: 25,
            orderBy: 'id',
            order: 'asc',
        );

        self::assertSame('ASC', $criteria->orderDirection());
        self::assertSame(50, $criteria->offset());
        self::assertTrue($criteria->hasFilters());
    }
}
