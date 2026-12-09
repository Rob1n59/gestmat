<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Materiel;
use App\Form\MaterielType;
use App\Repository\MaterielRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\CategorieRepository;

#[Route('/materiels')]
final class MaterielController extends AbstractController
{
    #[Route('/materiels', name: 'app_materiel_index', methods: ['GET'])]
    public function index(
        Request $request,
        MaterielRepository $materielRepository,
        CategorieRepository $categorieRepository
    ): Response {
        $q = trim($request->query->get('q', ''));
        $categorieId = $request->query->getInt('categorie');
        $dispo = $request->query->getBoolean('dispo');

        return $this->render('materiel/index.html.twig', [
            'materiels' => $materielRepository->findAvecCategorie($q, $categorieId, $dispo),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'q' => $q,
            'categorieId' => $categorieId,
            'dispo' => $dispo,
        ]);
    }
    
    #[Route('/nouveau', name: 'app_materiel_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $materiel = new Materiel();
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($materiel);
            $em->flush();

            $this->addFlash('success', 'Le matériel a bien été ajouté.');

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('materiel/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_materiel_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Materiel $materiel): Response
    {
        return $this->render('materiel/show.html.twig', [
            'materiel' => $materiel,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_materiel_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function edit(Request $request, Materiel $materiel, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Le matériel a bien été modifié.');

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('materiel/edit.html.twig', [
            'materiel' => $materiel,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_materiel_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function delete(Request $request, Materiel $materiel, EntityManagerInterface $em): Response
    {
        if (!$materiel->estDisponible()) {
            $this->addFlash('danger', 'Impossible de supprimer un matériel actuellement emprunté.');
            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }
        if ($this->isCsrfTokenValid('delete' . $materiel->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($materiel);
            $em->flush();
            $this->addFlash('success', 'Le matériel a bien été supprimé.');
        }

        return $this->redirectToRoute('app_materiel_index');
    }

    #[Route('/categorie/{id}', name: 'app_materiel_categorie', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function categorie(Categorie $categorie): Response
    {
        return $this->render('materiel/categorie.html.twig', [
            'categorie' => $categorie,
        ]);
    }
}