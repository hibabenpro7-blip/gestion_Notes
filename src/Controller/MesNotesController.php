<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\NoteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MesNotesController extends AbstractController
{
    #[Route('/mes-notes', name: 'app_mes_notes')]
    public function index(NoteRepository $noteRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $etudiant = $user->getEtudiant();

        $notes = $etudiant ? $noteRepository->findBy(['etudiant' => $etudiant]) : [];

        return $this->render('mes_notes/index.html.twig', [
            'etudiant' => $etudiant,
            'notes' => $notes,
        ]);
    }
}