<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Books';
$pageSubtitle = 'Manage the library catalog and author relationships';
$active = 'books';

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $bookId = (int)($_POST['Book_ID'] ?? 0);
        $title  = trim($_POST['Title'] ?? '');
        $isbn   = trim($_POST['ISBN'] ?? '');
        $year   = (int)($_POST['Publication_Year'] ?? 0);
        $cat    = trim($_POST['Category'] ?? '');
        $ed     = trim($_POST['Edition'] ?? '');
        $status = $_POST['Availability_Status'] ?? 'Available';
        $pub    = (int)($_POST['Publisher_ID'] ?? 0);
        $authors = array_map('intval', $_POST['Authors'] ?? []);

        if ($title === '' || $isbn === '' || $pub <= 0 || $year < 1450 || $year > 2100) {
            $message = 'Please fill in all required fields with valid values (year 1450–2100).';
            $messageType = 'danger';
        } elseif (!in_array($status, ['Available', 'Unavailable'], true)) {
            $message = 'Invalid availability status.';
            $messageType = 'danger';
        } else {
            if ($bookId > 0) {
                $ok = Database::execute(
                    'UPDATE Book SET Title=?, ISBN=?, Publication_Year=?, Category=?, Edition=?, Availability_Status=?, Publisher_ID=? WHERE Book_ID=?',
                    [$title, $isbn, $year, $cat, $ed, $status, $pub, $bookId]
                );
            } else {
                $ok = Database::execute(
                    'INSERT INTO Book (Title, ISBN, Publication_Year, Category, Edition, Availability_Status, Publisher_ID) VALUES (?,?,?,?,?,?,?)',
                    [$title, $isbn, $year, $cat, $ed, $status, $pub]
                );
                $bookId = Database::insertId();
            }

            if ($ok) {
                Database::execute('DELETE FROM Book_Author WHERE Book_ID = ?', [$bookId]);
                foreach (array_unique($authors) as $authorId) {
                    Database::execute('INSERT INTO Book_Author (Book_ID, Author_ID) VALUES (?,?)', [$bookId, $authorId]);
                }
                setFlash($bookId && isset($_POST['Book_ID']) && $_POST['Book_ID'] ? 'Book updated successfully.' : 'Book added successfully.', 'success');
            } else {
                setFlash('Could not save book: ' . Database::$lastError, 'danger');
            }
            redirect('books.php');
        }
    } elseif ($action === 'delete') {
        $bookId = (int)($_POST['Book_ID'] ?? 0);
        if ($bookId > 0) {
            $inUse = (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Book_ID = ? AND Return_Date IS NULL', [$bookId]) ?? 0);
            if ($inUse > 0) {
                setFlash('This book is currently borrowed and cannot be deleted.', 'warning');
            } elseif (Database::execute('DELETE FROM Book WHERE Book_ID = ?', [$bookId])) {
                setFlash('Book deleted.', 'success');
            } else {
                setFlash('Could not delete book: ' . Database::$lastError, 'danger');
            }
        }
        redirect('books.php');
    }
}

