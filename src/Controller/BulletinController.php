<?php

namespace App\Controller;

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
        $etudiants = $etudiantRepository->findBy([], ['nom' => 'ASC']);
        $etudiant = null;
        $resultat = ['lignes' => [], 'moyenneGenerale' => null, 'decision' => null];

        $id = $request->query->getInt('etudiant');
        if ($id > 0) {
            $etudiant = $etudiantRepository->find($id);
            if ($etudiant !== null) {
                $resultat = $calculator->calculer($etudiant);
            }
        }

        return $this->render('bulletin/index.html.twig', [
            'etudiants' => $etudiants,
            'etudiant' => $etudiant,
            'lignes' => $resultat['lignes'],
            'moyenneGenerale' => $resultat['moyenneGenerale'],
            'decision' => $resultat['decision'],
        ]);
    }
}