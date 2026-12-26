<?php
require_once("../config/session.php");
require_once("../config/database.php");

if (!crims_admin_is_super()) {
    header("Location: dashboard.php");
    exit();
}

$permGroups = crims_admin_permission_groups();
$allModules = crims_admin_all_modules();
$currentAdminId = (int)$_SESSION['admin_id'];
$msg = '';
$msgType = 'success';
$editRow = null;

// Handle POST Actions (Add, Edit Any Admin + Password Change, Toggle Active, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'create_admin') {
        $full_name = trim((string)($_POST['full_name'] ?? ''));
        $username  = trim((string)($_POST['username'] ?? ''));
        $password  = (string)($_POST['password'] ?? '');
        $perms     = array_values(array_intersect(array_keys($allModules), (array)($_POST['permissions'] ?? [])));

        if ($full_name === '' || $username === '' || strlen($password) < 4) {
            $msg = 'Full Name, Username, and Password (min 4 characters) are required.';
            $msgType = 'danger';
        } elseif (empty($perms)) {
            $msg = 'Please select at least one module permission.';
            $msgType = 'warning';
        } else {
            $chk = $conn->prepare("SELECT id FROM admins WHERE username = ? LIMIT 1");
            $chk->execute([$username]);
            if ($chk->fetch()) {
                $msg = 'Username already exists. Please choose another.';
                $msgType = 'danger';
            } else {
                try {
                    $conn->beginTransaction();
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $conn->prepare("INSERT INTO admins (full_name, username, password) VALUES (?, ?, ?)");
                    $ins->execute([$full_name, $username, $hash]);
                    $newId = (int)$conn->lastInsertId();

                    $insAcc = $conn->prepare("INSERT INTO admin_access (admin_id, is_super_admin, is_active, permissions) VALUES (?, 0, 1, ?)");
                    $insAcc->execute([$newId, json_encode($perms)]);
                    $conn->commit();
                    $msg = 'Admin account created with selected permissions!';
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) { $conn->rollBack(); }
                    error_log('Create admin access error: ' . $e->getMessage());
                    $msg = 'Unable to create account. Please try again.';
                    $msgType = 'danger';
                }
            }
        }
    } elseif ($action === 'update_admin') {
        $targetId  = (int)($_POST['admin_id'] ?? 0);
        $full_name = trim((string)($_POST['full_name'] ?? ''));
        $username  = trim((string)($_POST['username'] ?? ''));
        $newPass   = (string)($_POST['new_password'] ?? '');
        $perms     = array_values(array_intersect(array_keys($allModules), (array)($_POST['permissions'] ?? [])));
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($targetId <= 0) {
            $msg = 'Invalid admin account selected.';
            $msgType = 'danger';
        } elseif ($full_name === '' || $username === '') {
            $msg = 'Full Name and Username are required.';
            $msgType = 'danger';
        } elseif ($newPass !== '' && strlen($newPass) < 4) {
            $msg = 'New Password must be at least 4 characters.';
            $msgType = 'danger';
        } else {
            $chk = $conn->prepare("SELECT id FROM admins WHERE username = ? AND id != ? LIMIT 1");
            $chk->execute([$username, $targetId]);
            if ($chk->fetch()) {
                $msg = 'Username already taken by another account.';
                $msgType = 'danger';
            } else {
                // Check if target is a Primary/Super Admin
                $tStmt = $conn->prepare("SELECT COALESCE(aa.is_super_admin, 1) AS is_super_admin FROM admins a LEFT JOIN admin_access aa ON aa.admin_id = a.id WHERE a.id = ? LIMIT 1");
                $tStmt->execute([$targetId]);
                $tRow = $tStmt->fetch(PDO::FETCH_ASSOC);
                $targetIsSuper = ($tRow && (int)$tRow['is_super_admin'] === 1);

                try {
                    $conn->beginTransaction();
                    if ($newPass !== '') {
                        $hash = password_hash($newPass, PASSWORD_DEFAULT);
                        $conn->prepare("UPDATE admins SET full_name = ?, username = ?, password = ? WHERE id = ?")->execute([$full_name, $username, $hash, $targetId]);
                    } else {
                        $conn->prepare("UPDATE admins SET full_name = ?, username = ? WHERE id = ?")->execute([$full_name, $username, $targetId]);
                    }

                    // Keep current session display name synced if editing own account
                    if ($targetId === $currentAdminId) {
                        $_SESSION['admin_name'] = $full_name;
                    }

                    // Only update restricted permissions/active status for non-super accounts
                    if (!$targetIsSuper) {
                        $conn->prepare("
                            INSERT INTO admin_access (admin_id, is_super_admin, is_active, permissions)
                            VALUES (?, 0, ?, ?)
                            ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), permissions = VALUES(permissions)
                        ")->execute([$targetId, $isActive, json_encode($perms)]);
                    }

                    $conn->commit();
                    $msg = $newPass !== ''
                        ? 'Admin account and password updated successfully!'
                        : 'Admin account updated successfully!';
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) { $conn->rollBack(); }
                    error_log('Update admin access error: ' . $e->getMessage());
                    $msg = 'Unable to update account.';
                    $msgType = 'danger';
                }
            }
        }
    } elseif ($action === 'toggle_status') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        if ($targetId > 0 && $targetId !== $currentAdminId) {
            $conn->prepare("UPDATE admin_access SET is_active = IF(is_active = 1, 0, 1) WHERE admin_id = ? AND is_super_admin = 0")->execute([$targetId]);
            $msg = 'Account status updated!';
        }
    } elseif ($action === 'delete_admin') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        if ($targetId > 0 && $targetId !== $currentAdminId) {
            // Only delete non-super-admin accounts
            $chkSuper = $conn->prepare("SELECT is_super_admin FROM admin_access WHERE admin_id = ? LIMIT 1");
            $chkSuper->execute([$targetId]);
            $rowAcc = $chkSuper->fetch(PDO::FETCH_ASSOC);
            if ($rowAcc && (int)$rowAcc['is_super_admin'] === 0) {
                $conn->prepare("DELETE FROM admins WHERE id = ?")->execute([$targetId]);
                $msg = 'Account deleted successfully!';
                $msgType = 'warning';
            }
        }
    }
}

