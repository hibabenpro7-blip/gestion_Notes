<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class CompteController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_compte', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $erreurs = [];

        if ($request->isMethod('POST')) {
            $actuel    = (string) $request->request->get('actuel');
            $nouveau   = (string) $request->request->get('nouveau');
            $confirmer = (string) $request->request->get('confirmer');

            if (!$hasher->isPasswordValid($user, $actuel)) {
                $erreurs[] = "Le mot de passe actuel est incorrect.";
            }
            if (strlen($nouveau) < 8) {
                $erreurs[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
            }
            if ($nouveau !== $confirmer) {
                $erreurs[] = "La confirmation ne correspond pas au nouveau mot de passe.";
            }
            if ($nouveau === $actuel) {
                $erreurs[] = "Le nouveau mot de passe doit être différent de l'ancien.";
            }

            if (!$erreurs) {
                $user->setPassword($hasher->hashPassword($user, $nouveau));
                $user->setDoitChangerMotDePasse(false);
                $em->flush();
                $this->addFlash('success', 'Votre mot de passe a été modifié.');

                return $this->redirectToRoute('app_compte');
            }
        }

        return $this->render('compte/index.html.twig', [
            'user'    => $user,
            'erreurs' => $erreurs,
        ]);
    }
}