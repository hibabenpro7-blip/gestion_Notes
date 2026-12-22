<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Etudiant;
use App\Entity\Module;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        // Un étudiant n'a pas de tableau de bord : on l'envoie vers son bulletin
        if ($this->isGranted('ROLE_ETUDIANT')) {
            return $this->redirectToRoute('app_bulletin');
        }

        return $this->render('dashboard/index.html.twig', [
            'nbClasses' => $em->getRepository(Classe::class)->count([]),
            'nbEtudiants' => $em->getRepository(Etudiant::class)->count([]),
            'nbModules' => $em->getRepository(Module::class)->count([]),
        ]);
    }
}