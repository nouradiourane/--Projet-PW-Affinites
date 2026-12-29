<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use App\Repository\CoeurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        // Les filtres viennent de l'URL car le formulaire utilise la méthode GET.
        $ville = trim($request->query->get('ville', ''));
        $pseudo = trim($request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }
    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        // Recherche du profil demandé à partir de son identifiant.
        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil non trouvé');
        }
        $profilCourant = $this->profilCourant($request, $repo);
        $envoye = false;
        $recu = false;
        $match = false;

        // On affiche l'état du lien entre les deux profils si une session est active.
        if ($profilCourant) {
            $envoye = $coeurRepo->findOneBy([
                'emetteur' => $profilCourant,
                'destinataire' => $profil,
            ]) !== null;

            $recu = $coeurRepo->findOneBy([
                'emetteur' => $profil,
                'destinataire' => $profilCourant,
            ]) !== null;

            $match = $envoye && $recu;
        }
        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'profilCourant' => $profilCourant,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $match,
        ]);
    }
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(
        Request $request,
        ProfilRepository $repo,
        EntityManagerInterface $em
    ): Response {

        // En GET, on affiche simplement le formulaire vide.
        if ($request->isMethod('GET')) {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Nouveau profil',
                'valeurs' => [],
                'erreurs' => [],
                'action' => 'profil_nouveau',
                'parametres' => [],
                'token_id' => 'profil_nouveau',
            ]);
        }

        // Vérification du jeton CSRF
        if (
            !$this->isCsrfTokenValid(
                'profil_nouveau',
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        // On récupère les champs et on enlève les espaces inutiles au début et à la fin.
        $valeurs = [
            'pseudo' => trim($request->request->get('pseudo', '')),
            'dateNaissance' => trim($request->request->get('dateNaissance', '')),
            'ville' => trim($request->request->get('ville', '')),
            'description' => trim($request->request->get('description', '')),
        ];
        // Toutes les erreurs sont gardées pour les afficher ensemble dans le formulaire.
        $erreurs = [];
        if ($valeurs['pseudo'] === '') {
            $erreurs[] = 'Le pseudo est obligatoire.';
        } elseif (strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères.';
        }

        if ($valeurs['ville'] === '') {
            $erreurs[] = 'La ville est obligatoire.';
        } elseif (strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville ne doit pas dépasser 100 caractères.';
        }

        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        // La date du formulaire est convertie en objet DateTime pour faire les vérifications.
        $dateNaissance = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $valeurs['dateNaissance']
        );

        if (
            !$dateNaissance ||
            $dateNaissance->format('Y-m-d') !== $valeurs['dateNaissance']
        ) {
            $erreurs[] = 'La date de naissance est invalide.';
        } else {
            $limite = new \DateTimeImmutable('-18 years');

            if ($dateNaissance > $limite) {
                $erreurs[] = 'Vous devez avoir au moins 18 ans.';
            }
        }
        if (
            $valeurs['pseudo'] !== '' &&
            $repo->findOneBy(['pseudo' => $valeurs['pseudo']])
        ) {
            $erreurs[] = 'Ce pseudo est déjà utilisé.';
        }
        // En cas d'erreur, on renvoie les valeurs saisies pour éviter de remplir à nouveau le formulaire.
        if (!empty($erreurs)) {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Nouveau profil',
                'valeurs' => $valeurs,
                'erreurs' => $erreurs,
                'action' => 'profil_nouveau',
                'parametres' => [],
                'token_id' => 'profil_nouveau',
            ]);
        }
        // Les données sont valides : on peut créer et enregistrer le nouveau profil.
        $profil = new Profil();

        // On reprend les valeurs validées pour mettre à jour le profil existant.
        $profil->setPseudo($valeurs['pseudo']);
        $profil->setDateNaissance($dateNaissance);
        $profil->setVille($valeurs['ville']);
        $profil->setDescription($valeurs['description']);
        $em->persist($profil);
        $em->flush();

        $this->addFlash('success', 'Votre profil a été créé avec succès.');

        return $this->redirectToRoute('profil_show', [
            'id' => $profil->getId(),
        ]);

    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(
        int $id,
        Request $request,
        ProfilRepository $repo,
        EntityManagerInterface $em
    ): Response {

        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil non trouvé');
        }

        if ($request->isMethod('GET')) {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Modifier le profil',
                'valeurs' => [
                    'pseudo' => $profil->getPseudo(),
                    'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
                    'ville' => $profil->getVille(),
                    'description' => $profil->getDescription(),
                ],
                'erreurs' => [],
                'action' => 'profil_modifier',
                'parametres' => ['id' => $id],
                'token_id' => 'profil_modifier_' . $id,
            ]);
        }
        if (
            !$this->isCsrfTokenValid(
                'profil_modifier_' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $valeurs = [
            'pseudo' => trim($request->request->get('pseudo', '')),
            'dateNaissance' => trim($request->request->get('dateNaissance', '')),
            'ville' => trim($request->request->get('ville', '')),
            'description' => trim($request->request->get('description', '')),
        ];

        $erreurs = [];
        if ($valeurs['pseudo'] === '') {
            $erreurs[] = 'Le pseudo est obligatoire.';
        } elseif (strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères.';
        }

        if ($valeurs['ville'] === '') {
            $erreurs[] = 'La ville est obligatoire.';
        } elseif (strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville ne doit pas dépasser 100 caractères.';
        }

        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        $dateNaissance = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $valeurs['dateNaissance']
        );

        if (
            !$dateNaissance ||
            $dateNaissance->format('Y-m-d') !== $valeurs['dateNaissance']
        ) {
            $erreurs[] = 'La date de naissance est invalide.';
        } else {
            $limite = new \DateTimeImmutable('-18 years');

            if ($dateNaissance > $limite) {
                $erreurs[] = 'Vous devez avoir au moins 18 ans.';
            }
        }
        $profilExistant = null;

        if ($valeurs['pseudo'] !== '') {
            $profilExistant = $repo->findOneBy([
                'pseudo' => $valeurs['pseudo']
            ]);
        }

        if (
            $profilExistant &&
            $profilExistant->getId() !== $profil->getId()
        ) {
            $erreurs[] = 'Ce pseudo est déjà utilisé.';
        }
        if (!empty($erreurs)) {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Modifier le profil',
                'valeurs' => $valeurs,
                'erreurs' => $erreurs,
                'action' => 'profil_modifier',
                'parametres' => ['id' => $id],
                'token_id' => 'profil_modifier_' . $id,
            ]);
        }
        $profil->setPseudo($valeurs['pseudo']);
        $profil->setDateNaissance($dateNaissance);
        $profil->setVille($valeurs['ville']);
        $profil->setDescription($valeurs['description']);
        $em->flush();

        $this->addFlash('success', 'Votre profil a été modifié avec succès.');

        return $this->redirectToRoute('profil_show', [
            'id' => $profil->getId(),
        ]);

    }
    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(
        Request $request,
        ProfilRepository $repo,
        CoeurRepository $coeurRepo

    ): Response {
        $moi = $this->profilCourant($request, $repo);

        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }
        $ville = trim($request->query->get('ville', ''));
        $ageMin = trim($request->query->get('ageMin', ''));
        $ageMax = trim($request->query->get('ageMax', ''));
        // Les champs d'âge sont facultatifs : une valeur vide ou invalide devient null.
        $ageMin = ctype_digit($ageMin) ? (int) $ageMin : null;
        $ageMax = ctype_digit($ageMax) ? (int) $ageMax : null;
        $erreur = null;

        if (
            $ageMin !== null &&
            $ageMax !== null &&
            $ageMin > $ageMax
        ) {
            $erreur = "L'âge minimum ne peut pas dépasser l'âge maximum.";
        }
        // On exclut son propre profil et ceux auxquels un cœur a déjà été envoyé.
        $exclus = [$moi->getId()];

        foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
        }
        $profils = [];

        if ($erreur === null) {
            $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }
        return $this->render('profil/decouvrir.html.twig', [
            'erreur' => $erreur,
            'ville' => $ville,
            'ageMin' => $ageMin,
            'ageMax' => $ageMax,
            'profils' => $profils,
        ]);
    }
    // Cette méthode évite de répéter la récupération du profil dans chaque action.
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}