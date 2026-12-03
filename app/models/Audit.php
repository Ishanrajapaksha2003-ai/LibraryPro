<?php
/** Audit trail: who did what, when, from where. Written by the models so web, API and CLI actions are all captured. */
class Audit
{
    public static function log(string $action, string $entity = '', ?int $entityId = null, string $details = ''): void
    {
        $user = current_user();
        if (strpos($action, 'auth.') !== 0) {
            Cache::bump();          // any data change invalidates cached dashboards / analytics
        }
        try {
            Database::run(
                'INSERT INTO audit_log (user_id, user_name, action, entity, entity_id, details, ip, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$user['id'] ?? null, $user['full_name'] ?? 'System', $action, $entity, $entityId, mb_substr($details, 0, 400), client_ip(), date('Y-m-d H:i:s')]
            );
        } catch (PDOException $ex) {
            // auditing must never break the business action
        }
    }

    public static function search(string $action = '', string $q = '', int $page = 1, int $perPage = 15): array
    {
        $where = ['1=1'];
        $p = [];
        if ($action !== '') {
            $where[] = 'action = ?';
            $p[] = $action;
        }
        if ($q !== '') {
            $where[] = '(user_name LIKE ? OR details LIKE ?)';
            array_push($p, "%$q%", "%$q%");
        }
        $clause = ' WHERE ' . implode(' AND ', $where);
        $total = (int) Database::scalar('SELECT COUNT(*) FROM audit_log' . $clause, $p);
        $limit = (int) $perPage;
        $offset = (max(1, $page) - 1) * $limit;
        $rows = Database::all('SELECT * FROM audit_log' . $clause . " ORDER BY id DESC LIMIT $limit OFFSET $offset", $p);
        return [$rows, $total];
    }

    public static function actions(): array
    {
        return array_column(Database::all('SELECT DISTINCT action FROM audit_log ORDER BY action'), 'action');
    }
}
