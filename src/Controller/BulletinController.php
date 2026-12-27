<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\EtudiantRepository;
use App\Service\BulletinCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BulletinController extends AbstractController
{
    #[Route('/bulletin', name: 'app_bulletin')]
    public function index(Request $request, EtudiantRepository $etudiantRepository, BulletinCalculator $calculator): Response
    {
        $estEtudiant = $this->isGranted('ROLE_ETUDIANT') && !$this->isGranted('ROLE_PROF');
        $resultat = ['lignes' => [], 'moyenneGenerale' => null, 'decision' => null];

        if ($estEtudiant) {
            // L'étudiant ne voit que son propre bulletin
            /** @var User $user */
            $user = $this->getUser();
            $etudiants = [];
            $etudiant = $user->getEtudiant();
        } else {
            // Prof et admin : choix de n'importe quel étudiant
            $etudiants = $etudiantRepository->findBy([], ['nom' => 'ASC']);
            $etudiant = null;
            $id = $request->query->getInt('etudiant');
            if ($id > 0) {
                $etudiant = $etudiantRepository->find($id);
            }
        }

        if ($etudiant !== null) {
            $resultat = $calculator->calculer($etudiant);
        }

        return $this->render('bulletin/index.html.twig', [
            'estEtudiant' => $estEtudiant,
            'etudiants' => $etudiants,
            'etudiant' => $etudiant,
            'lignes' => $resultat['lignes'],
            'moyenneGenerale' => $resultat['moyenneGenerale'],
            'decision' => $resultat['decision'],
        ]);
    }
}