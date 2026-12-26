<?php
require_once("../config/session.php");
require_once("../config/database.php");

if (!crims_admin_is_super()) {
    header("Location: dashboard.php");
    exit();
}

$msg = '';
$msgType = 'success';

// Handle Bulk Delete & Clear All (Primary Admin Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'delete_selected') {
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['log_ids'] ?? [])), fn($v) => $v > 0));
        if (empty($ids)) {
            $msg = 'Please select at least one log entry to delete.';
            $msgType = 'warning';
        } else {
            try {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $del = $conn->prepare("DELETE FROM admin_activity_logs WHERE id IN ($placeholders)");
                $del->execute($ids);
                $msg = 'Deleted ' . $del->rowCount() . ' selected log(s).';
                $msgType = 'danger';
            } catch (PDOException $e) {
                $msg = 'Unable to delete selected logs.';
                $msgType = 'danger';
            }
        }
    } elseif ($action === 'clear_all') {
        try {
            $del = $conn->prepare("DELETE FROM admin_activity_logs");
            $del->execute();
            $msg = 'Cleared all activity logs (' . $del->rowCount() . ' entries).';
            $msgType = 'danger';
        } catch (PDOException $e) {
            $msg = 'Unable to clear logs.';
            $msgType = 'danger';
        }
    }
}

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

$totalLogs = 0;
$todayCount = 0;
$todayLogins = 0;
$totalMutations = 0;
$logs = [];
$tableMissing = false;

