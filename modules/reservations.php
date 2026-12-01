<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Reservations';
$pageSubtitle = 'Book reservations and the deletion audit log';
$active = 'reservations';

$isStaff = canManageCatalog();
$myMemberId = currentUser()['member_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $memberId = $isStaff ? (int)($_POST['Member_ID'] ?? 0) : (int)$myMemberId;
        $bookId = (int)($_POST['Book_ID'] ?? 0);
        $resDate = $_POST['Reservation_Date'] ?? date('Y-m-d');
        $expiry = $_POST['Expiry_Date'] ?? date('Y-m-d', strtotime('+7 days'));
        $status = $isStaff ? ($_POST['Reservation_Status'] ?? 'Pending') : 'Pending';

        if ($memberId <= 0 || $bookId <= 0 || strtotime($expiry) < strtotime($resDate)) {
            setFlash('Please select a valid member and book, with an expiry date after the reservation date.', 'danger');
        } elseif (!in_array($status, ['Pending', 'Fulfilled', 'Cancelled', 'Expired'], true)) {
            setFlash('Invalid reservation status.', 'danger');
        } else {
            $ok = Database::execute(
                'INSERT INTO Reservation (Member_ID, Book_ID, Reservation_Date, Expiry_Date, Reservation_Status) VALUES (?,?,?,?,?)',
                [$memberId, $bookId, $resDate, $expiry, $status]
            );
            setFlash($ok ? 'Reservation created.' : 'Could not create reservation: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
        redirect('reservations.php');
    }

    if ($action === 'status') {
        $id = (int)($_POST['Reservation_ID'] ?? 0);
        $status = $_POST['Reservation_Status'] ?? '';
        if ($isStaff && in_array($status, ['Pending', 'Fulfilled', 'Cancelled', 'Expired'], true)) {
            $ok = Database::execute('UPDATE Reservation SET Reservation_Status = ? WHERE Reservation_ID = ?', [$status, $id]);
            setFlash($ok ? 'Reservation status updated.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
        } else {
            setFlash('You are not allowed to change this status.', 'warning');
        }
        redirect('reservations.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['Reservation_ID'] ?? 0);
        $row = Database::fetchOne('SELECT Member_ID FROM Reservation WHERE Reservation_ID = ?', [$id]);
        if (!$row || (!$isStaff && (int)$row['Member_ID'] !== (int)$myMemberId)) {
            setFlash('Reservation not found or you do not own it.', 'warning');
        } elseif (Database::execute('DELETE FROM Reservation WHERE Reservation_ID = ?', [$id])) {
            setFlash('Reservation deleted. The AFTER DELETE trigger archived it in Reservation_Log.', 'success');
        } else {
            setFlash('Delete failed: ' . Database::$lastError, 'danger');
        }
        redirect('reservations.php');
    }
}

$scope = $isStaff ? '' : 'WHERE r.Member_ID = ' . (int)$myMemberId;
$reservations = Database::fetchAll("
    SELECT r.*, m.Full_Name AS Member_Name, b.Title AS Book_Title, b.Availability_Status
    FROM Reservation r JOIN Member m ON r.Member_ID = m.Member_ID JOIN Book b ON r.Book_ID = b.Book_ID
    $scope ORDER BY r.Reservation_ID DESC
");
$logs = $isStaff
    ? Database::fetchAll('SELECT l.*, m.Full_Name AS Member_Name, b.Title AS Book_Title FROM Reservation_Log l LEFT JOIN Member m ON l.Member_ID=m.Member_ID LEFT JOIN Book b ON l.Book_ID=b.Book_ID ORDER BY l.Log_ID DESC LIMIT 20')
    : [];

$books = Database::fetchAll('SELECT Book_ID, Title, Availability_Status FROM Book ORDER BY Title');
$members = Database::fetchAll("SELECT Member_ID, Full_Name FROM Member WHERE Membership_Status='Active' ORDER BY Full_Name");
$editing = isset($_GET['add']);
$form = ['Reservation_ID'=>0, 'Member_ID'=>$myMemberId, 'Book_ID'=>0, 'Reservation_Date'=>date('Y-m-d'), 'Expiry_Date'=>date('Y-m-d', strtotime('+7 days')), 'Reservation_Status'=>'Pending'];
if (isset($_GET['edit'])) {
    $found = Database::fetchOne('SELECT * FROM Reservation WHERE Reservation_ID = ?', [(int)$_GET['edit']]);
    if ($found) $form = $found;
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if ($editing): ?>
<div class="card"><div class="card-head"><div><h2>New Reservation</h2><p>Reserve a book that is currently unavailable</p></div><a href="reservations.php" class="btn btn-ghost btn-sm">Close</a></div>
<div class="card-body"><form method="post">
<input type="hidden" name="action" value="save">
<div class="form-grid cols-3">
<?php if ($isStaff): ?><div class="form-group"><label>Member *</label><select name="Member_ID" required><option value="">— Select —</option><?php foreach ($members as $m): ?><option value="<?= (int)$m['Member_ID'] ?>" <?= (int)$form['Member_ID'] === (int)$m['Member_ID'] ? 'selected' : '' ?>><?= e($m['Full_Name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="form-group"><label>Book *</label><select name="Book_ID" required><option value="">— Select —</option><?php foreach ($books as $b): ?><option value="<?= (int)$b['Book_ID'] ?>"><?= e($b['Title']) ?> · <?= e($b['Availability_Status']) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Reservation Date *</label><input type="date" name="Reservation_Date" value="<?= e($form['Reservation_Date']) ?>" required></div>
<div class="form-group"><label>Expiry Date *</label><input type="date" name="Expiry_Date" value="<?= e($form['Expiry_Date']) ?>" required></div>
<?php if ($isStaff): ?><div class="form-group"><label>Status</label><select name="Reservation_Status"><?php foreach (['Pending','Fulfilled','Cancelled','Expired'] as $s): ?><option value="<?= $s ?>" <?= $form['Reservation_Status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div><?php endif; ?>
</div><div class="form-actions"><button class="btn btn-primary" type="submit">Create Reservation</button><a class="btn btn-ghost" href="reservations.php">Cancel</a></div>
</form></div></div>
<?php endif; ?>

<div class="card">
<div class="card-head"><div><h2>Active reservations</h2><p><?= count($reservations) ?> reservation records</p></div><a href="reservations.php?add=1" class="btn btn-primary btn-sm">+ New Reservation</a></div>
<div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Reservation Date</th><th>Expiry Date</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($reservations as $r): ?><tr>
<td>#<?= (int)$r['Reservation_ID'] ?></td><td class="cell-title"><?= e($r['Member_Name']) ?></td>
<td><?= e($r['Book_Title']) ?> <span class="cell-sub">· <?= e($r['Availability_Status']) ?></span></td>
<td class="nowrap"><?= dateDisplay($r['Reservation_Date']) ?></td><td class="nowrap"><?= dateDisplay($r['Expiry_Date']) ?></td>
<td><?= badge($r['Reservation_Status']) ?></td>
<td class="text-right nowrap">
<?php if ($isStaff): ?><form class="inline-form" method="post" style="display:inline-flex;gap:6px;align-items:center;">
<input type="hidden" name="action" value="status"><input type="hidden" name="Reservation_ID" value="<?= (int)$r['Reservation_ID'] ?>">
<select name="Reservation_Status" style="width:auto;padding:4px 6px;font-size:11px;"><?php foreach (['Pending','Fulfilled','Cancelled','Expired'] as $s): ?><option value="<?= $s ?>" <?= $r['Reservation_Status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
<button class="btn btn-outline btn-xs" type="submit">Update</button></form><?php endif; ?>
<form class="inline-form" method="post" onsubmit="return confirm('Delete this reservation? It will be archived in Reservation_Log.');"><input type="hidden" name="action" value="delete"><input type="hidden" name="Reservation_ID" value="<?= (int)$r['Reservation_ID'] ?>"><button class="btn btn-danger btn-xs" type="submit">Delete</button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></div>
</div>

<?php if ($isStaff): ?>
<div class="card mb0">
<div class="card-head"><div><h2>Reservation log</h2><p>Records written automatically by <code class="inline">trg_save_deleted_reservation</code></p></div><span class="badge badge-info"><?= count($logs) ?> entries</span></div>
<div class="card-body tight">
<?php if (!$logs): ?><div class="empty-state">No deleted reservations yet. Delete a reservation to see this trigger in action.</div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Log ID</th><th>Reservation ID</th><th>Member</th><th>Book</th><th>Status</th><th>Deleted At</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td>#<?= (int)$l['Log_ID'] ?></td><td>#<?= (int)$l['Reservation_ID'] ?></td><td><?= e($l['Member_Name'] ?: '—') ?></td><td><?= e($l['Book_Title'] ?: '—') ?></td><td><?= badge($l['Reservation_Status']) ?></td><td class="nowrap"><?= e($l['Deleted_At']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div></div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