// Edit mode (supports BOTH Primary/Super Admin and Restricted Admin)
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId > 0) {
    $eStmt = $conn->prepare("
        SELECT a.id, a.full_name, a.username,
               COALESCE(aa.is_super_admin, 1) AS is_super_admin,
               COALESCE(aa.is_active, 1) AS is_active,
               aa.permissions
        FROM admins a
        LEFT JOIN admin_access aa ON aa.admin_id = a.id
        WHERE a.id = ? LIMIT 1
    ");
    $eStmt->execute([$editId]);
    $row = $eStmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $row['is_super_bool'] = ((int)$row['is_super_admin'] === 1);
        $row['perms_arr'] = $row['is_super_bool']
            ? array_keys($allModules)
            : (json_decode((string)($row['permissions'] ?? '[]'), true) ?: []);
        $editRow = $row;
    }
}

$adminsList = $conn->query("
    SELECT a.id, a.full_name, a.username, a.created_at,
           COALESCE(aa.is_super_admin, 1) AS is_super_admin,
           COALESCE(aa.is_active, 1) AS is_active,
           aa.permissions
    FROM admins a
    LEFT JOIN admin_access aa ON aa.admin_id = a.id
    ORDER BY a.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");
?>

<div class="container-fluid px-2 px-md-4 py-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-user-shield text-primary me-2"></i>Admin Access Management
            </h3>
            <small class="text-white-50">Create & edit admin logins, change passwords, and control exact module/action permissions</small>
        </div>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Create / Edit Admin Form -->
        <div class="col-lg-5">
            <div class="card border-0 rounded-4 overflow-hidden">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white">
                        <i class="fa-solid <?= $editRow ? 'fa-pen-to-square' : 'fa-user-plus' ?> text-primary me-2"></i>
                        <?php if ($editRow): ?>
                            <?= $editRow['is_super_bool'] ? 'Edit Primary Admin & Password' : 'Edit Admin Account & Permissions' ?>
                        <?php else: ?>
                            Create New Admin Login
                        <?php endif; ?>
                    </h6>
                    <?php if ($editRow): ?>
                        <a href="manage_admins.php" class="btn btn-sm btn-outline-primary py-0 px-2">Cancel</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-4">
                    <form method="POST" autocomplete="off">
                        <?= crims_csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $editRow ? 'update_admin' : 'create_admin' ?>">
                        <?php if ($editRow): ?>
                            <input type="hidden" name="admin_id" value="<?= (int)$editRow['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-white small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($editRow['full_name'] ?? '') ?>" placeholder="e.g. Office Operator" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-white small">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($editRow['username'] ?? '') ?>" placeholder="Login username" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-white small">
                                <?= $editRow ? 'New Password (Optional)' : 'Password *' ?>
                            </label>
                            <div class="input-group">
                                <input type="password" id="adminPassInput" name="<?= $editRow ? 'new_password' : 'password' ?>" class="form-control" minlength="4" placeholder="<?= $editRow ? 'Leave blank to keep current password' : 'Min 4 characters' ?>" <?= $editRow ? '' : 'required' ?>>
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassVisibility()" title="Show/Hide Password">
                                    <i class="fa-solid fa-eye" id="passEyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <?php if ($editRow && !$editRow['is_super_bool']): ?>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="admActive" <?= ((int)$editRow['is_active'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small text-white fw-semibold" for="admActive">Account Active</label>
                        </div>
                        <?php endif; ?>

                        <?php if (!$editRow || !$editRow['is_super_bool']): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold text-primary small mb-0">Allowed Modules & Actions</label>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="toggleAllPerms()">Select All</button>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($permGroups as $groupName => $items): ?>
                                <div class="p-2 px-3 rounded-3" style="background:#101C2C;border:1px solid rgba(159,179,200,0.18);">
                                    <div class="small fw-bold text-primary mb-2" style="font-size:0.75rem;letter-spacing:0.4px;text-transform:uppercase;">
                                        <?= htmlspecialchars($groupName) ?>
                                    </div>
                                    <div class="row g-2">
                                        <?php foreach ($items as $key => $label):
                                            $checked = $editRow ? in_array($key, $editRow['perms_arr'], true) : false;
                                        ?>
                                        <div class="col-6">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input perm-chk" type="checkbox" name="permissions[]" value="<?= htmlspecialchars($key) ?>" id="perm_<?= htmlspecialchars($key) ?>" <?= $checked ? 'checked' : '' ?>>
                                                <label class="form-check-label small text-white" for="perm_<?= htmlspecialchars($key) ?>" style="font-size:0.8rem;">
                                                    <?= htmlspecialchars($label) ?>
                                                </label>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info py-2 px-3 small mb-3" style="background:rgba(39,217,232,0.12);border-color:rgba(39,217,232,0.35);color:#9FB3C8;">
                            <i class="fa-solid fa-shield-halved text-primary me-1"></i>
                            Primary Admin has full access to all modules. You can update Name, Username, and Password here.
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fa-solid fa-check me-1"></i><?= $editRow ? 'Save Changes' : 'Create Admin Account' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Existing Admin Accounts -->
        <div class="col-lg-7">
            <div class="card border-0 rounded-4 overflow-hidden">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-users-gear text-primary me-2"></i>Admin Accounts</h6>
                    <span class="badge bg-primary" style="color:#101C2C;"><?= count($adminsList) ?> Total</span>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Admin</th>
                                    <th>Username</th>
                                    <th>Allowed Modules</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($adminsList as $a):
                                    $aid = (int)$a['id'];
                                    $isSuper = ((int)$a['is_super_admin'] === 1);
                                    $permsArr = $isSuper ? [] : (json_decode((string)($a['permissions'] ?? '[]'), true) ?: []);
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-white"><?= htmlspecialchars($a['full_name']) ?></div>
                                        <?php if ($isSuper): ?>
                                            <span class="badge bg-info text-dark" style="font-size:0.68rem;">Primary Admin (Full)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($a['username']) ?></span></td>
                                    <td>
                                        <?php if ($isSuper): ?>
                                            <span class="badge bg-success">All Modules</span>
                                        <?php elseif (!empty($permsArr)): ?>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($permsArr as $pk): ?>
                                                    <span class="badge bg-primary" style="color:#101C2C;font-size:0.68rem;">
                                                        <?= htmlspecialchars($allModules[$pk] ?? $pk) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">Dashboard Only</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ((int)$a['is_active'] === 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="manage_admins.php?edit=<?= $aid ?>" class="btn btn-sm btn-warning text-dark" title="Edit Account / Change Password">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <?php if (!$isSuper && $aid !== $currentAdminId): ?>
                                            <form method="POST" class="d-inline">
                                                <?= crims_csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="admin_id" value="<?= $aid ?>">
                                                <button type="submit" class="btn btn-sm <?= ((int)$a['is_active'] === 1) ? 'btn-secondary' : 'btn-success' ?>" title="<?= ((int)$a['is_active'] === 1) ? 'Disable' : 'Enable' ?>">
                                                    <i class="fa-solid <?= ((int)$a['is_active'] === 1) ? 'fa-ban' : 'fa-check' ?>"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this admin account?');">
                                                <?= crims_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_admin">
                                                <input type="hidden" name="admin_id" value="<?= $aid ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleAllPerms() {
    const chks = document.querySelectorAll('.perm-chk');
    const allChecked = Array.from(chks).every(c => c.checked);
    chks.forEach(c => { c.checked = !allChecked; });
}
function togglePassVisibility() {
    const inp = document.getElementById('adminPassInput');
    const ico = document.getElementById('passEyeIcon');
    if (!inp) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fa-solid fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fa-solid fa-eye';
    }
}
</script>

<?php include("../includes/footer.php"); ?>
