<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Base class of every controller: rendering, redirects, validation and permission checks.
 */
abstract class Controller
{
    public function __construct(protected readonly Container $app, protected readonly Request $request)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $data['errors'] ??= Session::pull('_errors', []);
        echo View::render($view, $data, $layout);
        Session::forget('_old_input'); // old input is only for the very next page
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    /**
     * Validate form data. On failure, go back to $redirectTo with the messages and the typed
     * values (except passwords), so the form can be shown again (NFR-2, FR-10.7).
     *
     * @param array<string, mixed>  $data
     * @param array<string, string|list<string>> $rules
     * @param array<string, string> $labels   Friendly field names for the messages
     * @param array<string, string> $messages Custom messages keyed "field.rule"
     * @return array<string, mixed> The trimmed, validated values.
     */
    protected function validate(array $data, array $rules, string $redirectTo, array $labels = [], array $messages = []): array
    {
        $validator = new Validator($data, $rules, $this->app->db(), $labels, $messages);
        if (!$validator->passes()) {
            $this->failValidation($validator->errors(), $data, $redirectTo);
        }
        return $validator->validated();
    }

    /** @param array<string, string> $errors */
    protected function failValidation(array $errors, array $data, string $redirectTo, string $message = 'Please fix the highlighted fields.'): never
    {
        Session::set('_errors', $errors);
        Session::set('_old_input', array_filter(
            $data,
            static fn ($value, $key) => !str_contains((string) $key, 'password') && $key !== '_token',
            ARRAY_FILTER_USE_BOTH
        ));
        Flash::set('error', $message);
        $this->redirect($redirectTo);
    }

    /** The signed-in user (AuthMiddleware guarantees there is one). */
    protected function user(): User
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(403);
        }
        return $user;
    }

    /** Stop with 403 unless the current user may do $action (on $subject, e.g. a Bug). */
    protected function authorize(string $action, ?object $subject = null): void
    {
        if (!$this->app->permissions()->can($this->user(), $action, $subject)) {
            throw new HttpException(403, 'You do not have permission to do this.');
        }
    }

    protected function can(string $action, ?object $subject = null): bool
    {
        return $this->app->permissions()->can($this->user(), $action, $subject);
    }

    /** Read a positive integer from the query string (page numbers, ids). */
    protected function queryInt(string $key, int $default = 0): int
    {
        $value = filter_var($this->request->query($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $value === false ? $default : $value;
    }
}
