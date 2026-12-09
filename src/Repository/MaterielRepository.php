<?php

namespace App\Repository;

use App\Entity\Materiel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Materiel>
 */
class MaterielRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Materiel::class);
    }

//    /**
//     * @return Materiel[] Returns an array of Materiel objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('m.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Materiel
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
/**
     * @return Materiel[]
     */
    public function findAvecCategorie(string $q = '', ?int $categorieId = null, bool $dispoUniquement = false): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.categorie', 'c')
            ->addSelect('c')
            ->leftJoin('m.prets', 'p')
            ->addSelect('p')
            ->orderBy('m.nom', 'ASC');

        if ($q !== '') {
            $qb->andWhere('m.nom LIKE :q OR m.reference LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        if ($categorieId !== null && $categorieId > 0) {
            $qb->andWhere('c.id = :categorieId')
               ->setParameter('categorieId', $categorieId);
        }

        $materiels = $qb->getQuery()->getResult();

        if ($dispoUniquement) {
            $materiels = array_values(array_filter(
                $materiels,
                fn (Materiel $m) => $m->estDisponible()
            ));
        }

        return $materiels;
    }
}