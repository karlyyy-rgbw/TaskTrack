<?php

declare(strict_types=1);

use TaskTrack\Models\Assignment;
use TaskTrack\Repositories\AssignmentRepository;
use TaskTrack\Support\Database;

require dirname(__DIR__) . '/autoload.php';

$name = (string) getenv('TASKTRACK_TEST_DB_NAME');
if (!preg_match('/\Atasktrack_test(?:_[a-z0-9_]+)?\z/', $name)) {
    fwrite(STDERR, "Set TASKTRACK_TEST_DB_NAME to a disposable tasktrack_test database.\n");
    exit(1);
}

$database = new Database([
    'host' => getenv('TASKTRACK_TEST_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('TASKTRACK_TEST_DB_PORT') ?: 3306,
    'name' => $name,
    'user' => getenv('TASKTRACK_TEST_DB_USER') ?: 'tasktrack_test',
    'password' => (string) getenv('TASKTRACK_TEST_DB_PASSWORD'),
]);
$pdo = $database->connection();
$repository = new AssignmentRepository($database);
$owners = [];
$today = '2026-12-07';
$baseDate = new DateTimeImmutable('2026-11-07');

try {
    $createUser = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    foreach (['A', 'B'] as $student) {
        $createUser->execute(['Benchmark ' . $student, 'benchmark-' . bin2hex(random_bytes(12)) . '@example.test', 'unused-fixture-hash']);
        $owners[] = (int) $pdo->lastInsertId();
    }
    $insert = $pdo->prepare('INSERT INTO assignments (user_id, title, subject, description, due_date, status) VALUES (?, ?, ?, ?, ?, ?)');
    $written = 0;
    foreach ([100, 1000, 10000] as $size) {
        $pdo->beginTransaction();
        for ($index = $written; $index < $size; $index++) {
            $due = $baseDate->modify('+' . ($index % 90) . ' days')->format('Y-m-d');
            foreach ($owners as $owner) {
                $insert->execute([$owner, 'Benchmark assignment ' . $index, 'Course ' . ($index % 5), str_repeat('Example coursework. ', 10), $due, Assignment::STATUSES[$index % 3]]);
            }
        }
        $pdo->commit();
        $written = $size;

        foreach ([
            'dashboard' => [true, ['subject' => '', 'status' => '']],
            'list' => [false, ['subject' => '', 'status' => '']],
            'combined filter' => [false, ['subject' => 'Course 1', 'status' => 'Pending']],
        ] as $scenario => [$summary, $filters]) {
            $reference = fn (): array => referenceOverview($pdo, $owners[0], $filters, $summary, $today);
            $actual = fn (): array => $repository->overview($owners[0], $filters, 1, 10, $summary, $today);
            $expected = $reference();
            $result = $actual();
            $result['assignments'] = array_column($result['assignments'], 'id');
            if (array_intersect_key($result, $expected) !== $expected) {
                throw new RuntimeException('Benchmark implementations disagree.');
            }
            $referenceMedian = medianMs($reference);
            $repositoryMedian = medianMs($actual);
            printf("%d,%s,%.3f,%.3f\n", $size, $scenario, $referenceMedian, $repositoryMedian);
        }
    }

    $plan = $pdo->prepare('EXPLAIN SELECT id, title, subject, LEFT(description, 140), due_date, status FROM assignments WHERE user_id = ? ORDER BY due_date, id LIMIT 10');
    $plan->execute([$owners[0]]);
    printf("Unfiltered EXPLAIN %s\n", json_encode($plan->fetch(), JSON_THROW_ON_ERROR));
    $plan = $pdo->prepare('EXPLAIN SELECT id, title, subject, LEFT(description, 140), due_date, status FROM assignments WHERE user_id = ? AND subject = ? AND status = ? ORDER BY due_date, id LIMIT 10');
    $plan->execute([$owners[0], 'Course 1', 'Pending']);
    printf("Combined filter EXPLAIN %s\n", json_encode($plan->fetch(), JSON_THROW_ON_ERROR));
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($owners as $owner) {
        $pdo->prepare('DELETE FROM assignments WHERE user_id = ?')->execute([$owner]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$owner]);
    }
}

function referenceOverview(PDO $pdo, int $owner, array $filters, bool $includeSummary, string $today): array
{
    $statement = $pdo->prepare('SELECT id, title, subject, description, due_date, status FROM assignments WHERE user_id = ? ORDER BY due_date, id');
    $statement->execute([$owner]);
    $summary = $includeSummary ? ['pending' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0] : null;
    $subjects = [];
    $matches = [];
    foreach ($statement->fetchAll() as $record) {
        $subjects[$record['subject']] = true;
        if ($summary !== null) {
            $status = strtolower(str_replace(' ', '_', $record['status']));
            $summary[$status]++;
            $summary['overdue'] += (int) Assignment::isOverdue($record['due_date'], $record['status'], $today);
        }
        if (($filters['subject'] === '' || $filters['subject'] === $record['subject'])
            && ($filters['status'] === '' || $filters['status'] === $record['status'])) {
            $matches[] = $record['id'];
        }
    }
    $subjectOptions = array_keys($subjects);
    sort($subjectOptions);

    return ['summary' => $summary, 'subjects' => $subjectOptions, 'assignments' => array_slice($matches, 0, 10), 'total' => count($matches)];
}

function medianMs(callable $operation): float
{
    $times = [];
    for ($index = 0; $index < 15; $index++) {
        $start = hrtime(true);
        $operation();
        $times[] = (hrtime(true) - $start) / 1000000;
    }
    sort($times);

    return $times[7];
}
