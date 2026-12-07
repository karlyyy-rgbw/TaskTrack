<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use TaskTrack\Models\Assignment;
use TaskTrack\Services\AssignmentInput;
use TaskTrack\Services\RegistrationInput;
use TaskTrack\Support\ManilaDate;
use TaskTrack\Support\View;

final class ValidationTest extends TestCase
{
    public function testRegistrationNormalizesEmailAndAcceptsTwelveCharacters(): void
    {
        [$values, $errors] = RegistrationInput::validate([
            'name' => '  Ana Reyes  ', 'email' => ' Ana@EXAMPLE.test ',
            'password' => 'abcdefghijkl', 'confirmation' => 'abcdefghijkl',
        ]);

        self::assertSame([], $errors);
        self::assertSame(['name' => 'Ana Reyes', 'email' => 'ana@example.test'], $values);
    }

    public function testRegistrationRejectsInvalidFields(): void
    {
        [, $errors] = RegistrationInput::validate([
            'name' => str_repeat('a', 101), 'email' => 'bad-email',
            'password' => 'abcdefghijk', 'confirmation' => 'different!',
        ]);

        self::assertSame(['name', 'email', 'password', 'confirmation'], array_keys($errors));
    }

    public function testRegistrationSupportsUnicodePasswordLength(): void
    {
        self::assertTrue(RegistrationInput::validPassword(str_repeat('課', 128)));
        self::assertFalse(RegistrationInput::validPassword(str_repeat('課', 129)));
    }

    public function testAssignmentAcceptsPastDatesAndTrimsInput(): void
    {
        [$values, $errors] = AssignmentInput::validate([
            'title' => '  Read chapter 2　', 'subject' => ' Biology ', 'description' => ' ',
            'due_date' => '2024-02-29', 'status' => 'Pending',
        ]);

        self::assertSame([], $errors);
        self::assertSame('Read chapter 2', $values['title']);
        self::assertSame('Biology', $values['subject']);
        self::assertSame('2024-02-29', $values['due_date']);
        self::assertSame('', $values['description']);
    }

    public function testAssignmentRejectsBlankFieldsInvalidDateAndStatus(): void
    {
        [, $errors] = AssignmentInput::validate([
            'title' => '　', 'subject' => '', 'description' => str_repeat('課', 2001),
            'due_date' => '2026-02-29', 'status' => 'Overdue',
        ]);

        self::assertSame(['title', 'subject', 'description', 'due_date', 'status'], array_keys($errors));
        [, $errors] = AssignmentInput::validate(['title' => str_repeat('課', 151)]);
        self::assertArrayHasKey('title', $errors);
    }

    public function testOverdueUsesTheManilaMidnightBoundary(): void
    {
        $today = ManilaDate::today(new DateTimeImmutable('2026-12-06T16:00:00+00:00'));

        self::assertSame('2026-12-07', $today);
        self::assertSame('2026-12-06', ManilaDate::today(new DateTimeImmutable('2026-12-06T15:59:59+00:00')));
        self::assertTrue(Assignment::isOverdue('2026-12-06', 'Pending', $today));
        self::assertFalse(Assignment::isOverdue('2026-12-07', 'Pending', $today));
        self::assertFalse(Assignment::isOverdue('2026-12-06', 'Completed', $today));
        self::assertFalse(Assignment::isOverdue('2026-12-08', 'In Progress', $today));
    }

    public function testUrlsSupportRootAndApacheAliasOnWindows(): void
    {
        $original = $_SERVER['SCRIPT_NAME'] ?? null;
        try {
            $_SERVER['SCRIPT_NAME'] = '/index.php';
            self::assertSame('/index.php?page=dashboard', View::url('dashboard'));
            self::assertSame('/assets/styles.css', View::asset('styles.css'));
            $_SERVER['SCRIPT_NAME'] = '/tasktrack/index.php';
            self::assertSame('/tasktrack/index.php?page=dashboard', View::url('dashboard'));
            self::assertSame('/tasktrack/assets/styles.css', View::asset('styles.css'));
        } finally {
            if ($original === null) {
                unset($_SERVER['SCRIPT_NAME']);
            } else {
                $_SERVER['SCRIPT_NAME'] = $original;
            }
        }
    }
}
