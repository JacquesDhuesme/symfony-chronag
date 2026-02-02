<?php

namespace App\Repository;

use App\Entity\ContactRequest;
use App\Enum\ContactRequestStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContactRequest>
 */
class ContactRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactRequest::class);
    }

    /**
     * @return ContactRequest[]
     */
    public function findPending(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.status = :status')
            ->setParameter('status', ContactRequestStatus::PENDING)
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(ContactRequest $contactRequest, bool $flush = false): void
    {
        $this->getEntityManager()->persist($contactRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ContactRequest $contactRequest, bool $flush = false): void
    {
        $this->getEntityManager()->remove($contactRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
