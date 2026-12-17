<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    private const EXPORT_LIMIT = 10000;

    private AuditLog $logs;

    public function __construct()
    {
        $this->logs = new AuditLog();
    }

    public function index(): void
    {
        $scope = $this->companyScope();
        $filters = $this->filters();

        $this->view('logs.index', [
            'title' => 'Journal d’activité',
            'result' => $this->logs->page($scope, $filters, (int) ($_GET['page'] ?? 1)),
            'stats' => $this->logs->stats($scope, $filters),
            'options' => $this->logs->options($scope),
            'filters' => $filters,
            'isSuperAdmin' => $scope === null,
            'exportLimit' => self::EXPORT_LIMIT,
        ]);
    }

    public function show(): void
    {
        $entry = $this->logs->detail((int) ($_GET['id'] ?? 0), $this->companyScope());
        if ($entry === null) {
            $this->json(['success' => false, 'message' => 'Cette action est introuvable ou hors de votre périmètre.'], 404);
            return;
        }

        $this->json(['success' => true, 'entry' => $entry]);
    }

    public function export(): void
    {
        $scope = $this->companyScope();
        $rows = $this->logs->exportRows($scope, $this->filters(), self::EXPORT_LIMIT);
        Auth::log('audit_logs_exported', $scope, Auth::id(), ['rows' => count($rows)]);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="journal-activite-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: private, no-store');

        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Date', 'Utilisateur', 'Email', 'Entreprise', 'Module', 'Action', 'Détails', 'Adresse IP'], ';', '"', '');
        foreach ($rows as $row) {
            $details = implode(' | ', array_map(
                static fn(array $detail): string => $detail['label'] . ' : ' . $detail['value'],
                $row['details']
            ));
            fputcsv($output, array_map([$this, 'csvCell'], [
                date('d/m/Y H:i:s', strtotime($row['created_at'])),
                trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Inconnu',
                $row['user_email'] ?? '',
                $row['company_name'] ?? '',
                $row['module_label'],
                $row['action_label'],
                $details,
                $row['ip_address'] ?? '',
            ]), ';', '"', '');
        }
        fclose($output);
    }

    /** Empeche un tableur d'executer comme formule un texte saisi par un tiers. */
    private function csvCell($value): string
    {
        $value = (string) $value;

        return $value !== '' && strpos("=+-@\t\r", $value[0]) !== false ? "'" . $value : $value;
    }

    private function filters(): array
    {
        $text = static fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        $date = static function (string $key, string $default) use ($text): string {
            if (!isset($_GET[$key])) {
                return $default;
            }
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $text($key));
            return $parsed && $parsed->format('Y-m-d') === $text($key) ? $text($key) : '';
        };

        return [
            'q' => mb_substr($text('q'), 0, 100),
            'company_id' => (int) $text('company_id'),
            'user_id' => (int) $text('user_id'),
            'action' => $text('action'),
            'from' => $date('from', date('Y-m-d', strtotime('-30 days'))),
            'to' => $date('to', ''),
        ];
    }

    private function companyScope(): ?int
    {
        $user = Auth::user() ?? [];

        return ($user['role_slug'] ?? '') === 'super-admin' ? null : (int) ($user['company_id'] ?? 0);
    }
}
