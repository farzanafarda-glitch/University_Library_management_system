<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Publishers';
$pageSubtitle = 'Publishing houses and their book catalogs';
$active = 'publishers';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['Publisher_ID'] ?? 0);
        $name = trim($_POST['Publisher_Name'] ?? '');
        $address = trim($_POST['Address'] ?? '');
        $contact = trim($_POST['Contact_Number'] ?? '');
        $website = trim($_POST['Website'] ?? '');
        if ($name === '') {
            setFlash('Publisher name is required.', 'danger');
        } elseif ($id > 0) {
            $ok = Database::execute('UPDATE Publisher SET Publisher_Name=?, Address=?, Contact_Number=?, Website=? WHERE Publisher_ID=?', [$name, $address, $contact, $website, $id]);
            setFlash($ok ? 'Publisher updated.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        } else {
            $ok = Database::execute('INSERT INTO Publisher (Publisher_Name, Address, Contact_Number, Website) VALUES (?,?,?,?)', [$name, $address, $contact, $website]);
            setFlash($ok ? 'Publisher added.' : 'Insert failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
        redirect('publishers.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['Publisher_ID'] ?? 0);
        $inUse = (int)(Database::scalar('SELECT COUNT(*) FROM Book WHERE Publisher_ID = ?', [$id]) ?? 0);
        if ($inUse > 0) {
            setFlash('This publisher still has books in the catalog and cannot be deleted.', 'warning');
        } else {
            $ok = Database::execute('DELETE FROM Publisher WHERE Publisher_ID = ?', [$id]);
            setFlash($ok ? 'Publisher deleted.' : 'Delete failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
        redirect('publishers.php');
    }
}

$publishers = Database::fetchAll("
    SELECT p.*, COUNT(b.Book_ID) AS Book_Count, ROUND(AVG(b.Publication_Year),1) AS Avg_Year
    FROM Publisher p LEFT JOIN Book b ON p.Publisher_ID = b.Publisher_ID
    GROUP BY p.Publisher_ID ORDER BY p.Publisher_ID
");
$editing = isset($_GET['edit']) || isset($_GET['add']);
$form = ['Publisher_ID'=>0, 'Publisher_Name'=>'', 'Address'=>'', 'Contact_Number'=>'', 'Website'=>''];
if (isset($_GET['edit'])) {
    $found = Database::fetchOne('SELECT * FROM Publisher WHERE Publisher_ID = ?', [(int)$_GET['edit']]);
    if ($found) $form = $found;
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if (canManageCatalog() && $editing): ?>
<div class="card"><div class="card-head"><div><h2><?= $form['Publisher_ID'] ? 'Edit Publisher #' . (int)$form['Publisher_ID'] : 'Add New Publisher' ?></h2></div><a href="publishers.php" class="btn btn-ghost btn-sm">Close</a></div>
<div class="card-body"><form method="post">
<input type="hidden" name="action" value="save"><input type="hidden" name="Publisher_ID" value="<?= (int)$form['Publisher_ID'] ?>">
<div class="form-grid">
<div class="form-group full"><label>Publisher Name *</label><input type="text" name="Publisher_Name" value="<?= e($form['Publisher_Name']) ?>" required></div>
<div class="form-group full"><label>Address</label><input type="text" name="Address" value="<?= e($form['Address']) ?>"></div>
<div class="form-group"><label>Contact Number</label><input type="text" name="Contact_Number" value="<?= e($form['Contact_Number']) ?>"></div>
<div class="form-group"><label>Website</label><input type="text" name="Website" value="<?= e($form['Website']) ?>"></div>
</div><div class="form-actions"><button class="btn btn-primary" type="submit">Save Publisher</button><a class="btn btn-ghost" href="publishers.php">Cancel</a></div>
</form></div></div>
<?php endif; ?>

<div class="grid grid-3" style="margin-bottom:18px;">
<?php foreach (array_slice($publishers, 0, 3) as $p): ?>
<div class="stat"><div class="stat-icon indigo">▥</div><div><div class="stat-label"><?= e($p['Publisher_Name']) ?></div><div class="stat-value"><?= (int)$p['Book_Count'] ?> books</div><div class="stat-note">avg year <?= e($p['Avg_Year'] ?: '—') ?></div></div></div>
<?php endforeach; ?>
</div>

<div class="card">
<div class="card-head"><div><h2>Publishers</h2><p>Query (f): total books published by each publisher</p></div><?php if (canManageCatalog()): ?><a href="publishers.php?add=1" class="btn btn-primary btn-sm">+ Add Publisher</a><?php endif; ?></div>
<div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Publisher Name</th><th>Address</th><th>Contact</th><th>Website</th><th>Total Books</th><th>Avg Year</th><?= canManageCatalog() ? '<th class="text-right">Actions</th>' : '' ?></tr></thead><tbody>
<?php foreach ($publishers as $p): ?><tr>
<td>#<?= (int)$p['Publisher_ID'] ?></td><td class="cell-title"><?= e($p['Publisher_Name']) ?></td>
<td><?= e($p['Address'] ?: '—') ?></td><td><?= e($p['Contact_Number'] ?: '—') ?></td>
<td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($p['Website'] ?: '—') ?></td>
<td><span class="badge badge-info"><?= (int)$p['Book_Count'] ?></span></td><td><?= e($p['Avg_Year'] ?: '—') ?></td>
<?php if (canManageCatalog()): ?><td class="text-right nowrap"><a class="btn btn-outline btn-xs" href="publishers.php?edit=<?= (int)$p['Publisher_ID'] ?>">Edit</a>
<form class="inline-form" method="post" onsubmit="return confirm('Delete this publisher?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="Publisher_ID" value="<?= (int)$p['Publisher_ID'] ?>"><button class="btn btn-danger btn-xs" type="submit">Delete</button></form></td><?php endif; ?>
</tr><?php endforeach; ?>
</tbody></table></div></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
