<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['Admin', 'Librarian']);

$pageTitle = 'Task 2 · User Access Control';
$pageSubtitle = 'MySQL accounts, granted privileges and application roles';
$active = 'access-control';

$mysqlUsers = Database::fetchAll("
    SELECT User, Host, Super_priv, Create_user_priv, Select_priv, Insert_priv, Update_priv, Delete_priv
    FROM mysql.user WHERE User LIKE 'lib\\_%' ORDER BY User
");

$grants = [];
foreach (['lib_admin', 'lib_librarian', 'lib_member'] as $account) {
    $rows = Database::fetchAll("SHOW GRANTS FOR '" . Database::escape($account) . "'@'localhost'");
    $grants[$account] = array_column($rows, array_key_first($rows[0] ?? ['Grants' => '']) ?: 'Grants');
}

$appUsers = Database::fetchAll('SELECT User_ID, Username, Email, Full_Name, Role, Member_ID, Status, Last_Login FROM app_users ORDER BY User_ID');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if (!$mysqlUsers): ?>
<div class="alert alert-warning">No MySQL accounts found. Re-run the database installer from <a href="../setup.php">setup.php</a> to create them.</div>
<?php endif; ?>

<div class="grid grid-3" style="margin-bottom:20px;">
    <div class="stat"><div class="stat-icon indigo">⛨</div><div><div class="stat-label">MySQL Accounts</div><div class="stat-value"><?= count($mysqlUsers) ?></div><div class="stat-note">scoped to localhost</div></div></div>
    <div class="stat"><div class="stat-icon green">◉</div><div><div class="stat-label">Application Users</div><div class="stat-value"><?= count($appUsers) ?></div><div class="stat-note">password hashed with bcrypt</div></div></div>
    <div class="stat"><div class="stat-icon blue">✓</div><div><div class="stat-label">Principle Applied</div><div class="stat-value" style="font-size:17px;">Least Privilege</div><div class="stat-note">members get read-only catalog access</div></div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>MySQL user accounts</h2><p>Accounts created by the installer with database-level privileges</p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>User</th><th>Host</th><th>SELECT</th><th>INSERT</th><th>UPDATE</th><th>DELETE</th><th>CREATE USER</th></tr></thead><tbody>
    <?php foreach ($mysqlUsers as $u): ?>
        <?php $yes = fn($v) => $v === 'Y' ? '<span class="badge badge-ok">Y</span>' : '<span class="badge badge-muted">N</span>'; ?>
        <tr><td class="cell-title"><?= e($u['User']) ?></td><td><?= e($u['Host']) ?></td>
        <td><?= $yes($u['Select_priv']) ?></td><td><?= $yes($u['Insert_priv']) ?></td><td><?= $yes($u['Update_priv']) ?></td><td><?= $yes($u['Delete_priv']) ?></td><td><?= $yes($u['Create_user_priv']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Privilege statements</h2><p>Output of <code class="inline">SHOW GRANTS</code> for each account</p></div></div>
    <div class="card-body">
        <div class="grid grid-3">
            <?php foreach ($grants as $account => $list): ?>
                <div>
                    <h4 style="font-size:13px;margin-bottom:8px;"><?= e($account) ?>@localhost</h4>
                    <pre class="sql" style="max-height:230px;overflow:auto;"><?= e(implode("\n", $list)) ?></pre>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Application accounts</h2><p>Stored in <code class="inline">app_users</code> with bcrypt password hashes</p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th><th>Linked Member</th><th>Status</th><th>Last Login</th></tr></thead><tbody>
    <?php foreach ($appUsers as $u): ?><tr>
        <td>#<?= (int)$u['User_ID'] ?></td><td class="cell-title"><?= e($u['Username']) ?></td><td><?= e($u['Email'] ?? '—') ?></td><td><?= e($u['Full_Name']) ?></td>
        <td><?= badge($u['Role']) ?></td><td><?= $u['Member_ID'] ? '#' . (int)$u['Member_ID'] : '—' ?></td>
        <td><?= badge($u['Status']) ?></td><td class="nowrap"><?= e($u['Last_Login'] ?: '—') ?></td>
    </tr><?php endforeach; ?>
    </tbody></table></div></div>
</div>

<div class="card mb0">
    <div class="card-head"><div><h2>Role–privilege matrix</h2><p>What each application role can do</p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>Operation</th><th>Admin</th><th>Librarian</th><th>Member</th></tr></thead><tbody>
    <?php
    $matrix = [
        ['SELECT on Book, Author, Publisher', 1,1,1],
        ['INSERT / UPDATE / DELETE on catalog tables', 1,1,0],
        ['INSERT / UPDATE / DELETE on Borrowing & Fine', 1,1,0],
        ['SELECT on Borrowing & Fine', 1,1,1],
        ['INSERT / UPDATE / DELETE on Reservation', 1,1,1],
        ['View information_schema grants', 1,1,0],
        ['CREATE USER / GRANT privileges', 1,0,0],
    ];
    foreach ($matrix as [$op,$a,$l,$m]):
        $c = fn($v) => $v ? '<span class="badge badge-ok">Allowed</span>' : '<span class="badge badge-muted">Denied</span>';
        echo '<tr><td>' . e($op) . '</td><td>' . $c($a) . '</td><td>' . $c($l) . '</td><td>' . $c($m) . '</td></tr>';
    endforeach;
    ?>
    </tbody></table></div></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
