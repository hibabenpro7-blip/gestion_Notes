<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Etudiant;
use App\Entity\Note;
use App\Entity\User;
use App\Form\ClasseType;
use App\Form\EtudiantType;
use App\Service\CreateurDeComptes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ClasseController extends AbstractController
{
    #[Route('/classes', name: 'app_classes')]
    public function index(Request $request, EntityManagerInterface $em, CreateurDeComptes $createur): Response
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
            $etudiant = $etudiantForm->getData();
            $em->persist($etudiant);

            // Création automatique du compte de connexion de l'étudiant
            [$compte, $motDePasse] = $createur->creerPourEtudiant($etudiant);
            $em->flush();

            $this->addFlash('success', sprintf(
                'Étudiant inscrit. Compte créé : %s, mot de passe provisoire : %s (à transmettre à l\'étudiant, affiché une seule fois ; il devra le changer à sa première connexion).',
                $compte->getEmail(),
                $motDePasse
            ));

            return $this->redirectToRoute('app_classes');
        }

        // Email du compte de chaque étudiant (affiché pour l'admin)
        $comptes = [];
        foreach ($em->getRepository(User::class)->findAll() as $compte) {
            if ($compte->getEtudiant()) {
                $comptes[$compte->getEtudiant()->getId()] = $compte->getUserIdentifier();
            }
        }

        return $this->render('classe/index.html.twig', [
            'comptes' => $comptes,
            'classeForm' => $classeForm,
            'etudiantForm' => $etudiantForm,
            'classes' => $em->getRepository(Classe::class)->findBy([], ['nom' => 'ASC']),
            'etudiants' => $em->getRepository(Etudiant::class)->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }

    #[Route('/classes/{id}/modifier', name: 'app_classe_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Classe $classe, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ClasseType::class, $classe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Classe modifiée avec succès.');

            return $this->redirectToRoute('app_classes');
        }

        return $this->render('classe/edit.html.twig', [
            'titre' => 'Modifier la classe ' . $classe->getNom(),
            'form' => $form,
        ]);
    }

    #[Route('/classes/{id}/supprimer', name: 'app_classe_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Classe $classe, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_classe_' . $classe->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action refusée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_classes');
        }

        $nbEtudiants = $classe->getEtudiants()->count();
        $nbModules = $classe->getModules()->count();
        if ($nbEtudiants > 0 || $nbModules > 0) {
            $this->addFlash('error', sprintf(
                'Impossible de supprimer la classe %s : elle contient %d étudiant(s) et %d module(s).',
                $classe->getNom(),
                $nbEtudiants,
                $nbModules
            ));

            return $this->redirectToRoute('app_classes');
        }

        $em->remove($classe);
        $em->flush();
        $this->addFlash('success', 'Classe supprimée.');

        return $this->redirectToRoute('app_classes');
    }

    #[Route('/etudiants/{id}/modifier', name: 'app_etudiant_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editEtudiant(Etudiant $etudiant, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(EtudiantType::class, $etudiant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Étudiant modifié avec succès.');

            return $this->redirectToRoute('app_classes');
        }

        return $this->render('classe/edit.html.twig', [
            'titre' => 'Modifier l\'étudiant ' . $etudiant->getPrenom() . ' ' . $etudiant->getNom(),
            'form' => $form,
        ]);
    }

    #[Route('/etudiants/{id}/supprimer', name: 'app_etudiant_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteEtudiant(Etudiant $etudiant, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_etudiant_' . $etudiant->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action refusée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_classes');
        }

        $nom = $etudiant->getPrenom() . ' ' . $etudiant->getNom();

        // 1) ses notes
        foreach ($em->getRepository(Note::class)->findBy(['etudiant' => $etudiant]) as $note) {
            $em->remove($note);
        }

        // 2) son compte de connexion
        $compte = $em->getRepository(User::class)->findOneBy(['etudiant' => $etudiant]);
        if ($compte) {
            $em->remove($compte);
        }

        // 3) l'étudiant lui-même
        $em->remove($etudiant);
        $em->flush();

        $this->addFlash('success', 'Étudiant ' . $nom . ' supprimé, avec ses notes et son compte.');

        return $this->redirectToRoute('app_classes');
    }
}