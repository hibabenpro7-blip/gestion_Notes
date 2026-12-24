<?php

namespace App\DataFixtures;

use App\Entity\Etudiant;
use App\Entity\Module;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function getDependencies(): array
    {
        // Les comptes sont créés après les étudiants et les modules
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $this->creer($manager, 'admin@emsi.ma', 'admin123', ['ROLE_ADMIN']);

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
                $profs[$email] = $this->creer($manager, $email, 'prof123', ['ROLE_PROF']);
            }
            $module->setProf($profs[$email]);
        }

        // Un compte pour chaque étudiant
        $etudiants = $manager->getRepository(Etudiant::class)->findBy([], ['id' => 'ASC']);
        foreach ($etudiants as $i => $etudiant) {
            $user = $this->creer($manager, 'etudiant' . ($i + 1) . '@emsi.ma', 'etudiant123', ['ROLE_ETUDIANT']);
            $user->setEtudiant($etudiant);
        }

        $manager->flush();
    }

    private function creer(ObjectManager $manager, string $email, string $motDePasse, array $roles): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, $motDePasse));
        $manager->persist($user);

        return $user;
    }
}