<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Task;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function save(Task $task, bool $flush = true): void
    {
        $this->getEntityManager()->persist($task);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Task $task, bool $flush = true): void
    {
        $this->getEntityManager()->remove($task);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return array{items: list<Task>, totalItems: int}
     */
    public function findPaginated(int $page, int $limit, ?TaskStatus $status, ?string $responsible): array
    {
        $qb = $this->createQueryBuilder('task')
            ->orderBy('task.createdAt', 'DESC');

        if ($status !== null) {
            $qb->andWhere('task.status = :status')->setParameter('status', $status);
        }

        if ($responsible !== null && $responsible !== '') {
            $qb->andWhere('LOWER(task.responsible) LIKE LOWER(:responsible)')
                ->setParameter('responsible', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $responsible) . '%');
        }

        $countQb = clone $qb;
        $totalItems = (int) $countQb
            ->select('COUNT(task.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $items = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return ['items' => $items, 'totalItems' => $totalItems];
    }
}
