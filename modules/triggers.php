<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Task 2 · Triggers';
$pageSubtitle = 'Four required triggers plus two synchronisation triggers — run the demos live';
$active = 'triggers';

$demo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['demo'] ?? '';

    if ($action === 'availability') {
        $member = (int)($_POST['member_id'] ?? 1);
        $book = (int)($_POST['book_id'] ?? 1);
        $bookInfo = Database::fetchOne('SELECT Title, Availability_Status FROM Book WHERE Book_ID=?', [$book]);
        $ok = Database::execute('INSERT INTO Borrowing (Member_ID, Book_ID, Issue_Date, Due_Date, Return_Date, Fine_Amount) VALUES (?,?,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 14 DAY),NULL,0.00)', [$member, $book]);
        $demo = [
            'title' => 'Demo (a) · CheckBookAvailability_BeforeInsert',
            'ok' => $ok,
            'lines' => [
                'Target book: ' . ($bookInfo['Title'] ?? 'n/a') . ' — status: ' . ($bookInfo['Availability_Status'] ?? 'n/a'),
                $ok ? 'INSERT succeeded (book was Available). AFTER INSERT trigger set status to Unavailable.'
                    : 'INSERT blocked by trigger: ' . Database::$lastError,
                'Current book status: ' . Database::scalar('SELECT Availability_Status FROM Book WHERE Book_ID=?', [$book]),
            ],
        ];
    }

    if ($action === 'fine_update') {
        $id = (int)($_POST['fine_id'] ?? 501);
        $days = max(0, (int)($_POST['overdue_days'] ?? 6));
        $rate = max(0, (float)($_POST['daily_rate'] ?? 5));
        $before = Database::fetchOne('SELECT Fine_Amount FROM Fine WHERE Fine_ID=?', [$id]);
        $ok = Database::execute('UPDATE Fine SET Overdue_Days=?, Daily_Fine_Rate=? WHERE Fine_ID=?', [$days, $rate, $id]);
        $after = Database::fetchOne('SELECT Fine_ID, Overdue_Days, Daily_Fine_Rate, Fine_Amount FROM Fine WHERE Fine_ID=?', [$id]);
        $demo = [
            'title' => 'Demo (b/c) · CalculateAndUpdateFine_BeforeUpdate',
            'ok' => $ok,
            'lines' => [
                'Fine #' . $id . ' before update: ' . money($before['Fine_Amount'] ?? 0),
                'UPDATE Fine SET Overdue_Days=' . $days . ', Daily_Fine_Rate=' . $rate,
                'Expected: ' . $days . ' × ' . $rate . ' = ' . money($days * $rate),
                'Actual after trigger: ' . money($after['Fine_Amount'] ?? 0),
                'Overdue_Days=' . ($after['Overdue_Days'] ?? '-') . ', Daily_Fine_Rate=' . ($after['Daily_Fine_Rate'] ?? '-'),
            ],
        ];
    }

    if ($action === 'reservation_log') {
        $book = (int)($_POST['book_id'] ?? 7);
        Database::execute('INSERT INTO Reservation (Member_ID, Book_ID, Reservation_Date, Expiry_Date, Reservation_Status) VALUES (1,?,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 7 DAY),\'Pending\')', [$book]);
        $newId = Database::insertId();
        $deleted = Database::execute('DELETE FROM Reservation WHERE Reservation_ID=?', [$newId]);
        $log = Database::fetchOne('SELECT * FROM Reservation_Log WHERE Reservation_ID=? ORDER BY Log_ID DESC LIMIT 1', [$newId]);
        $demo = [
            'title' => 'Demo (d) · SaveDeletedReservation_AfterDelete',
            'ok' => $deleted && $log !== null,
            'lines' => [
                'Inserted temporary reservation #' . $newId . ' for Book #' . $book,
                'Deleted reservation #' . $newId,
                $log ? 'Archived in Reservation_Log at ' . $log['Deleted_At'] . ' with status ' . $log['Reservation_Status'] : 'No log entry found.',
                'Total log entries now: ' . Database::scalar('SELECT COUNT(*) FROM Reservation_Log'),
            ],
        ];
    }

    if ($action === 'return_sync') {
        $id = (int)($_POST['borrowing_id'] ?? 101);
        $row = Database::fetchOne('SELECT Book_ID, Return_Date FROM Borrowing WHERE Borrowing_ID=?', [$id]);
        if (!$row || $row['Return_Date']) {
            $demo = ['title' => 'Bonus · Book availability synchronisation', 'ok' => false, 'lines' => ['Invalid borrowing ID or already returned.']];
        } else {
            $ok = Database::execute('UPDATE Borrowing SET Return_Date=CURDATE() WHERE Borrowing_ID=?', [$id]);
            $status = Database::scalar('SELECT Availability_Status FROM Book WHERE Book_ID=?', [$row['Book_ID']]);
            $demo = ['title' => 'Bonus · trg_book_available_on_return', 'ok' => $ok, 'lines' => [
                'Marked borrowing #' . $id . ' as returned.',
                'Book #' . $row['Book_ID'] . ' availability after trigger: ' . $status,
            ]];
        }
    }
}

