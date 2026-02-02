<?php

namespace App\Repository;

use App\Entity\AccessRequest;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\AccessRequestStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AccessRequest>
 */
class AccessRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AccessRequest::class);
    }

    /**
     * @return AccessRequest[]
     */
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->leftJoin('a.workspace', 'w')
            ->addSelect('w')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return AccessRequest[]
     */
    public function findPending(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->leftJoin('a.workspace', 'w')
            ->addSelect('w')
            ->andWhere('a.status = :status')
            ->setParameter('status', AccessRequestStatus::PENDING)
            ->orderBy('a.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findPendingByUserAndWorkspace(User $user, Workspace $workspace): ?AccessRequest
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.user = :user')
            ->andWhere('a.workspace = :workspace')
            ->andWhere('a.status = :status')
            ->setParameter('user', $user)
            ->setParameter('workspace', $workspace)
            ->setParameter('status', AccessRequestStatus::PENDING)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(AccessRequest $accessRequest, bool $flush = false): void
    {
        $this->getEntityManager()->persist($accessRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(AccessRequest $accessRequest, bool $flush = false): void
    {
        $this->getEntityManager()->remove($accessRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
