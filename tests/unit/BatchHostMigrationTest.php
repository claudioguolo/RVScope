<?php

use App\Libraries\BatchHostMigration;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use PHPUnit\Framework\TestCase;

final class BatchHostMigrationTest extends TestCase
{
    private function database(bool $stale = false): BaseConnection
    {
        $db = $this->createMock(BaseConnection::class);
        $db->method('transBegin')->willReturn(true);
        $db->method('transStatus')->willReturn(true);
        $db->expects($stale ? self::never() : self::once())->method('transCommit')->willReturn(true);
        $db->expects($stale ? self::once() : self::never())->method('transRollback');
        $db->method('query')->willReturnCallback(function (string $sql, ?array $binds = null) use ($stale) {
            $result = $this->createMock(BaseResult::class);
            if (str_starts_with($sql, 'SELECT id FROM management_units')) {
                $result->method('getRowArray')->willReturn(['id' => $binds[0]]);
            } elseif (str_contains($sql, 'SELECT r.id')) {
                $result->method('getResultArray')->willReturn([['id' => 20]]);
            } elseif (str_contains($sql, 'MAX(reference_date)')) {
                $result->method('getRowArray')->willReturn(['reference_date' => '2026-11-27']);
            } elseif (str_contains($sql, 'SELECT inv.vm')) {
                $result->method('getResultArray')->willReturn($stale ? [] : [[
                    'vm' => 'vm01', 'management_unit_id' => 1, 'technical_responsible_id' => 10,
                ]]);
            } elseif (str_starts_with($sql, 'INSERT INTO hosts_info')) {
                self::assertSame(['vm01', 2, 20, 1, 10], $binds);
                self::assertStringNotContainsString('"desc"', $sql);
                self::assertStringContainsString('IS NOT DISTINCT FROM', $sql);
                $result->method('getRowArray')->willReturn(['vm' => 'vm01']);
            }
            return $result;
        });
        return $db;
    }

    public function testChangesManagementAndResponsibleInOneTransaction(): void
    {
        self::assertSame(['count' => 1, 'cleared' => 0], (new BatchHostMigration($this->database()))
            ->migrate(1, null, 2, 'assign', 20, ['vm01']));
    }

    public function testStaleSelectionRollsBackInsteadOfPartiallyMigrating(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new BatchHostMigration($this->database(true)))->migrate(1, 10, 2, 'assign', 20, ['vm01']);
    }

    public function testInvalidSelectionsAndNoChangeAreRejectedBeforeWriting(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->expects(self::never())->method('transBegin');
        $service = new BatchHostMigration($db);
        foreach ([[], [''], [['nested']], array_fill(0, 501, 'vm')] as $selection) {
            try {
                $service->migrate(1, null, 2, 'assign', 20, $selection);
                self::fail('Seleção inválida deveria ser recusada.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $service->migrate(1, null, 1, 'preserve', null, ['vm01']);
    }
}
