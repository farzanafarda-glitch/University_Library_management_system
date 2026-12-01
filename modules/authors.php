<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Authors';
$pageSubtitle = 'Book authors and their details';
$active = 'authors';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['Author_ID'] ?? 0);
        $name = trim($_POST['Full_Name'] ?? '');
        $nationality = trim($_POST['Nationality'] ?? '');
        $dob = $_POST['Date_of_Birth'] ?? '';
        $bio = trim($_POST['Biography'] ?? '');
        if ($name === '') {
            setFlash('Author name is required.', 'danger');
        } elseif ($id > 0) {
            $ok = Database::execute('UPDATE Author SET Full_Name=?, Nationality=?, Date_of_Birth=?, Biography=? WHERE Author_ID=?', [$name, $nationality, $dob ?: null, $bio, $id]);
            setFlash($ok ? 'Author updated.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        } else {
            $ok = Database::execute('INSERT INTO Author (Full_Name, Nationality, Date_of_Birth, Biography) VALUES (?,?,?,?)', [$name, $nationality, $dob ?: null, $bio]);
            setFlash($ok ? 'Author added.' : 'Insert failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
        redirect('authors.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['Author_ID'] ?? 0);
        $ok = Database::execute('DELETE FROM Author WHERE Author_ID = ?', [$id]);
        setFlash($ok ? 'Author deleted (relationships removed automatically).' : 'Delete failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        redirect('authors.php');
    }
}

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$where = $search !== '' ? 'WHERE Full_Name LIKE ? OR Nationality LIKE ?' : '';
$params = $search !== '' ? ["%$search%", "%$search%"] : [];
$total = (int)(Database::scalar("SELECT COUNT(*) FROM Author $where", $params) ?? 0);
[$offset, $totalPages, $page] = pagination($total, $perPage, $page);
$authors = Database::fetchAll("SELECT a.*, (SELECT COUNT(*) FROM Book_Author ba WHERE ba.Author_ID=a.Author_ID) AS Book_Count FROM Author a $where ORDER BY a.Author_ID LIMIT $perPage OFFSET $offset", $params);

$editing = isset($_GET['edit']) || isset($_GET['add']);
$form = ['Author_ID'=>0, 'Full_Name'=>'', 'Nationality'=>'', 'Date_of_Birth'=>'', 'Biography'=>''];
if (isset($_GET['edit'])) {
    $found = Database::fetchOne('SELECT * FROM Author WHERE Author_ID = ?', [(int)$_GET['edit']]);
    if ($found) $form = $found;
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if (canManageCatalog() && $editing): ?>
<div class="card"><div class="card-head"><div><h2><?= $form['Author_ID'] ? 'Edit Author #' . (int)$form['Author_ID'] : 'Add New Author' ?></h2></div><a href="authors.php" class="btn btn-ghost btn-sm">Close</a></div>
<div class="card-body"><form method="post">
<input type="hidden" name="action" value="save"><input type="hidden" name="Author_ID" value="<?= (int)$form['Author_ID'] ?>">
<div class="form-grid">
<div class="form-group"><label>Full Name *</label><input type="text" name="Full_Name" value="<?= e($form['Full_Name']) ?>" required></div>
<div class="form-group"><label>Nationality</label><input type="text" name="Nationality" value="<?= e($form['Nationality']) ?>"></div>
<div class="form-group"><label>Date of Birth</label><input type="date" name="Date_of_Birth" value="<?= e($form['Date_of_Birth']) ?>"></div>
<div class="form-group full"><label>Biography</label><textarea name="Biography"><?= e($form['Biography']) ?></textarea></div>
</div><div class="form-actions"><button class="btn btn-primary" type="submit">Save Author</button><a class="btn btn-ghost" href="authors.php">Cancel</a></div>
</form></div></div>
<?php endif; ?>

<div class="card">
<div class="card-head"><div><h2>Authors</h2><p><?= $total ?> author records found</p></div><?php if (canManageCatalog()): ?><a href="authors.php?add=1" class="btn btn-primary btn-sm">+ Add Author</a><?php endif; ?></div>
<div class="card-body" style="padding-bottom:0;"><form method="get" class="search-bar"><input type="text" name="search" value="<?= e($search) ?>" placeholder="Search name or nationality..."><button class="btn btn-primary btn-sm" type="submit">Search</button><a href="authors.php" class="btn btn-ghost btn-sm">Reset</a></form></div>
<div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Author</th><th>Nationality</th><th>Date of Birth</th><th>Books</th><th>Biography</th><?= canManageCatalog() ? '<th class="text-right">Actions</th>' : '' ?></tr></thead><tbody>
<?php foreach ($authors as $a): ?><tr>
<td>#<?= (int)$a['Author_ID'] ?></td><td class="cell-title"><?= e($a['Full_Name']) ?></td><td><?= e($a['Nationality'] ?: '—') ?></td>
<td class="nowrap"><?= dateDisplay($a['Date_of_Birth']) ?></td><td><span class="badge badge-info"><?= (int)$a['Book_Count'] ?></span></td>
<td style="max-width:260px;font-size:12px;"><?= e(mb_strimwidth($a['Biography'] ?: '—', 0, 80, '...')) ?></td>
<?php if (canManageCatalog()): ?><td class="text-right nowrap"><a class="btn btn-outline btn-xs" href="authors.php?edit=<?= (int)$a['Author_ID'] ?>">Edit</a>
<form class="inline-form" method="post" onsubmit="return confirm('Delete this author?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="Author_ID" value="<?= (int)$a['Author_ID'] ?>"><button class="btn btn-danger btn-xs" type="submit">Delete</button></form></td><?php endif; ?>
</tr><?php endforeach; ?>
</tbody></table></div><?php renderPagination($page, $totalPages, 'authors.php?search=' . urlencode($search)); ?></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
