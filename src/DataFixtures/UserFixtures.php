<?php

namespace App\DataFixtures;

use App\Entity\Etudiant;
use App\Entity\Module;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

class UserFixtures extends Fixture implements DependentFixtureInterface
{
    /** Mots de passe provisoires notés pour le fichier var/comptes-demo.txt */
    private array $comptes = [];

    public function __construct(
        private UserPasswordHasherInterface $hasher,
        #[Autowire('%kernel.project_dir%')] private string $projectDir
    ) {
    }

    public function getDependencies(): array
    {
        // Les comptes sont créés après les étudiants et les modules
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // Administrateurs
        $this->creer($manager, 'admin@emsi.ma', 'Admin', ['ROLE_ADMIN']);
        $this->creer($manager, 'a.alami@emsi.ma', 'Admin', ['ROLE_ADMIN']);
        $this->creer($manager, 'r.berrada@emsi.ma', 'Admin', ['ROLE_ADMIN']);

        // Prof de chaque module : classe => [matière => email du prof]
        $affectations = [
            '3IIR-G1' => [
                'Programmation PHP' => 'k.benali@emsi.ma',
                'Base de données'   => 's.idrissi@emsi.ma',
                'Réseaux'           => 'y.alaoui@emsi.ma',
                'Anglais'           => 'n.tazi@emsi.ma',
            ],
            '3IIR-G2' => [
                'Programmation PHP' => 'o.fassi@emsi.ma',
                'Base de données'   => 'h.berrada@emsi.ma',
                'Réseaux'           => 'm.lahlou@emsi.ma',
                'Anglais'           => 'i.chraibi@emsi.ma',
            ],
        ];

        $profs = [];
        foreach ($manager->getRepository(Module::class)->findAll() as $module) {
            $email = $affectations[$module->getClasse()->getNom()][$module->getNom()] ?? null;
            if ($email === null) {
                continue;
            }
            // Un prof peut enseigner plusieurs modules : on ne crée son compte qu'une fois
            if (!isset($profs[$email])) {
                $profs[$email] = $this->creer($manager, $email, 'Prof', ['ROLE_PROF']);
            }
            $module->setProf($profs[$email]);
        }

        // Un compte pour chaque étudiant, avec un email construit à partir de son nom
        $utilises = [];
        $etudiants = $manager->getRepository(Etudiant::class)->findBy([], ['id' => 'ASC']);
        foreach ($etudiants as $etudiant) {
            $email = $this->emailEtudiant($etudiant, $utilises);
            $user = $this->creer($manager, $email, 'Étudiant', ['ROLE_ETUDIANT']);
            $user->setEtudiant($etudiant);
        }

        $manager->flush();

        $this->ecrireFichierComptes();
    }

    /** prenom.nom@emsi-edu.ma, sans accents ni espaces, avec un numéro en cas de doublon. */
    private function emailEtudiant(Etudiant $etudiant, array &$utilises): string
    {
        $slugger = new AsciiSlugger();
        $prenom = $slugger->slug((string) $etudiant->getPrenom())->lower()->toString();
        $nom = $slugger->slug((string) $etudiant->getNom())->lower()->toString();

        $base = $prenom . '.' . $nom;
        $email = $base . '@emsi-edu.ma';
        $i = 2;
        while (isset($utilises[$email])) {
            $email = $base . $i . '@emsi-edu.ma';
            $i++;
        }
        $utilises[$email] = true;

        return $email;
    }

    /** Mot de passe aléatoire de 12 caractères (sans caractères ambigus : 0, O, 1, l, I). */
    private function genererMotDePasse(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $motDePasse = '';
        for ($i = 0; $i < 12; $i++) {
            $motDePasse .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $motDePasse;
    }

    private function creer(ObjectManager $manager, string $email, string $profil, array $roles): User
    {
        $motDePasse = $this->genererMotDePasse();

        $user = new User();
        $user->setEmail($email);
        $user->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, $motDePasse));
        // Mot de passe provisoire : à remplacer à la première connexion
        $user->setDoitChangerMotDePasse(true);
        $manager->persist($user);

        $this->comptes[] = [$profil, $email, $motDePasse];

        return $user;
    }

    private function ecrireFichierComptes(): void
    {
        $lignes = [
            'COMPTES DE DEMONSTRATION',
            'Mots de passe provisoires : chacun doit etre change a la premiere connexion.',
            'Ce fichier est regenere a chaque rechargement des fixtures.',
            '',
        ];
        foreach ($this->comptes as [$profil, $email, $motDePasse]) {
            $lignes[] = sprintf('%-9s | %-36s | %s', $profil, $email, $motDePasse);
        }

        file_put_contents($this->projectDir . '/var/comptes-demo.txt', implode(PHP_EOL, $lignes) . PHP_EOL);
    }
}