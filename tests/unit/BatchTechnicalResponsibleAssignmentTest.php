<?php

use App\Libraries\BatchTechnicalResponsibleAssignment;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use PHPUnit\Framework\TestCase;

final class BatchTechnicalResponsibleAssignmentTest extends TestCase
{
    public function testInvalidSelectionsNeverStartWriting(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->expects(self::never())->method('transBegin');
        $service = new BatchTechnicalResponsibleAssignment($db);
        foreach ([[], [''], [['nested']], array_fill(0, 501, 'vm')] as $selection) {
            try {
                $service->assign(1, 0, 2, $selection);
                self::fail('Seleção inválida deveria ser recusada.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function testAssignsMissingResponsibleWithoutChangingManagementOrOtherFields(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->method('transBegin')->willReturn(true);
        $db->method('transStatus')->willReturn(true);
        $db->expects(self::once())->method('transCommit')->willReturn(true);
        $db->expects(self::never())->method('transRollback');
        $destination = $this->createMock(BaseResult::class);
        $destination->method('getRowArray')->willReturn(['id' => 2]);
        $updated = $this->createMock(BaseResult::class);
        $updated->method('getResultArray')->willReturn([['vm' => 'vm01']]);
        $db->expects(self::exactly(2))->method('query')->willReturnCallback(
            static function (string $sql, array $binds) use ($destination, $updated) {
                if (str_starts_with($sql, 'SELECT')) {
                    self::assertSame([1, 2], $binds);
                    self::assertStringContainsString('r.is_active = TRUE', $sql);
                    return $destination;
                }
                self::assertSame([2, 1, null, 'vm01'], $binds);
                self::assertStringContainsString("inv.power_state = 'poweredOn'", $sql);
                self::assertStringContainsString('inv.included_in_reports = TRUE', $sql);
                self::assertStringContainsString('MAX(reference_date)', $sql);
                self::assertStringNotContainsString('SET management_unit_id', $sql);
                return $updated;
            },
        );
        self::assertSame(1, (new BatchTechnicalResponsibleAssignment($db))->assign(1, 0, 2, ['vm01', 'vm01']));
    }

    public function testStaleSelectionRollsBackEveryUpdate(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->method('transBegin')->willReturn(true);
        $db->expects(self::never())->method('transCommit');
        $db->expects(self::once())->method('transRollback');
        $destination = $this->createMock(BaseResult::class);
        $destination->method('getRowArray')->willReturn(['id' => 2]);
        $updated = $this->createMock(BaseResult::class);
        $updated->method('getResultArray')->willReturn([['vm' => 'vm01']]);
        $db->method('query')->willReturnOnConsecutiveCalls($destination, $updated);
        $this->expectException(InvalidArgumentException::class);
        (new BatchTechnicalResponsibleAssignment($db))->assign(1, 3, 2, ['vm01', 'vm02']);
    }

    public function testUnlinkedOrInactiveDestinationIsRejected(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->method('transBegin')->willReturn(true);
        $db->expects(self::never())->method('transCommit');
        $db->expects(self::once())->method('transRollback');
        $destination = $this->createMock(BaseResult::class);
        $destination->method('getRowArray')->willReturn(null);
        $db->expects(self::once())->method('query')->willReturn($destination);
        $this->expectException(InvalidArgumentException::class);
        (new BatchTechnicalResponsibleAssignment($db))->assign(1, 0, 2, ['vm01']);
    }
}
