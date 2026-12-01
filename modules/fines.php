<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Fines';
$pageSubtitle = 'Overdue fines, payments and automatic recalculation';
$active = 'fines';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCatalog()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'insert') {
        $borrowId = (int)($_POST['Borrowing_ID'] ?? 0);
        $days = max(0, (int)($_POST['Overdue_Days'] ?? 0));
        $rate = max(0, (float)($_POST['Daily_Fine_Rate'] ?? 0));
        if ($borrowId <= 0) {
            setFlash('Please select a borrowing record.', 'danger');
        } else {
            $ok = Database::execute('INSERT INTO Fine (Borrowing_ID, Fine_Amount, Payment_Date, Payment_Status, Overdue_Days, Daily_Fine_Rate) VALUES (?,?,NULL,?,?,?)', [$borrowId, $days * $rate, 'Unpaid', $days, $rate]);
            setFlash($ok ? 'Fine added. Trigger calculated ' . money($days * $rate) . '.' : 'Could not add fine: ' . Database::$lastError, $ok ? 'success' : 'danger');
        }
    } elseif ($action === 'pay') {
        $id = (int)($_POST['Fine_ID'] ?? 0);
        $ok = Database::execute("UPDATE Fine SET Payment_Status='Paid', Payment_Date=CURDATE() WHERE Fine_ID=?", [$id]);
        setFlash($ok ? 'Fine marked as paid.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
    } elseif ($action === 'recalculate') {
        $id = (int)($_POST['Fine_ID'] ?? 0);
        $days = max(0, (int)($_POST['Overdue_Days'] ?? 0));
        $rate = max(0, (float)($_POST['Daily_Fine_Rate'] ?? 0));
        $ok = Database::execute('UPDATE Fine SET Overdue_Days=?, Daily_Fine_Rate=? WHERE Fine_ID=?', [$days, $rate, $id]);
        setFlash($ok ? 'Fine recalculated by the BEFORE UPDATE trigger: ' . money($days * $rate) . '.' : 'Update failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['Fine_ID'] ?? 0);
        $ok = Database::execute('DELETE FROM Fine WHERE Fine_ID=?', [$id]);
        setFlash($ok ? 'Fine record deleted.' : 'Delete failed: ' . Database::$lastError, $ok ? 'success' : 'danger');
    }
    redirect('fines.php');
}

$fines = Database::fetchAll("
    SELECT f.*, m.Full_Name AS Member_Name, b.Title AS Book_Title, br.Borrowing_ID, br.Due_Date
    FROM Fine f
    JOIN Borrowing br ON f.Borrowing_ID = br.Borrowing_ID
    JOIN Member m ON br.Member_ID = m.Member_ID
    JOIN Book b ON br.Book_ID = b.Book_ID
    ORDER BY f.Fine_ID
");
$summary = Database::fetchOne("
    SELECT IFNULL(SUM(Fine_Amount),0) AS Total,
           SUM(Payment_Status='Paid') AS Paid_Count,
           SUM(Payment_Status='Unpaid') AS Unpaid_Count,
           IFNULL(SUM(CASE WHEN Payment_Status='Paid' THEN Fine_Amount ELSE 0 END),0) AS Collected,
           IFNULL(SUM(CASE WHEN Payment_Status='Unpaid' THEN Fine_Amount ELSE 0 END),0) AS Outstanding
    FROM Fine
");
$borrowings = Database::fetchAll('SELECT Borrowing_ID FROM Borrowing ORDER BY Borrowing_ID DESC');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="grid grid-4" style="margin-bottom:20px;">
    <div class="stat"><div class="stat-icon indigo">¤</div><div><div class="stat-label">Total Fines</div><div class="stat-value"><?= money($summary['Total']) ?></div></div></div>
    <div class="stat"><div class="stat-icon green">✓</div><div><div class="stat-label">Collected</div><div class="stat-value"><?= money($summary['Collected']) ?></div><div class="stat-note"><?= (int)$summary['Paid_Count'] ?> paid</div></div></div>
    <div class="stat"><div class="stat-icon amber">⏱</div><div><div class="stat-label">Outstanding</div><div class="stat-value"><?= money($summary['Outstanding']) ?></div><div class="stat-note"><?= (int)$summary['Unpaid_Count'] ?> unpaid</div></div></div>
    <div class="stat"><div class="stat-icon blue">⚡</div><div><div class="stat-label">Formula</div><div class="stat-value" style="font-size:14px;">Days × Rate</div><div class="stat-note">applied by trigger</div></div></div>
</div>

<div class="card">
<div class="card-head"><div><h2>Fine records</h2><p>Fine_Amount is recalculated automatically whenever Overdue_Days or Daily_Fine_Rate changes</p></div></div>
<div class="card-body tight"><div class="table-wrap"><table>
<thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Loan ID</th><th>Due Date</th><th>Overdue Days</th><th>Daily Rate</th><th>Fine Amount</th><th>Payment Date</th><th>Status</th><?= canManageCatalog() ? '<th class="text-right">Actions</th>' : '' ?></tr></thead>
<tbody>
<?php foreach ($fines as $f): ?><tr>
<td>#<?= (int)$f['Fine_ID'] ?></td><td class="cell-title"><?= e($f['Member_Name']) ?></td><td><?= e($f['Book_Title']) ?></td>
<td>#<?= (int)$f['Borrowing_ID'] ?></td><td class="nowrap"><?= dateDisplay($f['Due_Date']) ?></td>
<td class="text-center"><?= (int)$f['Overdue_Days'] ?></td><td class="text-center"><?= money($f['Daily_Fine_Rate']) ?></td>
<td><strong><?= money($f['Fine_Amount']) ?></strong></td>
<td class="nowrap"><?= dateDisplay($f['Payment_Date']) ?></td><td><?= badge($f['Payment_Status']) ?></td>
<?php if (canManageCatalog()): ?><td class="text-right nowrap">
<?php if ($f['Payment_Status'] === 'Unpaid'): ?><form class="inline-form" method="post"><input type="hidden" name="action" value="pay"><input type="hidden" name="Fine_ID" value="<?= (int)$f['Fine_ID'] ?>"><button class="btn btn-success btn-xs" type="submit">Mark Paid</button></form><?php endif; ?>
<form class="inline-form" method="post" style="display:inline-flex;gap:4px;align-items:center;margin-left:4px;">
<input type="hidden" name="action" value="recalculate"><input type="hidden" name="Fine_ID" value="<?= (int)$f['Fine_ID'] ?>">
<input type="number" name="Overdue_Days" value="<?= (int)$f['Overdue_Days'] ?>" min="0" style="width:58px;padding:4px;font-size:11px;" title="Overdue days">
<input type="number" step="0.50" name="Daily_Fine_Rate" value="<?= e($f['Daily_Fine_Rate']) ?>" min="0" style="width:64px;padding:4px;font-size:11px;" title="Daily rate">
<button class="btn btn-outline btn-xs" type="submit">Recalc</button></form>
</td><?php endif; ?>
</tr><?php endforeach; ?>
</tbody></table></div></div>
</div>

<?php if (canManageCatalog()): ?>
<div class="card mb0"><div class="card-head"><div><h2>Record a new fine</h2><p>The BEFORE INSERT trigger sets Fine_Amount = Overdue_Days × Daily_Fine_Rate</p></div></div>
<div class="card-body"><div class="form-grid cols-3">
<div class="form-group"><label>Borrowing Record</label><select id="borrowSelect"><option value="">— Select —</option><?php foreach ($borrowings as $b): ?><option value="<?= (int)$b['Borrowing_ID'] ?>">#<?= (int)$b['Borrowing_ID'] ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Overdue Days</label><input type="number" id="fineDays" min="0" value="0"></div>
<div class="form-group"><label>Daily Rate</label><input type="number" id="fineRate" min="0" step="0.5" value="5.00"></div>
<div class="form-actions" style="grid-column:1/-1;"><button class="btn btn-primary" type="button" onclick="addFine()">Add Fine</button></div>
</div>
<script>
function addFine(){
  var b=document.getElementById('borrowSelect').value;
  if(!b){alert('Select a borrowing record.');return;}
  var f=document.createElement('form');f.method='post';
  function hidden(n,v){var i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;f.appendChild(i);}
  hidden('action','insert');hidden('Borrowing_ID',b);
  hidden('Overdue_Days',document.getElementById('fineDays').value);
  hidden('Daily_Fine_Rate',document.getElementById('fineRate').value);
  document.body.appendChild(f);f.submit();
}
</script>
</div></div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
