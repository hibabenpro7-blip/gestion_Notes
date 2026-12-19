<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Etudiant;
use App\Form\ClasseType;
use App\Form\EtudiantType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ClasseController extends AbstractController
{
    #[Route('/classes', name: 'app_classes')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $classeForm = $this->createForm(ClasseType::class, new Classe());
        $etudiantForm = $this->createForm(EtudiantType::class, new Etudiant());

        $classeForm->handleRequest($request);
        if ($classeForm->isSubmitted() && $classeForm->isValid()) {
            $em->persist($classeForm->getData());
            $em->flush();
            $this->addFlash('success', 'Classe ajoutée avec succès.');

            return $this->redirectToRoute('app_classes');
        }

        $etudiantForm->handleRequest($request);
        if ($etudiantForm->isSubmitted() && $etudiantForm->isValid()) {
            $em->persist($etudiantForm->getData());
            $em->flush();
            $this->addFlash('success', 'Étudiant inscrit avec succès.');

            return $this->redirectToRoute('app_classes');
        }

        return $this->render('classe/index.html.twig', [
            'classeForm' => $classeForm,
            'etudiantForm' => $etudiantForm,
            'classes' => $em->getRepository(Classe::class)->findBy([], ['nom' => 'ASC']),
            'etudiants' => $em->getRepository(Etudiant::class)->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }
}