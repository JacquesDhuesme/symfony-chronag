<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Workspace;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Workspace>
 */
class WorkspaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Workspace::class);
    }

    /**
     * @return Workspace[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('w')
            ->innerJoin('w.users', 'u')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $user->getId()->toString())
            ->orderBy('w.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneWithEvents(string $id): ?Workspace
    {
        return $this->createQueryBuilder('w')
            ->leftJoin('w.events', 'e')
            ->addSelect('e')
            ->andWhere('w.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneWithUsers(string $id): ?Workspace
    {
        return $this->createQueryBuilder('w')
            ->leftJoin('w.users', 'u')
            ->addSelect('u')
            ->andWhere('w.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(Workspace $workspace, bool $flush = false): void
    {
        $this->getEntityManager()->persist($workspace);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Workspace $workspace, bool $flush = false): void
    {
        $this->getEntityManager()->remove($workspace);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
