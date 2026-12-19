<?php

namespace App\Service;

use App\Entity\Etudiant;
use App\Repository\NoteRepository;

class BulletinCalculator
{
    public const SEUIL_ADMISSION = 10.0;

    public function __construct(private NoteRepository $noteRepository)
    {
    }

    /**
     * Moyenne pondérée d'une liste de paires [valeur, coefficient].
     * Retourne null s'il n'y a rien à calculer.
     */
    public function moyennePonderee(array $paires): ?float
    {
        $somme = 0.0;
        $total = 0.0;
        foreach ($paires as [$valeur, $coef]) {
            $somme += $valeur * $coef;
            $total += $coef;
        }

        return $total > 0 ? $somme / $total : null;
    }

    public function decision(?float $moyenne): ?string
    {
        if ($moyenne === null) {
            return null;
        }

        return $moyenne >= self::SEUIL_ADMISSION ? 'Admis' : 'Rattrapage';
    }

    public function calculer(Etudiant $etudiant): array
    {
        $lignes = [];
        $pairesModules = [];

        foreach ($etudiant->getClasse()->getModules() as $module) {
            $details = [];
            $paires = [];

            foreach ($module->getControles() as $controle) {
                $note = $this->noteRepository->findOneBy([
                    'etudiant' => $etudiant,
                    'controle' => $controle,
                ]);
                if ($note === null) {
                    continue;
                }
                $details[] = ['controle' => $controle, 'note' => $note->getNote()];
                $paires[] = [$note->getNote(), $controle->getCoefficient()];
            }

            $moyenne = $this->moyennePonderee($paires);
            $lignes[] = ['module' => $module, 'details' => $details, 'moyenne' => $moyenne];

            if ($moyenne !== null) {
                $pairesModules[] = [$moyenne, $module->getCoefficient()];
            }
        }

        $generale = $this->moyennePonderee($pairesModules);

        return [
            'lignes' => $lignes,
            'moyenneGenerale' => $generale,
            'decision' => $this->decision($generale),
        ];
    }
}