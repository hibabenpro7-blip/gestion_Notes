<?php

namespace App\Tests\Service;

use App\Entity\Controle;
use App\Entity\Note;
use App\Repository\NoteRepository;
use App\Service\BulletinCalculator;
use PHPUnit\Framework\TestCase;

class BulletinCalculatorTest extends TestCase
{
    private function calculator(): BulletinCalculator
    {
        return new BulletinCalculator($this->createStub(NoteRepository::class));
    }

    /** Fabrique une paire [Controle, Note] pour les tests. */
    private function paire(string $type, ?float $valeur, string $statut = Note::STATUT_PRESENT): array
    {
        $controle = new Controle();
        $controle->setTitre($type)->setType($type)->setCoefficient(1);

        $note = new Note();
        $note->setControle($controle)->setNote($valeur)->setStatut($statut);

        return [$controle, $note];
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

    public function testModuleCcVingtCinqExamenSoixanteQuinze(): void
    {
        // 0,25 x 14 + 0,75 x 8 = 9,5
        $moyenne = $this->calculator()->moyenneModule(
            $this->paire('cc', 14),
            $this->paire('examen', 8)
        );
        $this->assertEqualsWithDelta(9.5, $moyenne, 0.001);
    }

    public function testAbsentNonJustifieAuCcExamenCompteCentPourCent(): void
    {
        $moyenne = $this->calculator()->moyenneModule(
            $this->paire('cc', null, Note::STATUT_ABSENT_NON_JUSTIFIE),
            $this->paire('examen', 12)
        );
        $this->assertEqualsWithDelta(12.0, $moyenne, 0.001);
    }

    public function testAbsentJustifieAuCcModuleEnAttente(): void
    {
        $moyenne = $this->calculator()->moyenneModule(
            $this->paire('cc', null, Note::STATUT_ABSENT_JUSTIFIE),
            $this->paire('examen', 12)
        );
        $this->assertNull($moyenne);
    }

    public function testCcNonSaisiModuleEnAttente(): void
    {
        $controleCc = (new Controle())->setTitre('cc')->setType('cc')->setCoefficient(1);

        $moyenne = $this->calculator()->moyenneModule(
            [$controleCc, null],
            $this->paire('examen', 12)
        );
        $this->assertNull($moyenne);
    }

    public function testExamenManquantModuleEnAttente(): void
    {
        $moyenne = $this->calculator()->moyenneModule(
            $this->paire('cc', 14),
            $this->paire('examen', null)
        );
        $this->assertNull($moyenne);
    }

    public function testModuleSansControleContinuExamenCompteCentPourCent(): void
    {
        $moyenne = $this->calculator()->moyenneModule(null, $this->paire('examen', 12));
        $this->assertEqualsWithDelta(12.0, $moyenne, 0.001);
    }
}