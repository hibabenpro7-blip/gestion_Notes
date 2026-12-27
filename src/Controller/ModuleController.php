<?php

namespace App\Controller;

use App\Entity\Module;
use App\Entity\Note;
use App\Entity\User;
use App\Repository\ClasseRepository;
use App\Repository\ModuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ModuleController extends AbstractController
{
    /** Les comptes qui ont le rôle prof. */
    private function listerProfs(EntityManagerInterface $em): array
    {
        return array_values(array_filter(
            $em->getRepository(User::class)->findBy([], ['email' => 'ASC']),
            fn (User $u) => in_array('ROLE_PROF', $u->getRoles(), true)
        ));
    }

    private function trouverProf(EntityManagerInterface $em, int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }
        $user = $em->getRepository(User::class)->find($id);

        return ($user && in_array('ROLE_PROF', $user->getRoles(), true)) ? $user : null;
    }

    #[Route('/modules', name: 'app_module', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ClasseRepository $classeRepository,
        ModuleRepository $moduleRepository
    ): Response {
        $estAdmin = $this->isGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            // Seul l'administrateur peut ajouter un module
            if (!$estAdmin) {
                throw $this->createAccessDeniedException();
            }

            $nom         = trim((string) $request->request->get('nom'));
            $coefficient = str_replace(',', '.', trim((string) $request->request->get('coefficient')));
            $classeId    = (int) $request->request->get('classe_id');
            $classe      = $classeId > 0 ? $classeRepository->find($classeId) : null;
            $prof        = $this->trouverProf($em, (int) $request->request->get('prof_id'));

            $erreurs = [];
            if ($nom === '') {
                $erreurs[] = "Le nom du module est obligatoire.";
            }
            if (!is_numeric($coefficient) || (float) $coefficient <= 0) {
                $erreurs[] = "Le coefficient doit être un nombre supérieur à 0.";
            }
            if (!$classe) {
                $erreurs[] = "Veuillez choisir une classe.";
            }

            if ($erreurs) {
                foreach ($erreurs as $e) {
                    $this->addFlash('error', $e);
                }
            } else {
                $module = new Module();
                $module->setNom($nom);
                $module->setCoefficient((float) $coefficient);
                $module->setClasse($classe);
                $module->setProf($prof);
                $em->persist($module);
                $em->flush();

                $this->addFlash('success', 'Module ajouté avec succès.');
            }

            return $this->redirectToRoute('app_module');
        }

        // Admin : tous les modules. Prof : seulement les siens.
        $modules = $estAdmin
            ? $moduleRepository->findAll()
            : $moduleRepository->findBy(['prof' => $this->getUser()]);

        return $this->render('module/index.html.twig', [
            'classes'  => $classeRepository->findBy([], ['nom' => 'ASC']),
            'modules'  => $modules,
            'profs'    => $estAdmin ? $this->listerProfs($em) : [],
            'estAdmin' => $estAdmin,
        ]);
    }

    #[Route('/modules/{id}/modifier', name: 'app_module_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Module $module,
        Request $request,
        EntityManagerInterface $em,
        ClasseRepository $classeRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $erreurs = [];

        if ($request->isMethod('POST')) {
            $nom         = trim((string) $request->request->get('nom'));
            $coefficient = str_replace(',', '.', trim((string) $request->request->get('coefficient')));
            $classeId    = (int) $request->request->get('classe_id');
            $classe      = $classeId > 0 ? $classeRepository->find($classeId) : null;
            $prof        = $this->trouverProf($em, (int) $request->request->get('prof_id'));

            if ($nom === '') {
                $erreurs[] = "Le nom du module est obligatoire.";
            }
            if (!is_numeric($coefficient) || (float) $coefficient <= 0) {
                $erreurs[] = "Le coefficient doit être un nombre supérieur à 0.";
            }
            if (!$classe) {
                $erreurs[] = "Veuillez choisir une classe.";
            }

            if (!$erreurs) {
                $module->setNom($nom);
                $module->setCoefficient((float) $coefficient);
                $module->setClasse($classe);
                $module->setProf($prof);
                $em->flush();

                $this->addFlash('success', 'Module modifié avec succès.');

                return $this->redirectToRoute('app_module');
            }
        }

        return $this->render('module/edit.html.twig', [
            'module'  => $module,
            'classes' => $classeRepository->findBy([], ['nom' => 'ASC']),
            'profs'   => $this->listerProfs($em),
            'erreurs' => $erreurs,
        ]);
    }

    #[Route('/modules/{id}/supprimer', name: 'app_module_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Module $module, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid('supprimer_module_' . $module->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action refusée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_module');
        }

        $nom = $module->getNom();

        // Les notes, puis les contrôles du module, puis le module
        foreach ($module->getControles() as $controle) {
            foreach ($em->getRepository(Note::class)->findBy(['controle' => $controle]) as $note) {
                $em->remove($note);
            }
            $em->remove($controle);
        }
        $em->remove($module);
        $em->flush();

        $this->addFlash('success', 'Module « ' . $nom . ' » supprimé, avec ses contrôles et ses notes.');

        return $this->redirectToRoute('app_module');
    }
}