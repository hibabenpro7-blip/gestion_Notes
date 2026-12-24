<?php

namespace App\Controller;

use App\Entity\Note;
use App\Repository\ControleRepository;
use App\Repository\EtudiantRepository;
use App\Repository\ModuleRepository;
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
        NoteRepository $noteRepository,
        ModuleRepository $moduleRepository
    ): Response {
        $estAdmin = $this->isGranted('ROLE_ADMIN');

        // Admin : tous les contrôles. Prof : seulement ceux de ses modules.
        if ($estAdmin) {
            $controles = $controleRepository->findAll();
        } else {
            $modules   = $moduleRepository->findBy(['prof' => $this->getUser()]);
            $controles = $controleRepository->findBy(['module' => $modules]);
        }

        $controleId = $request->query->getInt('controle');
        $controle   = $controleId > 0 ? $controleRepository->find($controleId) : null;

        // Un prof ne peut pas ouvrir le contrôle d'un autre prof
        if ($controle && !in_array($controle, $controles, true)) {
            throw $this->createAccessDeniedException();
        }

        $statutsValides = [
            Note::STATUT_PRESENT,
            Note::STATUT_ABSENT_JUSTIFIE,
            Note::STATUT_ABSENT_NON_JUSTIFIE,
        ];

        $etudiants     = [];
        $existantes    = [];   // [etudiant_id => Note]
        $valeurs       = [];   // [etudiant_id => float] (notes déjà en base)
        $statuts       = [];   // [etudiant_id => statut] (déjà en base)
        $saisies       = [];   // notes tapées (si erreur)
        $saisiesStatut = [];   // statuts choisis (si erreur)
        $erreurs       = [];

        if ($controle) {
            $classe    = $controle->getModule()->getClasse();
            $etudiants = $etudiantRepository->findBy(['classe' => $classe], ['nom' => 'ASC', 'prenom' => 'ASC']);

            foreach ($noteRepository->findBy(['controle' => $controle]) as $n) {
                $existantes[$n->getEtudiant()->getId()] = $n;
                $valeurs[$n->getEtudiant()->getId()]    = $n->getNote();
                $statuts[$n->getEtudiant()->getId()]    = $n->getStatut();
            }

            // ---------- Enregistrement ----------
            if ($request->isMethod('POST')) {
                $saisies       = $request->request->all('notes');
                $saisiesStatut = $request->request->all('statuts');
                $aEnregistrer  = [];

                foreach ($etudiants as $etudiant) {
                    $id     = $etudiant->getId();
                    $statut = $saisiesStatut[$id] ?? Note::STATUT_PRESENT;
                    if (!in_array($statut, $statutsValides, true)) {
                        $statut = Note::STATUT_PRESENT;
                    }

                    // Absent : pas de note
                    if ($statut !== Note::STATUT_PRESENT) {
                        $aEnregistrer[$id] = [$etudiant, null, $statut];
                        continue;
                    }

                    $brut = trim((string) ($saisies[$id] ?? ''));
                    if ($brut === '') {
                        // Champ vide : on ne crée rien, mais on remet "présent sans note" si une ligne existait
                        if (isset($existantes[$id])) {
                            $aEnregistrer[$id] = [$etudiant, null, Note::STATUT_PRESENT];
                        }
                        continue;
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
                        $aEnregistrer[$id] = [$etudiant, (float) $val, Note::STATUT_PRESENT];
                    }
                }

                // On n'enregistre rien s'il y a au moins une erreur
                if (!$erreurs) {
                    foreach ($aEnregistrer as $etudiantId => [$etudiant, $valeur, $statut]) {
                        if (isset($existantes[$etudiantId])) {
                            $existantes[$etudiantId]->setNote($valeur)->setStatut($statut);   // mise à jour
                        } else {
                            $note = new Note();                                                // création
                            $note->setEtudiant($etudiant);
                            $note->setControle($controle);
                            $note->setNote($valeur);
                            $note->setStatut($statut);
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
            'controles'     => $controles,
            'controle'      => $controle,
            'etudiants'     => $etudiants,
            'valeurs'       => $valeurs,
            'statuts'       => $statuts,
            'saisies'       => $saisies,
            'saisiesStatut' => $saisiesStatut,
            'erreurs'       => $erreurs,
        ]);
    }
}