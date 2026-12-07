<?php

declare(strict_types=1);

namespace TaskTrack\Repositories;

use PDO;
use TaskTrack\Support\Database;
use Throwable;

final class AssignmentRepository
{
    public function __construct(private Database $database)
    {
    }

    public function findOwned(int $userId, int $id): ?array
    {
        $statement = $this->database->connection()->prepare(
            'SELECT id, title, subject, description, due_date, status FROM assignments WHERE user_id = :owner AND id = :id'
        );
        $statement->execute(['owner' => $userId, 'id' => $id]);

        return $statement->fetch() ?: null;
    }

    public function insert(int $userId, array $values): int
    {
        $pdo = $this->database->connection();
        $statement = $pdo->prepare(
            'INSERT INTO assignments (user_id, title, subject, description, due_date, status)
             VALUES (:owner, :title, :subject, :description, :due_date, :status)'
        );
        $statement->execute($this->parameters($userId, $values));

        return (int) $pdo->lastInsertId();
    }

    public function updateOwned(int $userId, int $id, array $values): bool
    {
        $statement = $this->database->connection()->prepare(
            'UPDATE assignments SET title = :title, subject = :subject, description = :description,
             due_date = :due_date, status = :status WHERE user_id = :owner AND id = :id'
        );
        $statement->execute($this->parameters($userId, $values) + ['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function deleteOwned(int $userId, int $id): bool
    {
        $statement = $this->database->connection()->prepare('DELETE FROM assignments WHERE user_id = :owner AND id = :id');
        $statement->execute(['owner' => $userId, 'id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function overview(int $userId, array $filters, int $page, int $perPage, bool $showSummary, string $today): array
    {
        // Keep totals, filter options and the visible rows in one consistent snapshot.
        $pdo = $this->database->connection();
        $pdo->beginTransaction();
        try {
            $summary = $showSummary ? $this->countByStatus($userId, $today) : null;
            [$where, $parameters] = $this->matchingCondition($userId, $filters);
            $total = $summary !== null && count($parameters) === 1
                ? $summary['pending'] + $summary['in_progress'] + $summary['completed']
                : $this->matchingCount($where, $parameters);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min($page, $lastPage);
            $offset = ($page - 1) * $perPage;
            $result = [
                'summary' => $summary,
                'subjects' => $this->subjects($userId),
                'assignments' => $total > 0 ? $this->matchingPage($where, $parameters, $perPage, $offset) : [],
                'total' => $total,
                'page' => $page,
                'lastPage' => $lastPage,
                'offset' => $offset,
            ];
            $pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function parameters(int $userId, array $values): array
    {
        return [
            'owner' => $userId,
            'title' => $values['title'],
            'subject' => $values['subject'],
            'description' => $values['description'] === '' ? null : $values['description'],
            'due_date' => $values['due_date'],
            'status' => $values['status'],
        ];
    }

    private function countByStatus(int $userId, string $today): array
    {
        $statement = $this->database->connection()->prepare(
            "SELECT COALESCE(SUM(status = 'Pending'), 0) AS pending,
                    COALESCE(SUM(status = 'In Progress'), 0) AS in_progress,
                    COALESCE(SUM(status = 'Completed'), 0) AS completed,
                    COALESCE(SUM(status <> 'Completed' AND due_date < :today), 0) AS overdue
             FROM assignments WHERE user_id = :owner"
        );
        $statement->execute(['owner' => $userId, 'today' => $today]);

        return array_map('intval', $statement->fetch());
    }

    private function subjects(int $userId): array
    {
        $statement = $this->database->connection()->prepare(
            'SELECT MIN(CAST(subject AS BINARY)) AS label FROM assignments
             WHERE user_id = :owner GROUP BY subject ORDER BY subject'
        );
        $statement->execute(['owner' => $userId]);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function matchingCondition(int $userId, array $filters): array
    {
        $conditions = ['user_id = :owner'];
        $parameters = ['owner' => $userId];
        foreach (['subject', 'status'] as $field) {
            if ($filters[$field] !== '') {
                $conditions[] = "$field = :$field";
                $parameters[$field] = $filters[$field];
            }
        }

        return [implode(' AND ', $conditions), $parameters];
    }

    private function matchingCount(string $where, array $parameters): int
    {
        $statement = $this->database->connection()->prepare("SELECT COUNT(*) FROM assignments WHERE $where");
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    private function matchingPage(string $where, array $parameters, int $limit, int $offset): array
    {
        $statement = $this->database->connection()->prepare(
            "SELECT id, title, subject, LEFT(description, 140) AS description, due_date, status FROM assignments
             WHERE $where ORDER BY due_date, id LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value, $key === 'owner' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
