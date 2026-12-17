<?php
use App\Models\AuditLog;

$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'last_page' => 1];
$stats = $stats ?? [];
$options = $options ?? [];
$filters = $filters ?? [];
$isSuperAdmin = !empty($isSuperAdmin);
$exportLimit = (int) ($exportLimit ?? 0);
$number = static fn($value): string => number_format((int) $value, 0, ',', ' ');
$link = static fn(string $path, array $extra = []): string => url($path) . '?' . http_build_query(array_merge($filters, $extra));
$actionsByModule = [];
foreach (AuditLog::ACTIONS as $action => $meta) {
    $actionsByModule[$meta[1]][$action] = $meta[0];
}
?>

<div class="module-header module-header-rich">
    <div>
        <span class="dashboard-section-kicker">Traçabilité</span>
        <h1 class="page-title">Journal d’activité</h1>
        <p><?= $isSuperAdmin ? 'Qui a fait quoi, et quand, sur toute la plateforme.' : 'Qui a fait quoi, et quand, dans votre entreprise.' ?></p>
    </div>
    <div class="module-header-actions">
        <a class="btn btn-outline" href="<?= e($link('/logs/export')) ?>" title="<?= e($number($exportLimit)) ?> lignes au maximum"><?= icon('download') ?><span>Exporter (CSV)</span></a>
    </div>
</div>

<div class="user-stat-grid">
    <article class="user-stat-card is-primary"><span class="user-stat-icon"><?= icon('layers') ?></span><div><small>Actions</small><strong><?= e($number($stats['total'] ?? 0)) ?></strong><p>Pour les filtres choisis</p></div></article>
    <article class="user-stat-card is-info"><span class="user-stat-icon"><?= icon('users') ?></span><div><small>Utilisateurs</small><strong><?= e($number($stats['users'] ?? 0)) ?></strong><p>Comptes à l’origine d’une action</p></div></article>
    <article class="user-stat-card is-danger"><span class="user-stat-icon"><?= icon('lock') ?></span><div><small>Échecs de connexion</small><strong><?= e($number($stats['failed'] ?? 0)) ?></strong><p>Identifiants refusés</p></div></article>
    <article class="user-stat-card is-danger"><span class="user-stat-icon"><?= icon('alert') ?></span><div><small>Suppressions</small><strong><?= e($number($stats['deleted'] ?? 0)) ?></strong><p>Éléments supprimés ou archivés</p></div></article>
</div>

