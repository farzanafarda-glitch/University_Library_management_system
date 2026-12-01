<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Members';
$pageSubtitle = 'Students and faculty registered with the library';
$active = 'members';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['Member_ID'] ?? 0);
        $name = trim($_POST['Full_Name'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $phone = trim($_POST['Phone_Number'] ?? '');
        $type = $_POST['Membership_Type'] ?? 'Student';
        $regDate = $_POST['Registration_Date'] ?? date('Y-m-d');
        $status = $_POST['Membership_Status'] ?? 'Active';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($type, ['Student', 'Faculty'], true) || !in_array($status, ['Active', 'Inactive'], true)) {
            setFlash('Please provide a valid name, email, membership type and status.', 'danger');
        } elseif ($id > 0) {
            $ok = Database::execute('UPDATE Member SET Full_Name=?, Email=?, Phone_Number=?, Membership_Type=?, Registration_Date=?, Membership_Status=? WHERE Member_ID=?',
                [$name, $email, $phone, $type, $regDate, $status, $id]);
            setFlash($ok ? 'Member updated.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        } else {
            $ok = Database::execute('INSERT INTO Member (Full_Name, Email, Phone_Number, Membership_Type, Registration_Date, Membership_Status) VALUES (?,?,?,?,?,?)',
                [$name, $email, $phone, $type, $regDate, $status]);
            setFlash($ok ? 'Member added.' : 'Insert failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
        redirect('members.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['Member_ID'] ?? 0);
        $inUse = (int)(Database::scalar('SELECT (SELECT COUNT(*) FROM Borrowing WHERE Member_ID=?) + (SELECT COUNT(*) FROM Reservation WHERE Member_ID=?)', [$id, $id]) ?? 0);
        if ($inUse > 0) {
            setFlash('This member has borrowing or reservation history and cannot be deleted.', 'warning');
        } elseif (Database::execute('DELETE FROM Member WHERE Member_ID = ?', [$id])) {
            setFlash('Member deleted.', 'success');
        } else {
            setFlash('Delete failed: ' . Database::$lastError, 'danger');
        }
        redirect('members.php');
    }
}

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = []; $params = [];
if ($search !== '') { $where[] = '(Full_Name LIKE ? OR Email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($typeFilter !== '') { $where[] = 'Membership_Type = ?'; $params[] = $typeFilter; }
if ($statusFilter !== '') { $where[] = 'Membership_Status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)(Database::scalar("SELECT COUNT(*) FROM Member $whereSql", $params) ?? 0);
[$offset, $totalPages, $page] = pagination($total, $perPage, $page);
$members = Database::fetchAll("SELECT * FROM Member $whereSql ORDER BY Member_ID ASC LIMIT $perPage OFFSET $offset", $params);

$editing = isset($_GET['edit']) || isset($_GET['add']);
$form = ['Member_ID'=>0, 'Full_Name'=>'', 'Email'=>'', 'Phone_Number'=>'', 'Membership_Type'=>'Student', 'Registration_Date'=>date('Y-m-d'), 'Membership_Status'=>'Active'];
if (isset($_GET['edit'])) {
    $found = Database::fetchOne('SELECT * FROM Member WHERE Member_ID = ?', [(int)$_GET['edit']]);
    if ($found) $form = $found;
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if (canManageCatalog() && $editing): ?>
<div class="card">
    <div class="card-head"><div><h2><?= $form['Member_ID'] ? 'Edit Member #' . (int)$form['Member_ID'] : 'Add New Member' ?></h2><p>Fields marked * are required</p></div><a href="members.php" class="btn btn-ghost btn-sm">Close</a></div>
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="action" value="save"><input type="hidden" name="Member_ID" value="<?= (int)$form['Member_ID'] ?>">
            <div class="form-grid">
                <div class="form-group full"><label>Full Name *</label><input type="text" name="Full_Name" value="<?= e($form['Full_Name']) ?>" required></div>
                <div class="form-group"><label>Email *</label><input type="email" name="Email" value="<?= e($form['Email']) ?>" required></div>
                <div class="form-group"><label>Phone Number</label><input type="text" name="Phone_Number" value="<?= e($form['Phone_Number']) ?>"></div>
                <div class="form-group"><label>Membership Type *</label><select name="Membership_Type">
                    <option value="Student" <?= $form['Membership_Type'] === 'Student' ? 'selected' : '' ?>>Student</option>
                    <option value="Faculty" <?= $form['Membership_Type'] === 'Faculty' ? 'selected' : '' ?>>Faculty</option>
                </select></div>
                <div class="form-group"><label>Registration Date *</label><input type="date" name="Registration_Date" value="<?= e($form['Registration_Date']) ?>" required></div>
                <div class="form-group"><label>Membership Status</label><select name="Membership_Status">
                    <option value="Active" <?= $form['Membership_Status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $form['Membership_Status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save Member</button><a class="btn btn-ghost" href="members.php">Cancel</a></div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><div><h2>Library members</h2><p><?= $total ?> member records found</p></div>
        <?php if (canManageCatalog()): ?><a href="members.php?add=1" class="btn btn-primary btn-sm">+ Add Member</a><?php endif; ?>
    </div>
    <div class="card-body" style="padding-bottom:0;">
        <form method="get" class="search-bar">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search name or email...">
            <select name="type" data-auto-submit><option value="">All types</option><option value="Student" <?= $typeFilter === 'Student' ? 'selected' : '' ?>>Student</option><option value="Faculty" <?= $typeFilter === 'Faculty' ? 'selected' : '' ?>>Faculty</option></select>
            <select name="status" data-auto-submit><option value="">All statuses</option><option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button><a href="members.php" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
    <div class="card-body tight">
        <div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Type</th><th>Registered</th><th>Status</th><?= canManageCatalog() ? '<th class="text-right">Actions</th>' : '' ?></tr></thead><tbody>
        <?php foreach ($members as $m): ?>
            <tr><td>#<?= (int)$m['Member_ID'] ?></td>
            <td class="cell-title"><?= e($m['Full_Name']) ?></td><td><?= e($m['Email']) ?></td><td><?= e($m['Phone_Number'] ?: '—') ?></td>
            <td><span class="badge badge-info"><?= e($m['Membership_Type']) ?></span></td>
            <td class="nowrap"><?= dateDisplay($m['Registration_Date']) ?></td><td><?= badge($m['Membership_Status']) ?></td>
            <?php if (canManageCatalog()): ?><td class="text-right nowrap">
                <a class="btn btn-outline btn-xs" href="members.php?edit=<?= (int)$m['Member_ID'] ?>">Edit</a>
                <form class="inline-form" method="post" onsubmit="return confirm('Delete this member?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="Member_ID" value="<?= (int)$m['Member_ID'] ?>"><button class="btn btn-danger btn-xs" type="submit">Delete</button></form>
            </td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php renderPagination($page, $totalPages, 'members.php?search=' . urlencode($search) . '&type=' . urlencode($typeFilter) . '&status=' . urlencode($statusFilter)); ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
