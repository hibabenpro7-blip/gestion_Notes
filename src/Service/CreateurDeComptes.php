<?php

namespace App\Service;

use App\Entity\Etudiant;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Crée les comptes de connexion avec un mot de passe provisoire aléatoire.
 */
class CreateurDeComptes
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher
    ) {
    }

    /** Mot de passe aléatoire de 12 caractères (sans caractères ambigus : 0, O, 1, l, I). */
    public function genererMotDePasse(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $motDePasse = '';
        for ($i = 0; $i < 12; $i++) {
            $motDePasse .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $motDePasse;
    }

    /** Email prenom.nom@emsi-edu.ma, avec un numéro si l'email existe déjà. */
    public function emailPourEtudiant(Etudiant $etudiant): string
    {
        $slugger = new AsciiSlugger();
        $prenom = $slugger->slug((string) $etudiant->getPrenom())->lower()->toString();
        $nom = $slugger->slug((string) $etudiant->getNom())->lower()->toString();

        $base = $prenom . '.' . $nom;
        $email = $base . '@emsi-edu.ma';
        $i = 2;
        while ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) {
            $email = $base . $i . '@emsi-edu.ma';
            $i++;
        }

        return $email;
    }

    /**
     * Crée le compte d'un étudiant.
     *
     * @return array{0: User, 1: string} le compte et son mot de passe provisoire (en clair, à afficher une seule fois)
     */
    public function creerPourEtudiant(Etudiant $etudiant): array
    {
        $motDePasse = $this->genererMotDePasse();

        $user = new User();
        $user->setEmail($this->emailPourEtudiant($etudiant));
        $user->setRoles(['ROLE_ETUDIANT']);
        $user->setEtudiant($etudiant);
        $user->setPassword($this->hasher->hashPassword($user, $motDePasse));
        $user->setDoitChangerMotDePasse(true);
        $this->em->persist($user);

        return [$user, $motDePasse];
    }
}