<?php

namespace App\Core;

use Throwable;

/**
 * Retient les donnees ecrites pendant la requete HTTP afin que Auth::log puisse
 * enregistrer les valeurs avant / apres. Alimente par Database::query.
 *
 * L'etat final n'est relu qu'au moment du journal : une transaction annulee ne
 * laisse donc aucune trace, et lastInsertId() n'est jamais perturbe.
 */
class AuditTrail
{
    private const TABLES = [
        'attendance', 'branches', 'companies', 'contracts', 'declarations', 'departments', 'employees',
        'employee_documents', 'leave_requests', 'leave_types', 'medical_claims', 'medical_coverage_settings',
        'medical_dependents', 'medical_providers', 'medical_requests', 'payroll_items', 'payroll_periods',
        'positions', 'social_contribution_settings', 'subscriptions', 'tax_settings', 'training_attendance',
        'training_courses', 'training_participants', 'training_sessions', 'users',
    ];

    /** Colonnes techniques, sans interet pour le lecteur du journal. */
    private const IGNORED = ['id', 'created_at', 'updated_at', 'deleted_at', 'last_login_at', 'remember_token', 'generated_at'];

    /** Colonnes dont on signale la modification sans jamais en garder la valeur. */
    private const HIDDEN = ['password', 'photo_path', 'pdf_path', 'file_path', 'proof_path', 'signed_contract_path'];

    private const MAX_ROWS = 150;
    private const MAX_BYTES = 50000;

    /** "table:id" => ligne avant modification, ou null si elle vient d'etre creee */
    private static array $rows = [];

    /** A appeler avant l'execution d'une requete. */
    public static function before(string $sql, array $params): void
    {
        // Seules les ecritures ciblant une ligne precise decrivent une saisie de l'utilisateur.
        if (preg_match('/^\s*(?:UPDATE|DELETE\s+FROM)\s+`?(\w+)`?\s.*?\bWHERE\b.*?\bid`?\s*=\s*:(\w+)/is', $sql, $match)
            && isset($params[$match[2]])) {
            self::watch($match[1], (int) $params[$match[2]]);
        }
    }

    /** A appeler apres l'execution d'une requete. */
    public static function after(string $sql, int $affected): void
    {
        if ($affected !== 1 || !preg_match('/^\s*INSERT\s+(?:IGNORE\s+)?INTO\s+`?(\w+)`?/i', $sql, $match)
            || !in_array($match[1], self::TABLES, true) || count(self::$rows) >= self::MAX_ROWS) {
            return;
        }

        $id = (int) Database::connection()->lastInsertId();
        $key = $match[1] . ':' . $id;
        if ($id > 0 && !array_key_exists($key, self::$rows)) {
            self::$rows[$key] = null;
        }
    }

    /** Memorise l'etat actuel d'une ligne qui va etre modifiee. */
    public static function watch(string $table, int $id): void
    {
        $key = $table . ':' . $id;
        if ($id <= 0 || !in_array($table, self::TABLES, true)
            || array_key_exists($key, self::$rows) || count(self::$rows) >= self::MAX_ROWS) {
            return;
        }

        try {
            $row = self::read($table, $id);
            if ($row !== null) {
                self::$rows[$key] = $row;
            }
        } catch (Throwable $exception) {
            // Le journal ne doit jamais empecher un enregistrement.
            error_log($exception->getMessage());
        }
    }

    /**
     * Rend les modifications effectives et vide la memoire.
     * null : aucune donnee suivie ; [] : enregistrement sans changement.
     */
    public static function take(?int $companyId): ?array
    {
        $rows = self::$rows;
        self::$rows = [];
        if ($rows === []) {
            return null;
        }

        $changes = [];
        $size = 0;
        foreach ($rows as $key => $before) {
            [$table, $id] = explode(':', $key);
            $after = self::read($table, (int) $id);
            $change = self::compare($table, (int) $id, $before, $after);
            if ($change === null) {
                continue;
            }

            // Ne jamais exposer a une entreprise une ligne appartenant a une autre.
            $owner = $table === 'companies' ? $id : (($after ?? $before)['company_id'] ?? null);
            if ($companyId !== null && $owner !== null && (int) $owner !== $companyId) {
                continue;
            }

            $size += strlen((string) json_encode($change, JSON_UNESCAPED_UNICODE));
            if ($size > self::MAX_BYTES) {
                break;
            }
            $changes[] = $change;
        }

        return $changes;
    }

    private static function compare(string $table, int $id, ?array $before, ?array $after): ?array
    {
        $existed = $before !== null && ($before['deleted_at'] ?? null) === null;
        $exists = $after !== null && ($after['deleted_at'] ?? null) === null;
        if (!$existed && !$exists) {
            return null;
        }

        $fields = [];
        foreach (array_keys($after ?? $before) as $column) {
            if (in_array($column, self::IGNORED, true)) {
                continue;
            }
            $old = $existed ? self::value($before[$column] ?? null) : null;
            $new = $exists ? self::value($after[$column] ?? null) : null;
            if ($old === $new) {
                continue;
            }
            $fields[$column] = in_array($column, self::HIDDEN, true)
                ? [$old === null ? null : '*', $new === null ? null : '*']
                : [$old, $new];
        }

        $row = $after ?? $before;

        return $fields === [] ? null : [
            'table' => $table,
            'id' => $id,
            // De quoi nommer la ligne quand seuls quelques champs ont change.
            'employee_id' => $row['employee_id'] ?? null,
            'name' => $row['name'] ?? $row['invoice_number'] ?? null,
            'operation' => $existed ? ($exists ? 'update' : 'delete') : 'create',
            'fields' => $fields,
        ];
    }

    private static function value($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return mb_strlen($value) > 1000 ? mb_substr($value, 0, 1000) . '...' : $value;
    }

    private static function read(string $table, int $id): ?array
    {
        return Database::query("SELECT * FROM `{$table}` WHERE id = :id", ['id' => $id])->fetch() ?: null;
    }
}