$triggerList = Database::fetchAll("SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME");
$books = Database::fetchAll('SELECT Book_ID, Title, Availability_Status FROM Book ORDER BY Book_ID');
$members = Database::fetchAll('SELECT Member_ID, Full_Name FROM Member ORDER BY Member_ID');
$fines = Database::fetchAll('SELECT Fine_ID, Overdue_Days, Daily_Fine_Rate, Fine_Amount FROM Fine ORDER BY Fine_ID');
$activeBorrowings = Database::fetchAll('SELECT Borrowing_ID, Book_ID FROM Borrowing WHERE Return_Date IS NULL ORDER BY Borrowing_ID');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if ($demo): ?>
<div class="alert alert-<?= $demo['ok'] ? 'success' : 'danger' ?>">
    <strong><?= e($demo['title']) ?></strong><br>
    <?php foreach ($demo['lines'] as $line): ?><span style="display:block;font-size:12px;"><?= e($line) ?></span><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><div><h2>Trigger inventory</h2><p>Triggers currently installed in <?= e(DB_NAME) ?></p></div><span class="badge badge-ok"><?= count($triggerList) ?> active</span></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>Trigger Name</th><th>Timing</th><th>Event</th><th>Table</th></tr></thead><tbody>
    <?php foreach ($triggerList as $t): ?><tr><td class="cell-title"><?= e($t['TRIGGER_NAME']) ?></td><td><?= badge(strtolower($t['ACTION_TIMING'])) ?></td><td><?= e($t['EVENT_MANIPULATION']) ?></td><td><?= e($t['EVENT_OBJECT_TABLE']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>(a) Availability check</h2><p>Before INSERT on Borrowing</p></div></div>
        <div class="card-body">
            <pre class="sql" style="max-height:190px;overflow:auto;">CREATE TRIGGER trg_check_book_availability
BEFORE INSERT ON Borrowing
FOR EACH ROW
BEGIN
    DECLARE current_status VARCHAR(20);
    SELECT Availability_Status INTO current_status
    FROM Book WHERE Book_ID = NEW.Book_ID;
    IF current_status = 'Unavailable' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This book is currently unavailable.';
    END IF;
END</pre>
            <?php if (canManageCatalog()): ?>
            <form method="post" class="form-grid cols-3 mt16">
                <input type="hidden" name="demo" value="availability">
                <div class="form-group"><label>Member</label><select name="member_id"><?php foreach ($members as $m): ?><option value="<?= (int)$m['Member_ID'] ?>"><?= e($m['Full_Name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Book</label><select name="book_id"><?php foreach ($books as $b): ?><option value="<?= (int)$b['Book_ID'] ?>"><?= e($b['Title']) ?> · <?= e($b['Availability_Status']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Run INSERT</button></div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>(b) &amp; (c) Fine recalculation</h2><p>Before UPDATE / INSERT on Fine</p></div></div>
        <div class="card-body">
            <pre class="sql" style="max-height:190px;overflow:auto;">CREATE TRIGGER trg_calculate_fine_before_update
BEFORE UPDATE ON Fine
FOR EACH ROW
BEGIN
    SET NEW.Fine_Amount =
        NEW.Overdue_Days * NEW.Daily_Fine_Rate;
END</pre>
            <?php if (canManageCatalog()): ?>
            <form method="post" class="form-grid cols-4 mt16" style="grid-template-columns:repeat(4,1fr);">
                <input type="hidden" name="demo" value="fine_update">
                <div class="form-group"><label>Fine</label><select name="fine_id"><?php foreach ($fines as $f): ?><option value="<?= (int)$f['Fine_ID'] ?>">#<?= (int)$f['Fine_ID'] ?> · <?= money($f['Fine_Amount']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Overdue Days</label><input type="number" name="overdue_days" value="6" min="0"></div>
                <div class="form-group"><label>Daily Rate</label><input type="number" name="daily_rate" value="5" min="0" step="0.5"></div>
                <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Run UPDATE</button></div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>(d) Reservation audit log</h2><p>After DELETE on Reservation</p></div></div>
        <div class="card-body">
            <pre class="sql" style="max-height:190px;overflow:auto;">CREATE TRIGGER trg_save_deleted_reservation
AFTER DELETE ON Reservation
FOR EACH ROW
BEGIN
    INSERT INTO Reservation_Log (...)
    VALUES (OLD.Reservation_ID, ..., NOW());
END</pre>
            <?php if (canManageCatalog()): ?>
            <form method="post" class="form-grid" style="grid-template-columns:2fr 1fr;margin-top:16px;">
                <input type="hidden" name="demo" value="reservation_log">
                <div class="form-group"><label>Book to reserve then delete</label><select name="book_id"><?php foreach ($books as $b): ?><option value="<?= (int)$b['Book_ID'] ?>"><?= e($b['Title']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Insert + Delete</button></div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Bonus · Availability sync</h2><p>After INSERT / UPDATE on Borrowing</p></div></div>
        <div class="card-body">
            <pre class="sql" style="max-height:190px;overflow:auto;">-- On borrow: Book → Unavailable
-- On return: Book → Available
CREATE TRIGGER trg_book_available_on_return
AFTER UPDATE ON Borrowing
FOR EACH ROW
BEGIN
    IF NEW.Return_Date IS NOT NULL
       AND OLD.Return_Date IS NULL THEN
        UPDATE Book SET Availability_Status='Available'
        WHERE Book_ID = NEW.Book_ID;
    END IF;
END</pre>
            <?php if (canManageCatalog()): ?>
            <form method="post" class="form-grid" style="grid-template-columns:2fr 1fr;margin-top:16px;">
                <input type="hidden" name="demo" value="return_sync">
                <div class="form-group"><label>Active borrowing</label><select name="borrowing_id"><?php foreach ($activeBorrowings as $b): ?><option value="<?= (int)$b['Borrowing_ID'] ?>">#<?= (int)$b['Borrowing_ID'] ?> · Book #<?= (int)$b['Book_ID'] ?></option><?php endforeach; ?></select></div>
                <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Mark Returned</button></div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card mb0">
    <div class="card-head"><div><h2>Reservation log entries</h2><p>Live contents of the audit table written by trigger (d)</p></div></div>
    <div class="card-body tight">
        <?php $logs = Database::fetchAll('SELECT * FROM Reservation_Log ORDER BY Log_ID DESC LIMIT 20'); ?>
        <?php if (!$logs): ?><div class="empty-state">No log entries yet — run demo (d) above.</div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Log ID</th><th>Reservation ID</th><th>Member ID</th><th>Book ID</th><th>Status</th><th>Deleted At</th></tr></thead><tbody>
        <?php foreach ($logs as $l): ?><tr><td>#<?= (int)$l['Log_ID'] ?></td><td>#<?= (int)$l['Reservation_ID'] ?></td><td>#<?= (int)$l['Member_ID'] ?></td><td>#<?= (int)$l['Book_ID'] ?></td><td><?= badge($l['Reservation_Status']) ?></td><td><?= e($l['Deleted_At']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
