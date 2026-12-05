<?php

namespace App\Repository\Invest;

use App\Entity\Invest\InTransaction;
use App\Entity\Main\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InTransaction>
 */
class InTransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InTransaction::class);
    }

    public function save(InTransaction $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(InTransaction $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /** @return InTransaction[] oldest first, ties by id: the order the average cost must be replayed in */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('t')
            ->addSelect('l', 'e')
            ->join('t.line', 'l')
            ->join('l.enveloppe', 'e')
            ->andWhere('e.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.date', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
