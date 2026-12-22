<?php

namespace App\DataFixtures;

use App\Entity\Etudiant;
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
        // Les comptes étudiants sont créés après les étudiants
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $this->creer($manager, 'admin@emsi.ma', 'admin123', ['ROLE_ADMIN']);
        $this->creer($manager, 'prof@emsi.ma', 'prof123', ['ROLE_PROF']);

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