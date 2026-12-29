<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    #[Route('/coeur', name: 'app_coeur')]
    public function index(): Response
    {
        return $this->render('coeur/index.html.twig', [
            'controller_name' => 'CoeurController',
        ]);
    }
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        // On vérifie le formulaire avant de traiter l'envoi du cœur.
        if (
            !$this->isCsrfTokenValid(
                'coeur_envoyer_' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        // Le profil courant est celui choisi dans la session.
        $moi = $this->profilCourant($request, $profilRepo);

        if (!$moi) {
            $this->addFlash('success', "Choisissez d'abord un profil");
            return $this->redirectToRoute('demo_connexion');
        }
        // On récupère le profil qui doit recevoir le cœur.
        $cible = $profilRepo->find($id);

        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil destinataire introuvable');
        }
        if ($moi->getId() === $cible->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous envoyer un cœur.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
        // Un même profil ne peut envoyer qu'un seul cœur à ce destinataire.
        $existant = $coeurRepo->findOneBy([
            'emetteur' => $moi,
            'destinataire' => $cible,
        ]);

        if ($existant) {
            $this->addFlash('error', 'Vous avez déjà envoyé un cœur à ce profil.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
        // Le cœur est enregistré avec l'émetteur et le destinataire.
        $coeur = new Coeur();
        $coeur->setEmetteur($moi);
        $coeur->setDestinataire($cible);

        $em->persist($coeur);
        $em->flush();
        // Si le destinataire a déjà envoyé un cœur en retour, il y a match.
        $inverse = $coeurRepo->findOneBy([
            'emetteur' => $cible,
            'destinataire' => $moi,
        ]);

        if ($inverse) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé');
        }
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }
    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo
    ): Response {
        $moi = $this->profilCourant($request, $profilRepo);

        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        // Les trois listes sont séparées pour pouvoir les afficher dans la page.
        $envoyes = $coeurRepo->findBy(
            ['emetteur' => $moi],
            ['dateEnvoi' => 'DESC']
        );

        $recus = $coeurRepo->findBy(
            ['destinataire' => $moi],
            ['dateEnvoi' => 'DESC']
        );
        $matchs = $coeurRepo->findMatchs($moi);

        return $this->render('coeur/mes_coeurs.html.twig', [
            'profilCourant' => $moi,
            'envoyes' => $envoyes,
            'recus' => $recus,
            'matchs' => $matchs,
        ]);
    }
    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        if (
            !$this->isCsrfTokenValid(
                'coeur_retirer_' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $profilRepo);

        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        // On vérifie ensuite que le cœur existe et appartient bien au profil courant.
        $coeur = $coeurRepo->find($id);

        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }

        if ($coeur->getEmetteur()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas retirer ce cœur.');
        }

        // Seul l'émetteur peut retirer le cœur qu'il a envoyé.
        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Cœur retiré.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }
    // Retourne le profil de la session uniquement s'il existe et est encore actif.
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}
