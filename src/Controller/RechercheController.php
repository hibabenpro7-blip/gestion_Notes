<?php

namespace App\Controller;

use App\Entity\Etudiant;
use App\Entity\Module;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RechercheController extends AbstractController
{
    #[Route('/recherche', name: 'app_recherche', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $q = trim((string) $request->query->get('q'));
        $etudiants = [];
        $modules = [];
        $profs = [];

        if ($q !== '') {
            $motif = '%' . $q . '%';

            // Étudiants : nom, prénom, ou "prénom nom"
            $etudiants = $em->getRepository(Etudiant::class)->createQueryBuilder('e')
                ->where("e.nom LIKE :q OR e.prenom LIKE :q OR CONCAT(e.prenom, ' ', e.nom) LIKE :q OR CONCAT(e.nom, ' ', e.prenom) LIKE :q")
                ->setParameter('q', $motif)
                ->orderBy('e.nom', 'ASC')
                ->setMaxResults(50)
                ->getQuery()
                ->getResult();

            // Matières : nom du module ou nom de la classe
            $modules = $em->getRepository(Module::class)->createQueryBuilder('m')
                ->join('m.classe', 'c')
                ->where('m.nom LIKE :q OR c.nom LIKE :q')
                ->setParameter('q', $motif)
                ->orderBy('m.nom', 'ASC')
                ->setMaxResults(50)
                ->getQuery()
                ->getResult();

            // Profs : email, avec les modules qu'ils enseignent
            $comptes = $em->getRepository(User::class)->createQueryBuilder('u')
                ->where('u.email LIKE :q')
                ->setParameter('q', $motif)
                ->orderBy('u.email', 'ASC')
                ->getQuery()
                ->getResult();

            foreach ($comptes as $compte) {
                if (in_array('ROLE_PROF', $compte->getRoles(), true)) {
                    $profs[] = [
                        'prof'    => $compte,
                        'modules' => $em->getRepository(Module::class)->findBy(['prof' => $compte]),
                    ];
                }
            }
        }

        return $this->render('recherche/index.html.twig', [
            'q'         => $q,
            'etudiants' => $etudiants,
            'modules'   => $modules,
            'profs'     => $profs,
        ]);
    }
}