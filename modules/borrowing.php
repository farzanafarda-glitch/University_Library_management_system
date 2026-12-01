<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Borrowing';
$pageSubtitle = 'Issue books, record returns and track overdue items';
$active = 'borrowing';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'issue') {
        $memberId = (int)($_POST['Member_ID'] ?? 0);
        $bookId = (int)($_POST['Book_ID'] ?? 0);
        $issue = $_POST['Issue_Date'] ?? date('Y-m-d');
        $due = $_POST['Due_Date'] ?? date('Y-m-d', strtotime('+14 days'));

        $book = Database::fetchOne('SELECT Title, Availability_Status FROM Book WHERE Book_ID = ?', [$bookId]);
        $member = Database::fetchOne('SELECT Full_Name, Membership_Status FROM Member WHERE Member_ID = ?', [$memberId]);

        if (!$book || !$member) {
            setFlash('Please select a valid book and member.', 'danger');
        } elseif ($book['Availability_Status'] !== 'Available') {
            setFlash('Book "' . $book['Title'] . '" is currently unavailable. The BEFORE INSERT trigger blocked this transaction.', 'warning');
        } elseif ($member['Membership_Status'] !== 'Active') {
            setFlash('Only active members can borrow books.', 'warning');
        } elseif (strtotime($due) < strtotime($issue)) {
            setFlash('Due date cannot be earlier than the issue date.', 'danger');
        } else {
            try {
                $ok = Database::execute(
                    'INSERT INTO Borrowing (Member_ID, Book_ID, Issue_Date, Due_Date, Return_Date, Fine_Amount) VALUES (?,?,?,?,NULL,0.00)',
                    [$memberId, $bookId, $issue, $due]
                );
                if ($ok) {
                    setFlash('Book issued successfully. The AFTER INSERT trigger marked it as unavailable.', 'success');
                } else {
                    setFlash('Could not issue book: ' . Database::$lastError, 'danger');
                }
            } catch (Throwable $e) {
                setFlash('Could not issue book: ' . $e->getMessage(), 'danger');
            }
        }
        redirect('borrowing.php');
    }

    if ($action === 'return') {
        $borrowId = (int)($_POST['Borrowing_ID'] ?? 0);
        $row = Database::fetchOne('SELECT * FROM Borrowing WHERE Borrowing_ID = ?', [$borrowId]);
        if (!$row || $row['Return_Date']) {
            setFlash('This borrowing record is invalid or already returned.', 'warning');
        } else {
            $returnDate = date('Y-m-d');
            $overdueDays = max(0, (int)((strtotime($returnDate) - strtotime($row['Due_Date'])) / 86400));
            $rate = DEFAULT_DAILY_FINE;
            $fine = $overdueDays * $rate;

            Database::execute('UPDATE Borrowing SET Return_Date = ?, Fine_Amount = ? WHERE Borrowing_ID = ?', [$returnDate, $fine, $borrowId]);
            if ($overdueDays > 0) {
                $existing = Database::scalar('SELECT Fine_ID FROM Fine WHERE Borrowing_ID = ?', [$borrowId]);
                if ($existing) {
                    Database::execute('UPDATE Fine SET Overdue_Days=?, Daily_Fine_Rate=? WHERE Borrowing_ID=?', [$overdueDays, $rate, $borrowId]);
                } else {
                    Database::execute('INSERT INTO Fine (Borrowing_ID, Fine_Amount, Payment_Date, Payment_Status, Overdue_Days, Daily_Fine_Rate) VALUES (?,?,NULL,?,?,?)', [$borrowId, $fine, 'Unpaid', $overdueDays, $rate]);
                }
            }
            setFlash($overdueDays > 0
                ? 'Book returned ' . $overdueDays . ' days late. Fine of ' . money($fine) . ' recorded by the trigger.'
                : 'Book returned on time. No fine charged.', 'success');
        }
        redirect('borrowing.php');
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = match ($filter) {
    'active' => 'WHERE br.Return_Date IS NULL',
    'returned' => 'WHERE br.Return_Date IS NOT NULL',
    'overdue' => 'WHERE br.Return_Date IS NULL AND br.Due_Date < CURDATE()',
    default => '',
};

$borrowings = Database::fetchAll("
    SELECT br.*, m.Full_Name AS Member_Name, m.Membership_Type, b.Title AS Book_Title, b.ISBN,
           f.Fine_ID, f.Payment_Status, f.Overdue_Days
    FROM Borrowing br
    JOIN Member m ON br.Member_ID = m.Member_ID
    JOIN Book b ON br.Book_ID = b.Book_ID
    LEFT JOIN Fine f ON br.Borrowing_ID = f.Borrowing_ID
    $where
    ORDER BY br.Borrowing_ID DESC LIMIT 100
");

$availableBooks = Database::fetchAll("SELECT Book_ID, Title, ISBN FROM Book WHERE Availability_Status = 'Available' ORDER BY Title");
$activeMembers = Database::fetchAll("SELECT Member_ID, Full_Name, Membership_Type FROM Member WHERE Membership_Status = 'Active' ORDER BY Full_Name");

$counts = [
    'all' => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing') ?? 0),
    'active' => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Return_Date IS NULL') ?? 0),
    'returned' => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Return_Date IS NOT NULL') ?? 0),
    'overdue' => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Return_Date IS NULL AND Due_Date < CURDATE()') ?? 0),
];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if (canManageCatalog()): ?>
<div class="card">
    <div class="card-head"><div><h2>Issue a book</h2><p>Protected by <code class="inline">trg_check_book_availability</code> trigger</p></div></div>
    <div class="card-body"><form method="post">
        <input type="hidden" name="action" value="issue">
        <div class="form-grid cols-3">
            <div class="form-group full"><label>Book *</label><select name="Book_ID" required>
                <option value="">— Select an available book —</option>
                <?php foreach ($availableBooks as $b): ?><option value="<?= (int)$b['Book_ID'] ?>"><?= e($b['Title']) ?> (ISBN <?= e($b['ISBN']) ?>)</option><?php endforeach; ?>
            </select></div>
            <div class="form-group full"><label>Member *</label><select name="Member_ID" required>
                <option value="">— Select an active member —</option>
                <?php foreach ($activeMembers as $m): ?><option value="<?= (int)$m['Member_ID'] ?>"><?= e($m['Full_Name']) ?> · <?= e($m['Membership_Type']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group"><label>Issue Date *</label><input type="date" name="Issue_Date" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group"><label>Due Date *</label><input type="date" name="Due_Date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Issue Book</button></div>
    </form></div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><div><h2>Borrowing records</h2><p><?= $counts['all'] ?> total transactions</p></div></div>
    <div class="card-body" style="padding-bottom:0;">
        <div class="tabs" style="padding:0;border:0;">
            <?php foreach (['all'=>'All', 'active'=>'Currently Borrowed', 'overdue'=>'Overdue', 'returned'=>'Returned'] as $key=>$label): ?>
                <a href="borrowing.php?filter=<?= e($key) ?>" class="tab <?= $filter === $key ? 'active' : '' ?>"><?= e($label) ?> <span class="badge badge-muted"><?= $counts[$key] ?></span></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card-body tight">
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th><?= canManageCatalog() ? '<th class="text-right">Action</th>' : '' ?></tr></thead>
            <tbody>
            <?php foreach ($borrowings as $row): ?>
                <?php $overdue = isOverdue($row); ?>
                <tr class="<?= $overdue ? 'overdue' : '' ?>">
                    <td>#<?= (int)$row['Borrowing_ID'] ?></td>
                    <td><div class="cell-title"><?= e($row['Member_Name']) ?></div><div class="cell-sub"><?= e($row['Membership_Type']) ?></div></td>
                    <td><div class="cell-title"><?= e($row['Book_Title']) ?></div><div class="cell-sub">ISBN <?= e($row['ISBN']) ?></div></td>
                    <td class="nowrap"><?= dateDisplay($row['Issue_Date']) ?></td>
                    <td class="nowrap"><?= dateDisplay($row['Due_Date']) ?></td>
                    <td class="nowrap"><?= dateDisplay($row['Return_Date']) ?></td>
                    <td class="nowrap"><?= (float)$row['Fine_Amount'] > 0 ? money($row['Fine_Amount']) : '—' ?></td>
                    <td><?= $overdue ? badge('Overdue') : ($row['Return_Date'] ? badge('Returned') : badge('Active')) ?></td>
                    <?php if (canManageCatalog()): ?><td class="text-right nowrap">
                        <?php if (!$row['Return_Date']): ?>
                        <form method="post" onsubmit="return confirm('Confirm return of this book?');">
                            <input type="hidden" name="action" value="return"><input type="hidden" name="Borrowing_ID" value="<?= (int)$row['Borrowing_ID'] ?>">
                            <button class="btn btn-success btn-xs" type="submit">Mark Returned</button>
                        </form>
                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                    </td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
