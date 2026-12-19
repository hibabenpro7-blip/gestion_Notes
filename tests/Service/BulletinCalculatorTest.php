<?php

namespace App\Tests\Service;

use App\Repository\NoteRepository;
use App\Service\BulletinCalculator;
use PHPUnit\Framework\TestCase;

class BulletinCalculatorTest extends TestCase
{
    private function calculator(): BulletinCalculator
    {
        return new BulletinCalculator($this->createStub(NoteRepository::class));
    }

    public function testMoyennePondereeSimple(): void
    {
        // (12x1 + 15x2) / 3 = 14
        $this->assertEqualsWithDelta(14.0, $this->calculator()->moyennePonderee([[12, 1], [15, 2]]), 0.001);
    }

    public function testMoyenneGenerale(): void
    {
        // (14x3 + 8x2) / 5 = 11.6
        $this->assertEqualsWithDelta(11.6, $this->calculator()->moyennePonderee([[14, 3], [8, 2]]), 0.001);
    }

    public function testListeVide(): void
    {
        $this->assertNull($this->calculator()->moyennePonderee([]));
    }

    public function testDecision(): void
    {
        $c = $this->calculator();
        $this->assertSame('Admis', $c->decision(11.6));
        $this->assertSame('Admis', $c->decision(10.0));
        $this->assertSame('Rattrapage', $c->decision(9.99));
        $this->assertNull($c->decision(null));
    }
}