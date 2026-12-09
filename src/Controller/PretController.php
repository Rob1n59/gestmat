<?php

namespace App\Controller;

use App\Entity\Materiel;
use App\Entity\Pret;
use App\Form\PretType;
use App\Repository\PretRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PretController extends AbstractController
{
    #[Route('/materiels/{id}/preter', name: 'app_pret_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function preter(Request $request, Materiel $materiel, EntityManagerInterface $em): Response
    {
        if (!$materiel->estDisponible()) {
            $this->addFlash('danger', 'Ce matériel est déjà emprunté.');
            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        $pret = new Pret();
        $pret->setMateriel($materiel);
        $pret->setDateDebut(new \DateTimeImmutable('today'));

        $form = $this->createForm(PretType::class, $pret);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($pret);
            $em->flush();

            $this->addFlash('success', 'Le prêt a bien été enregistré.');
            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('pret/new.html.twig', [
            'materiel' => $materiel,
            'form' => $form,
        ]);
    }

    #[Route('/prets/{id}/retour', name: 'app_pret_retour', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function retour(Request $request, Pret $pret, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('retour' . $pret->getId(), $request->getPayload()->getString('_token'))) {
            if ($pret->getDateRetour() === null) {
                $pret->setDateRetour(new \DateTimeImmutable('today'));
                $em->flush();
                $this->addFlash('success', 'Le retour du matériel a bien été enregistré.');
            }
        }

        if ($request->getPayload()->getString('redirect', '') === 'index') {
            return $this->redirectToRoute('app_pret_index');
        }

        return $this->redirectToRoute('app_materiel_show', ['id' => $pret->getMateriel()->getId()]);
    }

    #[Route('/mes-prets', name: 'app_pret_mes_prets', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function mesPrets(PretRepository $pretRepository): Response
    {
        $prets = $pretRepository->findBy(
            ['emprunteur' => $this->getUser()],
            ['dateDebut' => 'DESC', 'id' => 'DESC']
        );

        return $this->render('pret/mes_prets.html.twig', [
            'prets' => $prets,
        ]);
    }

    #[Route('/prets', name: 'app_pret_index', methods: ['GET'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function index(Request $request, PretRepository $pretRepository): Response
    {
        $filtre = $request->query->get('filtre', 'actifs');
        $tousLesPrets = $pretRepository->findBy([], ['dateRetour' => 'ASC', 'dateRetourPrevue' => 'ASC']);
        $aujourdhui = new \DateTimeImmutable('today');

        $prets = array_filter($tousLesPrets, function (Pret $pret) use ($filtre, $aujourdhui) {
            if ($filtre === 'actifs') {
                return $pret->getDateRetour() === null;
            }
            if ($filtre === 'retards') {
                return $pret->getDateRetour() === null && $pret->getDateRetourPrevue() < $aujourdhui;
            }
            return true;
        });

        return $this->render('pret/index.html.twig', [
            'prets' => $prets,
            'filtre' => $filtre,
        ]);
    }
}