<form class="employee-filter-bar log-filter-bar" method="get" action="<?= e(url('/logs')) ?>">
    <div class="topbar-search employee-search"><?= icon('search') ?><input type="search" name="q" maxlength="100" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nom, email ou adresse IP" aria-label="Rechercher"></div>
    <?php if ($isSuperAdmin): ?>
        <select class="form-select" name="company_id" aria-label="Entreprise">
            <option value="">Toutes les entreprises</option>
            <?php foreach ($options['companies'] ?? [] as $company): ?>
                <option value="<?= e($company['id']) ?>" <?= (int) ($filters['company_id'] ?? 0) === (int) $company['id'] ? 'selected' : '' ?>><?= e($company['name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <select class="form-select" name="user_id" aria-label="Utilisateur">
        <option value="">Tous les utilisateurs</option>
        <?php foreach ($options['users'] ?? [] as $user): ?>
            <option value="<?= e($user['id']) ?>" <?= (int) ($filters['user_id'] ?? 0) === (int) $user['id'] ? 'selected' : '' ?>><?= e($user['last_name'] . ' ' . $user['first_name'] . ($user['deleted_at'] !== null ? ' (supprimé)' : '')) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="form-select" name="action" aria-label="Action">
        <option value="">Toutes les actions</option>
        <?php foreach (AuditLog::MODULES as $module => $label): ?>
            <optgroup label="<?= e($label) ?>">
                <option value="module:<?= e($module) ?>" <?= ($filters['action'] ?? '') === 'module:' . $module ? 'selected' : '' ?>><?= e($label) ?> : tout</option>
                <?php foreach ($actionsByModule[$module] ?? [] as $action => $actionLabel): ?>
                    <option value="<?= e($action) ?>" <?= ($filters['action'] ?? '') === $action ? 'selected' : '' ?>><?= e($actionLabel) ?></option>
                <?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
    </select>
    <input class="form-control" type="date" name="from" value="<?= e($filters['from'] ?? '') ?>" aria-label="Du" title="Du">
    <input class="form-control" type="date" name="to" value="<?= e($filters['to'] ?? '') ?>" aria-label="Au" title="Au">
    <button class="btn btn-outline" type="submit"><?= icon('filter') ?><span>Filtrer</span></button>
</form>

<section class="card company-table-card erp-table-card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table" data-no-datatable>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Utilisateur</th>
                    <?php if ($isSuperAdmin): ?><th>Entreprise</th><?php endif; ?>
                    <th>Action</th>
                    <th>Détails</th>
                    <th>Adresse IP</th>
                    <th class="w-1"><span class="visually-hidden">Détail</span></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result['rows'] === []): ?>
                    <tr><td colspan="<?= $isSuperAdmin ? 7 : 6 ?>" class="text-secondary">Aucune activité pour ces filtres. Élargissez la période ou retirez un filtre.</td></tr>
                <?php endif; ?>
                <?php foreach ($result['rows'] as $row): ?>
                    <?php
                    $time = strtotime($row['created_at']);
                    $actor = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    ?>
                    <tr>
                        <td class="text-nowrap"><strong><?= e(date('d/m/Y', $time)) ?></strong><span class="d-block text-secondary"><?= e(date('H:i:s', $time)) ?></span></td>
                        <td><strong><?= e($actor !== '' ? $actor : 'Inconnu') ?></strong><?php if (!empty($row['role_name'])): ?><span class="d-block text-secondary"><?= e($row['role_name']) ?></span><?php endif; ?></td>
                        <?php if ($isSuperAdmin): ?><td><?= e($row['company_name'] ?? '-') ?></td><?php endif; ?>
                        <td><span class="badge bg-<?= e($row['tone']) ?>-lt"><?= e($row['action_label']) ?></span><span class="d-block text-secondary"><?= e($row['module_label']) ?></span></td>
                        <td class="log-details">
                            <?php foreach ($row['details'] as $detail): ?><div><span class="text-secondary"><?= e($detail['label']) ?> :</span> <?= e($detail['value']) ?></div><?php endforeach; ?>
                            <?php if ($row['details'] === []): ?><span class="text-secondary">-</span><?php endif; ?>
                        </td>
                        <td class="text-nowrap" title="<?= e($row['user_agent'] ?? '') ?>"><?= e($row['ip_address'] ?? '-') ?></td>
                        <td><button class="btn btn-sm btn-outline" type="button" data-log-open="<?= e($row['id']) ?>"><?= icon('file') ?><span>Voir</span></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="attendance-table-pagination">
        <span>Page <?= e($number($result['page'])) ?> sur <?= e($number($result['last_page'])) ?> · <?= e($number($result['total'])) ?> action(s)</span>
        <div>
            <?php if ($result['page'] > 1): ?><a class="btn btn-sm btn-outline" href="<?= e($link('/logs', ['page' => $result['page'] - 1])) ?>">Précédent</a><?php endif; ?>
            <?php if ($result['page'] < $result['last_page']): ?><a class="btn btn-sm btn-outline" href="<?= e($link('/logs', ['page' => $result['page'] + 1])) ?>">Suivant</a><?php endif; ?>
        </div>
    </div>
</section>

<div class="user-modal log-modal" data-log-modal data-url="<?= e(url('/logs/show')) ?>" aria-hidden="true">
    <div class="user-modal-backdrop" data-log-close></div>
    <section class="user-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="log-modal-title">
        <div class="user-modal-header">
            <div class="user-modal-heading">
                <span class="user-modal-heading-icon"><?= icon('clock') ?></span>
                <div>
                    <span class="dashboard-section-kicker">Détail de l’action</span>
                    <h2 id="log-modal-title" data-log-title></h2>
                </div>
            </div>
            <button class="btn btn-icon" type="button" data-log-close aria-label="Fermer"><?= icon('x') ?></button>
        </div>
        <div class="user-modal-body" data-log-body aria-live="polite"></div>
    </section>
</div>
<script src="<?= e(asset('js/logs.js')) ?>"></script>
