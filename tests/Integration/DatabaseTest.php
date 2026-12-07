<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use TaskTrack\Repositories\AssignmentRepository;
use TaskTrack\Repositories\UserRepository;
use TaskTrack\Services\AuthService;
use TaskTrack\Support\Database;

final class DatabaseTest extends TestCase
{
    private const TODAY = '2026-12-07';
    private const FILTERS = ['subject' => '', 'status' => ''];
    private ?PDO $pdo = null;
    private AssignmentRepository $assignments;
    private UserRepository $users;
    private array $owners = [];

    protected function setUp(): void
    {
        $name = getenv('TASKTRACK_TEST_DB_NAME');
        if ($name === false || $name === '') {
            self::markTestSkipped('Set TASKTRACK_TEST_DB_NAME to an initialized disposable tasktrack_test database.');
        }
        self::assertMatchesRegularExpression('/\Atasktrack_test(?:_[a-z0-9_]+)?\z/', $name);

        $database = new Database([
            'host' => getenv('TASKTRACK_TEST_DB_HOST') ?: '127.0.0.1',
            'port' => getenv('TASKTRACK_TEST_DB_PORT') ?: 3306,
            'name' => $name,
            'user' => getenv('TASKTRACK_TEST_DB_USER') ?: 'tasktrack_test',
            'password' => (string) getenv('TASKTRACK_TEST_DB_PASSWORD'),
            'ssl_ca' => (string) getenv('TASKTRACK_TEST_DB_SSL_CA'),
        ]);
        $this->pdo = $database->connection();
        $this->assignments = new AssignmentRepository($database);
        $this->users = new UserRepository($database);
    }

    protected function tearDown(): void
    {
        foreach ($this->owners as $owner) {
            $this->pdo->prepare('DELETE FROM assignments WHERE user_id = ?')->execute([$owner]);
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$owner]);
        }
    }

    public function testHashCoversTheEntireUnicodePasswordAndEmailIsUnique(): void
    {
        $email = $this->email();
        $values = ['email' => $email, 'name' => 'Student A'];
        $password = str_repeat('課', 127) . '甲';
        $auth = new AuthService($this->users);

        self::assertTrue($auth->register($values, $password));
        $user = $this->users->byEmail($email);
        $this->owners[] = (int) $user['id'];

        self::assertSame('argon2id', password_get_info($user['password_hash'])['algoName']);
        self::assertTrue(password_verify($password, $user['password_hash']));
        self::assertFalse($auth->register($values, $password));
        self::assertNotNull($auth->authenticate($email, $password));
        self::assertNull($auth->authenticate($email, str_repeat('課', 127) . '乙'));
        self::assertNull($auth->authenticate($this->email(), $password));
        $this->assertDatabaseRejection(1062, fn () => $this->users->insert('Duplicate', strtoupper($email), $user['password_hash']));
    }

    public function testAssignmentReadsAndWritesRequireTheOwner(): void
    {
        $studentA = $this->createOwner();
        $studentB = $this->createOwner();
        $values = $this->assignment(['title' => "Mia's HTML <div> notes"]);
        $id = $this->assignments->insert($studentA, $values);

        self::assertSame($values['title'], $this->assignments->findOwned($studentA, $id)['title']);
        self::assertNull($this->assignments->findOwned($studentB, $id));
        self::assertFalse($this->assignments->updateOwned($studentB, $id, $values));
        self::assertFalse($this->assignments->deleteOwned($studentB, $id));
        self::assertTrue($this->assignments->updateOwned($studentA, $id, $values));
        self::assertTrue($this->assignments->updateOwned($studentA, $id, ['status' => 'Completed'] + $values));
        self::assertSame('Completed', $this->assignments->findOwned($studentA, $id)['status']);
        self::assertTrue($this->assignments->deleteOwned($studentA, $id));
        self::assertNull($this->assignments->findOwned($studentA, $id));
    }

    public function testDashboardCountsFiltersOverdueAndSortAreOwnerScoped(): void
    {
        $owner = $this->createOwner();
        $another = $this->createOwner();
        $yesterday = $this->assignments->insert($owner, $this->assignment(['due_date' => '2026-12-06']));
        $completed = $this->assignments->insert($owner, $this->assignment(['due_date' => '2026-12-06', 'status' => 'Completed']));
        $today = $this->assignments->insert($owner, $this->assignment(['subject' => 'Math']));
        $this->assignments->insert($owner, $this->assignment(['due_date' => '2026-12-08', 'status' => 'In Progress']));
        $this->assignments->insert($another, $this->assignment(['subject' => 'Private', 'due_date' => '2026-12-05']));

        $first = $this->assignments->overview($owner, self::FILTERS, 1, 2, true, self::TODAY);
        self::assertSame(['pending' => 2, 'in_progress' => 1, 'completed' => 1, 'overdue' => 1], $first['summary']);
        self::assertSame(['Biology', 'Math'], $first['subjects']);
        self::assertSame([$yesterday, $completed], array_map('intval', array_column($first['assignments'], 'id')));
        self::assertSame(2, $first['lastPage']);
        $second = $this->assignments->overview($owner, self::FILTERS, 2, 2, false, self::TODAY);
        self::assertSame($today, (int) $second['assignments'][0]['id']);

        $filtered = $this->assignments->overview($owner, ['subject' => 'Biology', 'status' => 'Pending'], 1, 10, true, self::TODAY);
        self::assertSame($first['summary'], $filtered['summary']);
        self::assertSame([$yesterday], array_map('intval', array_column($filtered['assignments'], 'id')));
        self::assertSame(1, $filtered['total']);
    }

    public function testSchemaRejectsInvalidStatusAndOrphanRecords(): void
    {
        $owner = $this->createOwner();
        $server = $this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        $checkError = stripos($server, 'MariaDB') !== false ? 4025 : 3819;
        $this->assertDatabaseRejection($checkError, fn () => $this->assignments->insert($owner, $this->assignment(['status' => 'Overdue'])));
        $this->assertDatabaseRejection($checkError, fn () => $this->assignments->insert($owner, $this->assignment(['status' => 'pending'])));
        $this->assertDatabaseRejection(1452, fn () => $this->assignments->insert(0, $this->assignment()));
        $this->assignments->insert($owner, $this->assignment());
        $this->assertDatabaseRejection(1451, fn () => $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$owner]));
    }

    private function assertDatabaseRejection(int $driverCode, callable $operation): void
    {
        try {
            $operation();
        } catch (PDOException $exception) {
            self::assertSame($driverCode, (int) $exception->errorInfo[1]);
            return;
        }
        self::fail('The database accepted an operation that should violate a constraint.');
    }

    private function createOwner(): int
    {
        $email = $this->email();
        $this->users->insert('Fixture Student', $email, 'unused-fixture-hash');
        $id = (int) $this->users->byEmail($email)['id'];
        $this->owners[] = $id;

        return $id;
    }

    private function email(): string
    {
        return 'test-' . bin2hex(random_bytes(8)) . '@example.test';
    }

    private function assignment(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Read chapter 2', 'subject' => 'Biology', 'description' => '',
            'due_date' => self::TODAY, 'status' => 'Pending',
        ];
    }
}
