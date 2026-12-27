<?php

namespace App\Service;

use App\Entity\Etudiant;
use App\Entity\Note;
use App\Repository\NoteRepository;

class BulletinCalculator
{
    public const SEUIL_ADMISSION = 10.0;

    // Dans la note d'un module : le contrôle continu compte 25 %, l'examen final 75 %
    public const POIDS_CC = 25;
    public const POIDS_EXAMEN = 75;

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

    /**
     * Moyenne d'un module à partir du contrôle continu et de l'examen final.
     * Chaque argument est une paire [Controle, ?Note] (ou null si le module n'a pas ce contrôle).
     *
     * - présent aux deux : 25 % CC + 75 % examen
     * - absent non justifié au CC : l'examen compte pour 100 %
     * - note manquante ou absence justifiée (en attente de rattrapage) : null
     */
    public function moyenneModule(?array $cc, ?array $examen): ?float
    {
        // Module sans contrôle : rien à calculer
        if ($cc === null && $examen === null) {
            return null;
        }

        // L'examen doit avoir une note
        if ($examen === null) {
            return null;
        }
        $noteExamen = $examen[1];
        if ($noteExamen === null
            || $noteExamen->getStatut() !== Note::STATUT_PRESENT
            || $noteExamen->getNote() === null) {
            return null;
        }
        $paireExamen = [$noteExamen->getNote(), self::POIDS_EXAMEN];

        // Module sans contrôle continu : l'examen compte pour 100 %
        if ($cc === null) {
            return $this->moyennePonderee([$paireExamen]);
        }

        $noteCc = $cc[1];
        if ($noteCc === null) {
            return null; // CC pas encore saisi
        }

        if ($noteCc->getStatut() === Note::STATUT_ABSENT_NON_JUSTIFIE) {
            return $this->moyennePonderee([$paireExamen]); // examen à 100 %
        }

        if ($noteCc->getStatut() === Note::STATUT_PRESENT && $noteCc->getNote() !== null) {
            return $this->moyennePonderee([
                [$noteCc->getNote(), self::POIDS_CC],
                $paireExamen,
            ]);
        }

        return null; // absent justifié : en attente du rattrapage
    }

    public function calculer(Etudiant $etudiant): array
    {
        $lignes = [];
        $pairesModules = [];
        $enAttente = false;

        foreach ($etudiant->getClasse()->getModules() as $module) {
            $details = [];
            $cc = null;
            $examen = null;

            foreach ($module->getControles() as $controle) {
                $note = $this->noteRepository->findOneBy([
                    'etudiant' => $etudiant,
                    'controle' => $controle,
                ]);

                $details[] = [
                    'controle' => $controle,
                    'note'     => $note?->getNote(),
                    'statut'   => $note?->getStatut(),
                ];

                if ($controle->getType() === 'examen') {
                    $examen = [$controle, $note];
                } else {
                    $cc = [$controle, $note];
                }
            }

            $moyenne = $this->moyenneModule($cc, $examen);
            $moduleVide = ($cc === null && $examen === null);

            $lignes[] = [
                'module'    => $module,
                'details'   => $details,
                'moyenne'   => $moyenne,
                'enAttente' => $moyenne === null && !$moduleVide,
            ];

            if ($moyenne !== null) {
                // Moyenne générale pondérée par le coefficient du module
                $pairesModules[] = [$moyenne, $module->getCoefficient()];
            } elseif (!$moduleVide) {
                $enAttente = true;
            }
        }

        // Pas de moyenne générale ni de décision tant qu'un module est en attente
        $generale = $enAttente ? null : $this->moyennePonderee($pairesModules);

        return [
            'lignes'          => $lignes,
            'moyenneGenerale' => $generale,
            'decision'        => $this->decision($generale),
        ];
    }
}