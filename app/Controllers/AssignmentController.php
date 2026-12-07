<?php

declare(strict_types=1);

namespace TaskTrack\Controllers;

use TaskTrack\Repositories\AssignmentRepository;
use TaskTrack\Services\AssignmentInput;
use TaskTrack\Support\Input;
use TaskTrack\Support\ManilaDate;
use TaskTrack\Support\Session;
use TaskTrack\Support\View;

final class AssignmentController
{
    private const PER_PAGE = 10;

    public function __construct(private AssignmentRepository $assignments)
    {
    }

    public function dashboard(): void
    {
        $this->overview(true);
    }

    public function index(): void
    {
        $this->overview(false);
    }

    public function detail(): void
    {
        $assignment = $this->findOwned();
        if ($assignment !== null) {
            View::render('assignments/detail', $assignment['title'], [
                'assignment' => $assignment,
                'today' => ManilaDate::today(),
            ]);
        }
    }

    public function createForm(): void
    {
        $this->showForm(AssignmentInput::EMPTY, []);
    }

    public function create(): void
    {
        [$values, $errors] = AssignmentInput::validate($_POST);
        if ($errors !== []) {
            $this->showForm($values, $errors);
            return;
        }

        $this->assignments->insert($this->owner(), $values);
        Session::flash('Assignment added.');
        View::redirect('assignments');
    }

    public function editForm(): void
    {
        $assignment = $this->findOwned();
        if ($assignment !== null) {
            $this->showForm($assignment, [], (int) $assignment['id']);
        }
    }

    public function update(): void
    {
        $assignment = $this->findOwned();
        if ($assignment === null) {
            return;
        }

        $id = (int) $assignment['id'];
        [$values, $errors] = AssignmentInput::validate($_POST);
        if ($errors !== []) {
            $this->showForm($values, $errors, $id);
            return;
        }
        if (!$this->assignments->updateOwned($this->owner(), $id, $values)) {
            $this->notFound();
            return;
        }

        Session::flash('Assignment updated.');
        View::redirect('assignments');
    }

    public function deleteForm(): void
    {
        $assignment = $this->findOwned();
        if ($assignment !== null) {
            View::render('assignments/delete', 'Delete assignment', compact('assignment'));
        }
    }

    public function delete(): void
    {
        $id = Input::id($_GET['id'] ?? null);
        if ($id === null || !$this->assignments->deleteOwned($this->owner(), $id)) {
            $this->notFound();
            return;
        }

        Session::flash('Assignment deleted.');
        View::redirect('assignments');
    }

    private function overview(bool $dashboard): void
    {
        $today = ManilaDate::today();
        $filters = AssignmentInput::filters($_GET);
        $page = Input::id($_GET['p'] ?? null) ?? 1;
        $overview = $this->assignments->overview($this->owner(), $filters, $page, self::PER_PAGE, $dashboard, $today);
        View::render('assignments/index', $dashboard ? 'Dashboard' : 'Assignments', $overview + compact('dashboard', 'today', 'filters'));
    }

    private function showForm(array $values, array $errors, ?int $id = null): void
    {
        $title = $id === null ? 'Add assignment' : 'Edit assignment';
        View::render('assignments/form', $title, compact('values', 'errors', 'id'), $errors === [] ? 200 : 422);
    }

    private function findOwned(): ?array
    {
        $id = Input::id($_GET['id'] ?? null);
        $assignment = $id === null ? null : $this->assignments->findOwned($this->owner(), $id);
        if ($assignment === null) {
            $this->notFound();
        }

        return $assignment;
    }

    private function owner(): int
    {
        return Session::user()['id'];
    }

    private function notFound(): void
    {
        View::error(404, 'Assignment unavailable', 'This assignment is unavailable. Return to your assignments to continue.');
    }
}
