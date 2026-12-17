<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Tests\Unit\Application;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ThunayAuditTrailMonitor\Application\DTOs\ExportAuditLogsInput;
use ThunayAuditTrailMonitor\Application\UseCases\ExportAuditLogs;
use ThunayAuditTrailMonitor\Domain\Entities\Actor;
use ThunayAuditTrailMonitor\Domain\Entities\AuditLog;
use ThunayAuditTrailMonitor\Domain\Queries\AuditLogCriteria;
use ThunayAuditTrailMonitor\Domain\ValueObjects\EventType;
use ThunayAuditTrailMonitor\Domain\ValueObjects\ResourceType;
use ThunayAuditTrailMonitor\Tests\Fixtures\InMemoryAuditLogRepository;

final class ExportAuditLogsTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function dangerousCharacters(): iterable
    {
        yield 'equals' => ['='];
        yield 'plus' => ['+'];
        yield 'minus' => ['-'];
        yield 'at' => ['@'];
        yield 'newline' => ["\n"];
    }

    #[DataProvider('dangerousCharacters')]
    public function testCsvNeutralizesFormulasInDescription(string $character): void
    {
        $repository = new InMemoryAuditLogRepository();
        $repository->save($this->log($character . 'SUM(A1:A2)'));

        $result = (new ExportAuditLogs($repository))->execute(
            new ExportAuditLogsInput(new AuditLogCriteria())
        );

        self::assertStringContainsString("'" . $character . 'SUM(A1:A2)', $result->content);
    }

    public function testCsvNeutralizesFormulaInUserAgent(): void
    {
        $repository = new InMemoryAuditLogRepository();
        $repository->save($this->log('User logged in.', '=HYPERLINK("https://example.test")'));

        $result = (new ExportAuditLogs($repository))->execute(
            new ExportAuditLogsInput(new AuditLogCriteria())
        );

        self::assertStringContainsString("'=HYPERLINK", $result->content);
        self::assertStringContainsString('User logged in.', $result->content);
    }

    public function testCsvLeavesSafeValuesUntouched(): void
    {
        $repository = new InMemoryAuditLogRepository();
        $repository->save($this->log('User logged in.', 'Mozilla/5.0 (X11; Linux x86_64)'));

        $result = (new ExportAuditLogs($repository))->execute(
            new ExportAuditLogsInput(new AuditLogCriteria())
        );

        self::assertStringContainsString('Mozilla/5.0 (X11; Linux x86_64)', $result->content);
        self::assertStringNotContainsString("'Mozilla", $result->content);
    }

    public function testJsonIsNotAltered(): void
    {
        $repository = new InMemoryAuditLogRepository();
        $repository->save($this->log('=SUM(A1:A2)', '=cmd'));

        $result = (new ExportAuditLogs($repository))->execute(
            new ExportAuditLogsInput(new AuditLogCriteria(), ExportAuditLogsInput::FORMAT_JSON)
        );

        self::assertStringContainsString('"description": "=SUM(A1:A2)"', $result->content);
        self::assertStringContainsString('"user_agent": "=cmd"', $result->content);
    }

    private function log(string $description, string $userAgent = 'Mozilla/5.0'): AuditLog
    {
        return AuditLog::create(
            EventType::fromString(EventType::USER_LOGIN),
            Actor::user(1),
            ResourceType::fromString(ResourceType::USER),
            null,
            $description,
            [],
            '203.0.113.10',
            $userAgent,
            new DateTimeImmutable('2026-01-01 00:00:00')
        );
    }
}
