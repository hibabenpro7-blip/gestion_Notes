<?php

namespace App\DataFixtures;

use App\Entity\Classe;
use App\Entity\Controle;
use App\Entity\Etudiant;
use App\Entity\Module;
use App\Entity\Note;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $modules = [['Programmation PHP', 3], ['Base de données', 3], ['Réseaux', 2], ['Anglais', 1]];

        // Chaque module : 1 contrôle continu (25 %) et 1 examen final (75 %)
       $evaluations = [['Contrôle continu', 1, 'cc'], ['Examen final', 1, 'examen']];

        foreach (['3IIR-G1', '3IIR-G2'] as $nomClasse) {
            $classe = new Classe();
            $classe->setNom($nomClasse);
            $manager->persist($classe);

            $controles = [];
            foreach ($modules as [$nomModule, $coefModule]) {
                $module = new Module();
                $module->setNom($nomModule)->setCoefficient($coefModule)->setClasse($classe);
                $manager->persist($module);

                foreach ($evaluations as [$titre, $coefControle, $type]) {
                    $controle = new Controle();
                    $controle->setTitre($titre)->setCoefficient($coefControle)->setType($type)->setModule($module);
                    $manager->persist($controle);
                    $controles[] = $controle;
                }
            }

            for ($i = 0; $i < 10; $i++) {
                $etudiant = new Etudiant();
                $etudiant->setNom($faker->lastName())->setPrenom($faker->firstName())->setClasse($classe);
                $manager->persist($etudiant);

                foreach ($controles as $controle) {
                    $note = new Note();
                    $note->setEtudiant($etudiant)->setControle($controle);

                    if ($i === 0 && $controle->getType() === 'cc') {
                        // Le premier étudiant de chaque classe est absent (non justifié) aux contrôles continus
                        $note->setNote(null)->setStatut(Note::STATUT_ABSENT_NON_JUSTIFIE);
                    } else {
                        // note entre 4 et 19, par pas de 0,25 (comme demandé dans le cahier)
                        $valeur = round($faker->randomFloat(2, 4, 19) * 4) / 4;
                        $note->setNote($valeur)->setStatut(Note::STATUT_PRESENT);
                    }
                    $manager->persist($note);
                }
            }
        }

        $manager->flush();
    }
}