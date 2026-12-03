<?php
/**
 * OpenAPI 3.0 description of the REST API, generated from this table so it cannot drift from the docs page.
 * Routes in this app are query-string based (index.php?route=api/books), so each path key carries its query
 * string - Swagger UI, Postman and Insomnia all accept that form.
 * Test: tests/run_tests.php checks that every documented operation maps to a real public ApiController method.
 */
class OpenApi
{
    /** method, route, summary, auth (none|user|staff), params, request body fields, response schema */
    public static function operations(): array
    {
        $id = ['name' => 'id', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'integer']];
        return [
            ['POST', 'api/login', 'Sign in (session cookie + CSRF token). Send "otp" too when the account uses 2FA.', 'none', [],
                ['email' => 'string', 'password' => 'string', 'otp' => 'string?'], 'Session'],
            ['POST', 'api/logout', 'Sign out', 'user', [], [], 'Ok'],
            ['GET', 'api/me', 'Current user, member code, CSRF token and unread notification count', 'user', [], null, 'Me'],
            ['GET', 'api/books', 'Search the catalogue (paged)', 'user', [
                ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                ['name' => 'category', 'in' => 'query', 'schema' => ['type' => 'integer']],
                ['name' => 'availability', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['available', 'unavailable']]],
                ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'maximum' => 50]],
            ], null, 'BookPage'],
            ['GET', 'api/book', 'One book', 'user', [$id], null, 'Book'],
            ['GET', 'api/isbn', 'Look up title / author / publisher for an ISBN (Open Library, Google Books fallback)', 'staff', [
                ['name' => 'isbn', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
            ], null, 'Outcome'],
            ['GET', 'api/myLoans', 'My loans (staff see their own too)', 'user', [
                ['name' => 'status', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['active', 'overdue', 'returned']]],
                ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'maximum' => 50]],
            ], null, 'LoanList'],
            ['POST', 'api/borrow', 'Borrow a book (staff may pass user_id to issue it to a member)', 'user', [],
                ['book_id' => 'integer', 'user_id' => 'integer?'], 'Outcome'],
            ['POST', 'api/renew', 'Renew a loan', 'user', [$id], [], 'Outcome'],
            ['POST', 'api/returnBook', 'Return a book (staff)', 'staff', [$id], [], 'Outcome'],
            ['POST', 'api/reserve', 'Reserve an unavailable book (members)', 'user', [], ['book_id' => 'integer'], 'Outcome'],
            ['GET', 'api/notifications', 'Latest notifications and unread count', 'user', [], null, 'Notifications'],
            ['POST', 'api/markRead', 'Mark notifications as read (all, or one when id is given)', 'user', [], ['id' => 'integer?'], 'Ok'],
            ['GET', 'api/stats', 'Dashboard KPIs (staff)', 'staff', [], null, 'Object'],
            ['GET', 'api/analytics', 'All analytics series (staff)', 'staff', [], null, 'Object'],
        ];
    }

    private static function schemaFor(string $type): array
    {
        $nullable = substr($type, -1) === '?';
        $t = rtrim($type, '?');
        return ['type' => $t] + ($nullable ? ['nullable' => true] : []);
    }

    public static function spec(): array
    {
        $paths = [];
        foreach (self::operations() as [$method, $route, $summary, $auth, $params, $body, $response]) {
            $op = [
                'summary' => $summary,
                'operationId' => str_replace('/', '_', $route),
                'tags' => [explode('/', $route)[1] === 'login' || explode('/', $route)[1] === 'logout' || explode('/', $route)[1] === 'me' ? 'Account' : 'Library'],
                'parameters' => $params,
                'responses' => [
                    '200' => ['description' => 'Success', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/' . $response]]]],
                    '401' => ['description' => 'Authentication required or invalid credentials', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
                    '422' => ['description' => 'A business rule refused the request', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Outcome']]]],
                ],
            ];
            if ($auth === 'none') {
                $op['security'] = [];
            } else {
                $op['security'] = [['bearerAuth' => []], ['cookieAuth' => []]];
                $op['responses']['403'] = ['description' => $auth === 'staff' ? 'Staff (admin / librarian) only' : 'Forbidden', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]];
            }
            if ($body !== null) {
                $props = [];
                $required = [];
                foreach ($body as $name => $type) {
                    $props[$name] = self::schemaFor($type);
                    if (substr($type, -1) !== '?') {
                        $required[] = $name;
                    }
                }
                $op['requestBody'] = ['required' => (bool) $props, 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => $props ?: new stdClass()] + ($required ? ['required' => $required] : [])]]];
            }
            $paths['/index.php?route=' . $route][strtolower($method)] = $op;
        }
        $obj = fn(array $props) => ['type' => 'object', 'properties' => $props];
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Library Management System API',
                'version' => '1.0.0',
                'description' => "JSON API shared by the web UI.\n\n**Authentication**: create a personal access token under *Profile -> Security & API tokens* and send "
                    . "`Authorization: Bearer lib_...` (no CSRF header needed), or sign in with `api/login` and send the returned `csrf_token` in `X-CSRF-Token` on every POST.",
            ],
            'servers' => [['url' => (string) config('base_url')]],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Personal access token (lib_...)'],
                    'cookieAuth' => ['type' => 'apiKey', 'in' => 'cookie', 'name' => 'library_session', 'description' => 'Session from api/login; POSTs also need X-CSRF-Token'],
                ],
                'schemas' => [
                    'Error' => $obj(['ok' => ['type' => 'boolean', 'example' => false], 'error' => ['type' => 'object', 'properties' => ['code' => ['type' => 'string', 'example' => 'not_found'], 'message' => ['type' => 'string'], 'status' => ['type' => 'integer']]]]),
                    'Ok' => $obj(['ok' => ['type' => 'boolean']]),
                    'Outcome' => $obj(['ok' => ['type' => 'boolean'], 'message' => ['type' => 'string']]),
                    'Session' => $obj(['user' => ['type' => 'object'], 'csrf_token' => ['type' => 'string']]),
                    'Me' => $obj(['id' => ['type' => 'integer'], 'name' => ['type' => 'string'], 'email' => ['type' => 'string'], 'role' => ['type' => 'string', 'enum' => User::ROLES],
                        'member_code' => ['type' => 'string'], 'csrf_token' => ['type' => 'string'], 'unread_notifications' => ['type' => 'integer']]),
                    'Book' => $obj(['id' => ['type' => 'integer'], 'isbn' => ['type' => 'string'], 'title' => ['type' => 'string'], 'author' => ['type' => 'string'],
                        'publisher' => ['type' => 'string', 'nullable' => true], 'year' => ['type' => 'integer', 'nullable' => true], 'category' => ['type' => 'string', 'nullable' => true],
                        'total_copies' => ['type' => 'integer'], 'available_copies' => ['type' => 'integer'], 'description' => ['type' => 'string', 'nullable' => true], 'cover_url' => ['type' => 'string', 'nullable' => true]]),
                    'BookPage' => $obj(['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Book']], 'meta' => ['type' => 'object']]),
                    'LoanList' => $obj(['data' => ['type' => 'array', 'items' => ['type' => 'object']]]),
                    'Notifications' => $obj(['unread' => ['type' => 'integer'], 'data' => ['type' => 'array', 'items' => ['type' => 'object']]]),
                    'Object' => ['type' => 'object'],
                ],
            ],
        ];
    }
}
