<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\Types\Types;
/**
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    //    /**
    //     * @return Profil[] Returns an array of Profil objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Profil
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * @return Profil[]
     */
    // Les filtres sont ajoutés seulement si l'utilisateur a renseigné le champ correspondant.
    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }

        if ($pseudo !== '') {
            $qb->andWhere('p.pseudo LIKE :pseudo')
                ->setParameter('pseudo', '%' . $pseudo . '%');
        }

        return $qb->getQuery()->getResult();
    }
    /** @return Profil[] */
    // Recherche des profils actifs en tenant compte des exclusions et des filtres d'âge/ville.
    public function decouvrir(array $exclus, string $ville, ?int $ageMin, ?int $ageMax): array
    {
        $aujourdhui = new \DateTimeImmutable('today');

        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->andWhere('p.id NOT IN (:exclus)')
            ->setParameter('exclus', $exclus)
            ->orderBy('p.dateInscription', 'DESC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }

        // Pour un âge minimum, la date de naissance doit être antérieure ou égale à la limite.
        if ($ageMin !== null) {
            $qb->andWhere('p.dateNaissance <= :neAvant')
                ->setParameter(
                    'neAvant',
                    $aujourdhui->modify("-{$ageMin} years"),
                    Types::DATE_IMMUTABLE
                );
        }

        // Pour un âge maximum, on exclut les dates de naissance trop récentes.
        if ($ageMax !== null) {
            $qb->andWhere('p.dateNaissance > :neApres')
                ->setParameter(
                    'neApres',
                    $aujourdhui->modify('-' . ($ageMax + 1) . ' years'),
                    Types::DATE_IMMUTABLE
                );
        }

        return $qb->getQuery()->getResult();
    }
    // Le résultat contient une ligne par ville avec le nombre de profils actifs.
    public function compterParVille(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.ville AS ville, COUNT(p.id) AS nombre')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.ville')
            ->orderBy('nombre', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }
}
