<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'My Profile';
$pageSubtitle = 'Account details and access level';
$active = 'profile';

$user = Database::fetchOne('SELECT * FROM app_users WHERE User_ID = ?', [currentUser()['id']]);
$member = !empty($user['Member_ID']) ? Database::fetchOne('SELECT * FROM Member WHERE Member_ID=?', [$user['Member_ID']]) : null;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h2>Account details</h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt>User ID</dt><dd>#<?= e($user['User_ID']) ?></dd>
                <dt>Username</dt><dd><?= e($user['Username']) ?></dd>
                <dt>Email</dt><dd><?= e($user['Email'] ?? '—') ?></dd>
                <dt>Full Name</dt><dd><?= e($user['Full_Name']) ?></dd>
                <dt>Role</dt><dd><?= badge($user['Role']) ?></dd>
                <dt>Account Status</dt><dd><?= badge($user['Status']) ?></dd>
                <dt>Linked Member</dt><dd><?= $member ? e($member['Full_Name']) . ' (#' . (int)$member['Member_ID'] . ')' : '—' ?></dd>
                <dt>Last Login</dt><dd><?= e($user['Last_Login'] ?: 'First login') ?></dd>
                <dt>Created At</dt><dd><?= e($user['Created_At']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Permissions by role</h2></div>
        <div class="card-body tight"><table><thead><tr><th>Action</th><th>Admin</th><th>Librarian</th><th>Member</th></tr></thead><tbody>
        <?php
        $matrix = [
            ['View catalog &amp; reports', 1,1,1],
            ['Add / edit books, authors, publishers', 1,1,0],
            ['Issue and return books', 1,1,0],
            ['Create / cancel own reservations', 1,1,1],
            ['Manage fines', 1,1,0],
            ['View MySQL privilege assignments', 1,1,0],
            ['Manage application users', 1,0,0],
        ];
        foreach ($matrix as [$label,$a,$l,$m]):
            $cell = fn($v) => $v ? '<span class="badge badge-ok">Yes</span>' : '<span class="badge badge-muted">No</span>';
            echo '<tr><td>' . $label . '</td><td>' . $cell($a) . '</td><td>' . $cell($l) . '</td><td>' . $cell($m) . '</td></tr>';
        endforeach;
        ?>
        </tbody></table></div>
    </div>
</div>

<div class="card mb0"><div class="card-head"><h2>Database account in use</h2></div><div class="card-body">
<p style="font-size:13px;">This application connects to MySQL as <code class="inline"><?= e(DB_USER) ?></code> on <code class="inline"><?= e(DB_HOST) ?></code> using database <code class="inline"><?= e(DB_NAME) ?></code>. Separate MySQL accounts with restricted privileges are created for administrative, librarian and member access — see the <a href="access-control.php">Access Control</a> page.</p>
</div></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