// Search / filter
$search = trim($_GET['search'] ?? '');
$catFilter = $_GET['category'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') { $where[] = '(b.Title LIKE ? OR b.ISBN LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catFilter !== '') { $where[] = 'b.Category = ?'; $params[] = $catFilter; }
if ($statusFilter !== '') { $where[] = 'b.Availability_Status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)(Database::scalar("SELECT COUNT(*) FROM Book b $whereSql", $params) ?? 0);
[$offset, $totalPages, $page] = pagination($total, $perPage, $page);

$books = Database::fetchAll("
    SELECT b.*, p.Publisher_Name,
           GROUP_CONCAT(a.Full_Name ORDER BY a.Full_Name SEPARATOR ', ') AS Authors
    FROM Book b
    LEFT JOIN Publisher p ON b.Publisher_ID = p.Publisher_ID
    LEFT JOIN Book_Author ba ON b.Book_ID = ba.Book_ID
    LEFT JOIN Author a ON ba.Author_ID = a.Author_ID
    $whereSql
    GROUP BY b.Book_ID
    ORDER BY b.Book_ID ASC
    LIMIT $perPage OFFSET $offset
", $params);

$categories = Database::fetchAll('SELECT DISTINCT Category FROM Book WHERE Category IS NOT NULL ORDER BY Category');
$publishers = Database::fetchAll('SELECT Publisher_ID, Publisher_Name FROM Publisher ORDER BY Publisher_Name');
$allAuthors = Database::fetchAll('SELECT Author_ID, Full_Name FROM Author ORDER BY Full_Name');

// Form data (add or edit)
$editing = isset($_GET['edit']) || isset($_GET['add']);
$form = [
    'Book_ID' => 0, 'Title' => '', 'ISBN' => '', 'Publication_Year' => date('Y'),
    'Category' => '', 'Edition' => '', 'Availability_Status' => 'Available', 'Publisher_ID' => 0,
];
$selectedAuthors = [];
if (isset($_GET['edit'])) {
    $found = Database::fetchOne('SELECT * FROM Book WHERE Book_ID = ?', [(int)$_GET['edit']]);
    if ($found) {
        $form = $found;
        $selectedAuthors = array_map('intval', array_column(
            Database::fetchAll('SELECT Author_ID FROM Book_Author WHERE Book_ID = ?', [$form['Book_ID']]), 'Author_ID'
        ));
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><?= e($message) ?></div><?php endif; ?>

<?php if (canManageCatalog() && $editing): ?>
<div class="card">
    <div class="card-head">
        <div><h2><?= $form['Book_ID'] ? 'Edit Book #' . (int)$form['Book_ID'] : 'Add New Book' ?></h2><p>Fields marked * are required</p></div>
        <a href="books.php" class="btn btn-ghost btn-sm">Close</a>
    </div>
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="Book_ID" value="<?= (int)$form['Book_ID'] ?>">
            <div class="form-grid cols-3">
                <div class="form-group full"><label>Title *</label><input type="text" name="Title" value="<?= e($form['Title']) ?>" required></div>
                <div class="form-group"><label>ISBN *</label><input type="text" name="ISBN" value="<?= e($form['ISBN']) ?>" required></div>
                <div class="form-group"><label>Publication Year *</label><input type="number" name="Publication_Year" min="1450" max="2100" value="<?= (int)$form['Publication_Year'] ?>" required></div>
                <div class="form-group"><label>Edition</label><input type="text" name="Edition" value="<?= e($form['Edition']) ?>" placeholder="e.g. 7th"></div>
                <div class="form-group"><label>Category</label><input type="text" name="Category" value="<?= e($form['Category']) ?>" list="categoryList"></div>
                <datalist id="categoryList"><?php foreach ($categories as $c): ?><option value="<?= e($c['Category']) ?>"><?php endforeach; ?></datalist>
                <div class="form-group"><label>Publisher *</label><select name="Publisher_ID" required>
                    <option value="">— Select publisher —</option>
                    <?php foreach ($publishers as $p): ?>
                        <option value="<?= (int)$p['Publisher_ID'] ?>" <?= (int)$form['Publisher_ID'] === (int)$p['Publisher_ID'] ? 'selected' : '' ?>><?= e($p['Publisher_Name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div class="form-group"><label>Availability Status</label><select name="Availability_Status">
                    <option value="Available" <?= $form['Availability_Status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                    <option value="Unavailable" <?= $form['Availability_Status'] === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                </select></div>
                <div class="form-group full"><label>Authors <span class="hint">(hold Ctrl/Cmd to select multiple — Book_Author relationship)</span></label>
                    <select name="Authors[]" multiple size="5">
                        <?php foreach ($allAuthors as $a): ?>
                            <option value="<?= (int)$a['Author_ID'] ?>" <?= in_array((int)$a['Author_ID'], $selectedAuthors, true) ? 'selected' : '' ?>><?= e($a['Full_Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save Book</button><a class="btn btn-ghost" href="books.php">Cancel</a></div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <div><h2>Book catalog</h2><p><?= $total ?> book records found</p></div>
        <div class="btn-group">
            <?php if (canManageCatalog()): ?><a href="books.php?add=1" class="btn btn-primary btn-sm">+ Add Book</a><?php endif; ?>
        </div>
    </div>
    <div class="card-body" style="padding-bottom:0;">
        <form method="get" class="search-bar">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search title or ISBN...">
            <select name="category" data-auto-submit><option value="">All categories</option>
                <?php foreach ($categories as $c): ?><option value="<?= e($c['Category']) ?>" <?= $catFilter === $c['Category'] ? 'selected' : '' ?>><?= e($c['Category']) ?></option><?php endforeach; ?>
            </select>
            <select name="status" data-auto-submit><option value="">All statuses</option>
                <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>Available</option>
                <option value="Unavailable" <?= $statusFilter === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
            <a href="books.php" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
    <div class="card-body tight">
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Title / ISBN</th><th>Category</th><th>Year</th><th>Publisher</th><th>Authors</th><th>Status</th><?= canManageCatalog() ? '<th class="text-right">Actions</th>' : '' ?></tr></thead>
            <tbody>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td>#<?= (int)$b['Book_ID'] ?></td>
                    <td><div class="cell-title"><?= e($b['Title']) ?></div><div class="cell-sub">ISBN <?= e($b['ISBN']) ?> · <?= e($b['Edition'] ?: '—') ?></div></td>
                    <td><?= e($b['Category'] ?: '—') ?></td>
                    <td><?= (int)$b['Publication_Year'] ?></td>
                    <td><?= e($b['Publisher_Name'] ?: '—') ?></td>
                    <td style="max-width:220px;"><?= e($b['Authors'] ?: '—') ?></td>
                    <td><?= badge($b['Availability_Status']) ?></td>
                    <?php if (canManageCatalog()): ?>
                    <td class="text-right nowrap">
                        <a class="btn btn-outline btn-xs" href="books.php?edit=<?= (int)$b['Book_ID'] ?>">Edit</a>
                        <form class="inline-form" method="post" onsubmit="return confirm('Delete this book?');">
                            <input type="hidden" name="action" value="delete"><input type="hidden" name="Book_ID" value="<?= (int)$b['Book_ID'] ?>">
                            <button class="btn btn-danger btn-xs" type="submit">Delete</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php renderPagination($page, $totalPages, 'books.php?search=' . urlencode($search) . '&category=' . urlencode($catFilter) . '&status=' . urlencode($statusFilter)); ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
