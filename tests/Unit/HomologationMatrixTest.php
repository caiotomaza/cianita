<?php

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\HomologationMatrix;

class HomologationMatrixTest extends TestCase
{
    public function test_actual_matrix_preserves_every_id_priority_and_blocker(): void
    {
        $root = dirname(__DIR__, 2).'/docs/';
        $expected = HomologationMatrix::expected(file_get_contents($root.'ESCOPO_E_REQUISITOS.md'), file_get_contents($root.'BASELINE_ERS_001.md'));
        $result = HomologationMatrix::inspect(file_get_contents($root.'MATRIZ_HOMOLOGACAO_ERS.md'), $expected);
        $this->assertSame(97, $result['count']);
        foreach (['RF-05', 'RF-13', 'RNF-07', 'CX-RF-12', 'T07', 'D05', 'D06'] as $id) {
            $this->assertContains($id, $result['blocking']);
        }
        $this->assertSame(4, $result['states']['DECIDIDA']);
        $this->assertSame(['WEB' => 6, 'MOBILE' => 6], HomologationMatrix::inspectProductGates(file_get_contents($root.'MATRIZ_HOMOLOGACAO_ERS.md')));
    }

    private static function sample(): string
    {
        return "**Resultado: BLOQUEADA.**\n| RF-01 | P0 | PARCIAL | Teste existente | Lacuna real |\n| D01 | — | PROPOSTA | ADR | Decisão pendente |\n";
    }

    public function test_partial_lab_evidence_does_not_remove_decision_gate(): void
    {
        $result = HomologationMatrix::inspect(str_replace('PARCIAL', 'VERIFICADO-LAB', self::sample()), ['RF-01' => 'P0', 'D01' => '—']);
        $this->assertSame(['D01'], $result['blocking']);
    }

    public function test_decision_does_not_approve_implementation(): void
    {
        $result = HomologationMatrix::inspect(str_replace('PROPOSTA', 'DECIDIDA', self::sample()), ['RF-01' => 'P0', 'D01' => '—']);
        $this->assertSame(['RF-01'], $result['blocking']);
    }

    public function test_mobile_gate_cannot_become_web_gate(): void
    {
        $matrix = file_get_contents(dirname(__DIR__, 2).'/docs/MATRIZ_HOMOLOGACAO_ERS.md');
        $this->expectException(InvalidArgumentException::class);
        HomologationMatrix::inspectProductGates(str_replace('RP-07 | MOBILE', 'RP-07 | WEB', $matrix));
    }

    public static function invalidMatrices(): array
    {
        return [
            'missing' => [str_replace('| RF-01 | P0 | PARCIAL | Teste existente | Lacuna real |', '', self::sample())],
            'duplicate' => [self::sample()."| RF-01 | P0 | PARCIAL | Teste | Lacuna |\n"],
            'priority' => [str_replace('P0', 'P2', self::sample())],
            'defer-critical' => [str_replace('PARCIAL', 'DIFERIDO', self::sample())],
            'approve-decision' => [str_replace('PROPOSTA', 'VERIFICADO-LAB', self::sample())],
            'empty-evidence' => [str_replace('Teste existente', '', self::sample())],
            'claim-green' => [str_replace('BLOQUEADA', 'APROVADA', self::sample())],
            'unknown-id' => [self::sample()."| CX-RF-99 | P1 | POC | Teste | Lacuna |\n"],
        ];
    }

    #[DataProvider('invalidMatrices')]
    public function test_rejects_false_or_incomplete_traceability(string $matrix): void
    {
        $this->expectException(InvalidArgumentException::class);
        HomologationMatrix::inspect($matrix, ['RF-01' => 'P0', 'D01' => '—']);
    }
}
