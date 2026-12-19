<?php

namespace App\Controller;

use App\Entity\Note;
use App\Repository\ControleRepository;
use App\Repository\EtudiantRepository;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class NoteController extends AbstractController
{
    #[Route('/notes', name: 'app_note', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ControleRepository $controleRepository,
        EtudiantRepository $etudiantRepository,
        NoteRepository $noteRepository
    ): Response {
        $controleId = $request->query->getInt('controle');
        $controle   = $controleId > 0 ? $controleRepository->find($controleId) : null;

        $etudiants = [];
        $existantes = [];   // [etudiant_id => Note]
        $valeurs    = [];   // [etudiant_id => float] (notes déjà en base)
        $saisies    = [];   // ce que l'utilisateur a tapé (si erreur)
        $erreurs    = [];

        if ($controle) {
            $classe    = $controle->getModule()->getClasse();
            $etudiants = $etudiantRepository->findBy(['classe' => $classe], ['nom' => 'ASC', 'prenom' => 'ASC']);

            foreach ($noteRepository->findBy(['controle' => $controle]) as $n) {
                $existantes[$n->getEtudiant()->getId()] = $n;
                $valeurs[$n->getEtudiant()->getId()]    = $n->getNote();
            }

            // ---------- Enregistrement ----------
            if ($request->isMethod('POST')) {
                $saisies      = $request->request->all('notes');
                $aEnregistrer = [];

                foreach ($etudiants as $etudiant) {
                    $brut = trim((string) ($saisies[$etudiant->getId()] ?? ''));
                    if ($brut === '') {
                        continue;   // champ vide = pas de note
                    }

                    $val   = str_replace(',', '.', $brut);
                    $label = $etudiant->getNom() . ' ' . $etudiant->getPrenom();

                    if (!is_numeric($val)) {
                        $erreurs[] = "$label : la note doit être un nombre.";
                    } elseif ((float) $val < 0 || (float) $val > 20) {
                        $erreurs[] = "$label : la note doit être comprise entre 0 et 20.";
                    } elseif (abs((float) $val * 4 - round((float) $val * 4)) > 1e-9) {
                        $erreurs[] = "$label : la note doit être un multiple de 0,25.";
                    } else {
                        $aEnregistrer[$etudiant->getId()] = [$etudiant, (float) $val];
                    }
                }

                // On n'enregistre rien s'il y a au moins une erreur
                if (!$erreurs) {
                    foreach ($aEnregistrer as $etudiantId => [$etudiant, $valeur]) {
                        if (isset($existantes[$etudiantId])) {
                            $existantes[$etudiantId]->setNote($valeur);      // mise à jour
                        } else {
                            $note = new Note();                               // création
                            $note->setEtudiant($etudiant);
                            $note->setControle($controle);
                            $note->setNote($valeur);
                            $em->persist($note);
                        }
                    }
                    $em->flush();

                    $this->addFlash('success', 'Notes enregistrées avec succès.');
                    return $this->redirectToRoute('app_note', ['controle' => $controle->getId()]);
                }
            }
        }

        return $this->render('note/index.html.twig', [
            'controles' => $controleRepository->findAll(),
            'controle'  => $controle,
            'etudiants' => $etudiants,
            'valeurs'   => $valeurs,
            'saisies'   => $saisies,
            'erreurs'   => $erreurs,
        ]);
    }
}