try {
    // Only show Sub / Restricted Admin logs (exclude Primary / Super Admin)
    $subJoin = "INNER JOIN admin_access aa ON aa.admin_id = l.admin_id AND aa.is_super_admin = 0";

    $totalLogs      = (int)$conn->query("SELECT COUNT(*) FROM admin_activity_logs l $subJoin")->fetchColumn();
    $todayCount     = (int)$conn->query("SELECT COUNT(*) FROM admin_activity_logs l $subJoin WHERE DATE(l.created_at) = CURDATE()")->fetchColumn();
    $todayLogins    = (int)$conn->query("SELECT COUNT(*) FROM admin_activity_logs l $subJoin WHERE DATE(l.created_at) = CURDATE() AND l.action_type = 'LOGIN'")->fetchColumn();
    $totalMutations = (int)$conn->query("SELECT COUNT(*) FROM admin_activity_logs l $subJoin WHERE l.action_type IN ('CREATE','UPDATE','DELETE')")->fetchColumn();

    $listStmt = $conn->query("
        SELECT l.*
        FROM admin_activity_logs l
        $subJoin
        ORDER BY l.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $logs = $listStmt ? $listStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (PDOException $e) {
    $tableMissing = true;
}

$totalPages = max(1, (int)ceil($totalLogs / $perPage));

function activityBadge(string $type): string {
    switch (strtoupper($type)) {
        case 'LOGIN':  return '<span class="badge bg-info text-dark"><i class="fa-solid fa-right-to-bracket me-1"></i>LOGIN</span>';
        case 'LOGOUT': return '<span class="badge bg-secondary"><i class="fa-solid fa-right-from-bracket me-1"></i>LOGOUT</span>';
        case 'CREATE': return '<span class="badge bg-success"><i class="fa-solid fa-plus me-1"></i>CREATE</span>';
        case 'UPDATE': return '<span class="badge bg-warning text-dark"><i class="fa-solid fa-pen me-1"></i>UPDATE</span>';
        case 'DELETE': return '<span class="badge bg-danger"><i class="fa-solid fa-trash me-1"></i>DELETE</span>';
        case 'EXPORT': return '<span class="badge" style="background:#8b5cf6;color:#fff;"><i class="fa-solid fa-file-pdf me-1"></i>EXPORT</span>';
        default:       return '<span class="badge bg-dark border border-secondary text-white-50"><i class="fa-solid fa-eye me-1"></i>VIEW</span>';
    }
}

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");
?>

<div class="container-fluid px-2 px-md-4 py-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Admin Activity Log
            </h3>
            <small class="text-white-50">Tracks logins, page views, attendance saves, edits, deletes & PDF exports of delegated admin accounts</small>
        </div>
        <div class="d-flex gap-2">
            <?php if ($totalLogs > 0): ?>
            <form method="POST" onsubmit="return confirm('Clear ALL activity logs permanently?');">
                <?= crims_csrf_field() ?>
                <input type="hidden" name="action" value="clear_all">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="fa-solid fa-trash-can me-1"></i>Clear All
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($tableMissing): ?>
        <div class="alert alert-warning">
            Activity Log table not found yet. Please import <code>database/migration_admin_activity.sql</code> in phpMyAdmin.
        </div>
    <?php endif; ?>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Total Logs</div>
                <div class="fs-3 fw-bold text-white"><?= $totalLogs ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Today's Activities</div>
                <div class="fs-3 fw-bold text-primary"><?= $todayCount ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Today's Logins</div>
                <div class="fs-3 fw-bold text-success"><?= $todayLogins ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Creates / Edits / Deletes</div>
                <div class="fs-3 fw-bold text-warning"><?= $totalMutations ?></div>
            </div>
        </div>
    </div>

    <!-- Bulk Delete + Logs Table -->
    <form method="POST" id="bulkDeleteForm" onsubmit="return confirmBulkDelete();">
        <?= crims_csrf_field() ?>
        <input type="hidden" name="action" value="delete_selected">

        <div class="card border-0 rounded-4 overflow-hidden">
            <div class="card-header py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-white small">Activity History</span>
                    <span class="badge bg-primary" style="color:#101C2C;" id="selectedCountBadge">0 Selected</span>
                </div>
                <button type="submit" class="btn btn-sm btn-danger" id="btnDeleteSelected" disabled>
                    <i class="fa-solid fa-trash me-1"></i>Delete Selected
                </button>
            </div>
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:38px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllLogs" title="Select All">
                                </th>
                                <th class="text-nowrap">Date & Time</th>
                                <th>Admin</th>
                                <th>Action</th>
                                <th>Module</th>
                                <th>Activity Details</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)): ?>
                                <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input log-chk" name="log_ids[]" value="<?= (int)$l['id'] ?>">
                                    </td>
                                    <td class="text-nowrap small">
                                        <div class="fw-semibold text-white"><?= date('d M Y', strtotime($l['created_at'])) ?></div>
                                        <div class="text-white-50" style="font-size:0.75rem;"><?= date('h:i:s A', strtotime($l['created_at'])) ?></div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-bold text-white small"><?= htmlspecialchars($l['admin_name'] ?: 'Admin #' . $l['admin_id']) ?></div>
                                        <div class="text-white-50" style="font-size:0.73rem;">@<?= htmlspecialchars($l['admin_username']) ?></div>
                                    </td>
                                    <td class="text-nowrap"><?= activityBadge((string)$l['action_type']) ?></td>
                                    <td class="text-nowrap"><span class="badge bg-secondary"><?= htmlspecialchars($l['module']) ?></span></td>
                                    <td class="small text-white" style="max-width:420px;word-break:break-word;">
                                        <?= htmlspecialchars($l['description']) ?>
                                    </td>
                                    <td class="text-nowrap small text-white-50"><?= htmlspecialchars($l['ip_address']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-white-50 py-4">No sub-admin activity logs found yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <nav class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small class="text-white-50">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalLogs ?> entries)</small>
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<script>
const selectAllEl = document.getElementById('selectAllLogs');
const rowChks = () => Array.from(document.querySelectorAll('.log-chk'));
const btnDel = document.getElementById('btnDeleteSelected');
const badgeCnt = document.getElementById('selectedCountBadge');

function updateSelectionUI() {
    const chks = rowChks();
    const checkedCount = chks.filter(c => c.checked).length;
    badgeCnt.textContent = checkedCount + ' Selected';
    btnDel.disabled = checkedCount === 0;
    if (selectAllEl) {
        selectAllEl.checked = chks.length > 0 && checkedCount === chks.length;
    }
}

if (selectAllEl) {
    selectAllEl.addEventListener('change', function() {
        rowChks().forEach(c => { c.checked = this.checked; });
        updateSelectionUI();
    });
}
document.addEventListener('change', function(e) {
    if (e.target && e.target.classList.contains('log-chk')) {
        updateSelectionUI();
    }
});

function confirmBulkDelete() {
    const count = rowChks().filter(c => c.checked).length;
    if (count === 0) return false;
    return confirm('Delete ' + count + ' selected log(s)?');
}
</script>

<?php include("../includes/footer.php"); ?>
