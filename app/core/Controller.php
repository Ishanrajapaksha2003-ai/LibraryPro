<?php
/** Base class for all controllers: rendering and access-control helpers. */
abstract class Controller
{
    /** Render app/views/<view>.php inside a layout. */
    protected function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        extract($data);
        ob_start();
        require BASE_PATH . '/app/views/' . $view . '.php';
        $content = ob_get_clean();
        require BASE_PATH . '/app/views/' . $layout . '.php';
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function input(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    protected function intParam(string $key): ?int
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? null;
        return ($value !== null && ctype_digit((string) $value)) ? (int) $value : null;
    }

    protected function requireLogin(): void
    {
        if (!current_user()) {
            flash('warning', 'Please sign in to continue.');
            redirect(url('auth/login'));
        }
    }

    /** Administrators and librarians. */
    protected function requireStaff(): void
    {
        $this->requireLogin();
        if (!is_staff()) {
            abort(403);
        }
    }

    /** Administrators only (user management, audit trail, waivers, deletions). */
    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (!is_admin()) {
            abort(403);
        }
    }

    protected function requirePost(): void
    {
        if (!$this->isPost()) {
            abort(400, 'This action must be submitted from a form.');
        }
    }
}
