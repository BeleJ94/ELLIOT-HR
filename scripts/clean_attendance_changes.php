<?php

declare(strict_types=1);

/**
 * Supprime de attendance_changes les modifications qui n'ont rien change.
 *
 * Simulation : php scripts/clean_attendance_changes.php
 * Nettoyage  : php scripts/clean_attendance_changes.php --apply --backup-dir=/chemin/hors/du/site
 *
 * Si mysqldump n'est pas dans le PATH : MYSQLDUMP=/chemin/mysqldump php scripts/...
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');

require APP_PATH . '/Helpers/functions.php';
load_env(BASE_PATH . '/.env');

spl_autoload_register(static function (string $className): void {
    if (strncmp('App\\', $className, 4) === 0) {
        $file = APP_PATH . '/' . str_replace('\\', '/', substr($className, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Core\Database;

function stop(string $message): void
{
    fwrite(STDERR, "ARRET : {$message}\n");
    exit(1);
}

function countRows(): int
{
    return (int) Database::query('SELECT COUNT(*) FROM attendance_changes')->fetchColumn();
}

function tableSize(): string
{
    Database::query('ANALYZE TABLE attendance_changes')->fetchAll();
    return Database::query(
        "SELECT ROUND((data_length + index_length) / 1048576, 1) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'attendance_changes'"
    )->fetchColumn() . ' Mo';
}

function isUnchanged(?string $old, ?string $new): bool
{
    $old = json_decode($old ?? '', true);
    $new = json_decode($new ?? '', true);
    if (!is_array($old) || !is_array($new)) {
        return false;
    }
    foreach (['check_in', 'check_out', 'status', 'notes'] as $field) {
        $before = (string) ($old[$field] ?? '');
        $after = (string) ($new[$field] ?? '');
        if ($field === 'check_in' || $field === 'check_out') {
            $before = substr($before, 0, 5);
            $after = substr($after, 0, 5);
        }
        if ($before !== $after) {
            return false;
        }
    }
    return true;
}

$options = getopt('', ['apply', 'backup-dir:']);
$apply = isset($options['apply']);
$config = require CONFIG_PATH . '/database.php';

if (!method_exists(\App\Models\Attendance::class, 'hasChanges')) {
    stop('la correction de saveBulk n\'est pas deployee ; la table regonflerait.');
}

$total = countRows();
$maxId = (int) Database::query('SELECT COALESCE(MAX(id), 0) FROM attendance_changes')->fetchColumn();
echo "Base : {$config['database']}\nHistorique : {$total} lignes, " . tableSize() . "\n";

$ids = [];
$lastId = 0;
while ($rows = Database::query(
    "SELECT id, old_values, new_values FROM attendance_changes
     WHERE action = 'attendance_updated' AND COALESCE(TRIM(reason), '') = ''
     AND id > :last_id AND id <= :max_id ORDER BY id LIMIT 5000",
    ['last_id' => $lastId, 'max_id' => $maxId]
)->fetchAll()) {
    foreach ($rows as $row) {
        $lastId = (int) $row['id'];
        if (isUnchanged($row['old_values'], $row['new_values'])) {
            $ids[] = $lastId;
        }
    }
}
echo 'Lignes sans changement : ' . count($ids) . "\n";

if (!$apply) {
    echo "Simulation : rien n'a ete modifie.\n";
    exit(0);
}
if ($ids === []) {
    echo "Rien a nettoyer.\n";
    exit(0);
}

// La sauvegarde contient des donnees personnelles : jamais dans le dossier du site.
$dir = realpath((string) ($options['backup-dir'] ?? ''));
if (empty($options['backup-dir']) || $dir === false || !is_dir($dir) || !is_writable($dir)) {
    stop('indiquez --backup-dir=DOSSIER, existant et accessible en ecriture.');
}
if (strpos($dir . DIRECTORY_SEPARATOR, realpath(BASE_PATH) . DIRECTORY_SEPARATOR) === 0) {
    stop('le dossier de sauvegarde doit etre hors du dossier du site.');
}
$file = $dir . DIRECTORY_SEPARATOR . $config['database'] . '_attendance_changes_' . date('Ymd_His') . '.sql';

umask(0077);
putenv('MYSQL_PWD=' . $config['password']);
$command = escapeshellarg(getenv('MYSQLDUMP') ?: 'mysqldump')
    . ' --single-transaction --skip-extended-insert --no-tablespaces --default-character-set=utf8mb4'
    . ' -h ' . escapeshellarg((string) $config['host'])
    . ' -P ' . (int) $config['port']
    . ' -u ' . escapeshellarg((string) $config['username'])
    . ' --result-file=' . escapeshellarg($file)
    . ' ' . escapeshellarg((string) $config['database']) . ' attendance_changes';
exec($command, $output, $exitCode);
putenv('MYSQL_PWD');
if ($exitCode !== 0 || !is_file($file)) {
    stop("mysqldump a echoue (code {$exitCode}). Rien n'a ete supprime.");
}

$saved = 0;
$lastLine = '';
$handle = fopen($file, 'r');
while (($line = fgets($handle)) !== false) {
    if (strncmp($line, 'INSERT INTO', 11) === 0) {
        $saved++;
    }
    if (trim($line) !== '') {
        $lastLine = $line;
    }
}
fclose($handle);
if ($saved < $total || strpos($lastLine, 'Dump completed') === false) {
    stop("sauvegarde incomplete ({$saved}/{$total}). Rien n'a ete supprime.");
}
echo "Sauvegarde verifiee : {$file} ({$saved} lignes)\n";

Database::beginTransaction();
try {
    $deleted = 0;
    foreach (array_chunk($ids, 5000) as $chunk) {
        $deleted += Database::query(
            'DELETE FROM attendance_changes WHERE id IN (' . implode(',', $chunk) . ')'
        )->rowCount();
    }
    if ($deleted !== count($ids)) {
        throw new RuntimeException("{$deleted} lignes supprimees au lieu de " . count($ids));
    }
    Database::commit();
} catch (Throwable $exception) {
    Database::rollBack();
    stop('suppression annulee : ' . $exception->getMessage());
}

echo "Supprimees : {$deleted}\nCompactage...\n";
foreach (Database::query('OPTIMIZE TABLE attendance_changes')->fetchAll() as $row) {
    echo '  ' . $row['Msg_type'] . ' : ' . $row['Msg_text'] . "\n";
}
echo 'Resultat : ' . countRows() . ' lignes, ' . tableSize() . "\n";
