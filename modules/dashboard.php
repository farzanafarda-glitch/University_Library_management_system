<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$stats = getStats();
$pageTitle = 'Dashboard';
$pageSubtitle = 'Overview of the university library database';
$active = 'dashboard';

$recentBorrowings = Database::fetchAll("
    SELECT br.Borrowing_ID, m.Full_Name AS Member_Name, b.Title AS Book_Title,
           br.Issue_Date, br.Due_Date, br.Return_Date
    FROM Borrowing br
    JOIN Member m ON br.Member_ID = m.Member_ID
    JOIN Book b ON br.Book_ID = b.Book_ID
    ORDER BY br.Borrowing_ID DESC LIMIT 6
");

$overdue = Database::fetchAll("
    SELECT br.Borrowing_ID, m.Full_Name AS Member_Name, b.Title AS Book_Title, br.Due_Date,
           DATEDIFF(CURDATE(), br.Due_Date) AS Days_Overdue
    FROM Borrowing br
    JOIN Member m ON br.Member_ID = m.Member_ID
    JOIN Book b ON br.Book_ID = b.Book_ID
    WHERE br.Return_Date IS NULL AND br.Due_Date < CURDATE()
    ORDER BY br.Due_Date ASC LIMIT 5
");

$categories = Database::fetchAll("
    SELECT Category, COUNT(*) AS Total FROM Book
    GROUP BY Category ORDER BY Total DESC, Category ASC LIMIT 8
");
$maxCat = max(1, (int)($categories[0]['Total'] ?? 1));

$mostBorrowed = Database::fetchAll("
    SELECT b.Title, COUNT(*) AS Times_Borrowed
    FROM Borrowing br JOIN Book b ON br.Book_ID = b.Book_ID
    GROUP BY b.Book_ID, b.Title ORDER BY Times_Borrowed DESC, b.Title ASC LIMIT 5
");

$taskCards = [
    ['er-diagram', 'Task 1', 'ER Diagram', 'Entities, attributes, domains, keys and relationships.', 'bi-diagram-3'],
    ['queries', 'Task 2', 'SQL Queries', 'Ten comprehensive queries (a–j) executed live.', 'bi-code-slash'],
    ['triggers', 'Task 2', 'Triggers', 'Availability, fine calculation and reservation logging.', 'bi-lightning'],
    ['access-control', 'Task 2', 'Access Control', 'MySQL accounts, roles and privilege matrix.', 'bi-shield-lock'],
    ['recovery', 'Task 3', 'RAID 4 Recovery', 'Interactive parity calculation and disk recovery.', 'bi-hdd-stack'],
    ['normalization', 'Task 4', 'Normalization', 'UNF → 1NF → 2NF → 3NF walkthrough.', 'bi-list-check'],
    ['indexing', 'Task 5', 'Hashing & Indexing', 'B-Tree, B+ Tree and real MySQL indexes.', 'bi-diagram-2'],
];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="grid grid-5" style="margin-bottom:20px;">
    <div class="stat"><div class="stat-icon indigo">▤</div><div><div class="stat-label">Total Books</div><div class="stat-value"><?= $stats['books'] ?></div><div class="stat-note"><?= $stats['available'] ?> available</div></div></div>
    <div class="stat"><div class="stat-icon green">♟</div><div><div class="stat-label">Active Members</div><div class="stat-value"><?= $stats['members'] ?></div><div class="stat-note">students &amp; faculty</div></div></div>
    <div class="stat"><div class="stat-icon blue">⇄</div><div><div class="stat-label">Currently Borrowed</div><div class="stat-value"><?= $stats['borrowed'] ?></div><div class="stat-note">not yet returned</div></div></div>
    <div class="stat"><div class="stat-icon amber">⚠</div><div><div class="stat-label">Overdue Books</div><div class="stat-value"><?= $stats['overdue'] ?></div><div class="stat-note">past due date</div></div></div>
    <div class="stat"><div class="stat-icon purple">¤</div><div><div class="stat-label">Fines Collected</div><div class="stat-value" style="font-size:19px;"><?= money($stats['fines_paid']) ?></div><div class="stat-note"><?= money($stats['fines_unpaid']) ?> unpaid</div></div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>Recent borrowing records</h2><p>Latest transactions in the library</p></div><a class="btn btn-ghost btn-sm" href="borrowing.php">View all</a></div>
        <div class="card-body tight">
            <table><thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Issued</th><th>Due</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recentBorrowings as $row): ?>
                <tr class="<?= isOverdue($row) ? 'overdue' : '' ?>">
                    <td>#<?= e($row['Borrowing_ID']) ?></td>
                    <td class="cell-title"><?= e($row['Member_Name']) ?></td>
                    <td><?= e($row['Book_Title']) ?></td>
                    <td class="nowrap"><?= dateDisplay($row['Issue_Date']) ?></td>
                    <td class="nowrap"><?= dateDisplay($row['Due_Date']) ?></td>
                    <td><?= isOverdue($row) ? badge('Overdue') : ($row['Return_Date'] ? badge('Returned') : badge('Active')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Overdue books</h2><p>Books that should be returned immediately</p></div><span class="badge badge-warn"><?= count($overdue) ?> items</span></div>
        <div class="card-body tight">
            <?php if (!$overdue): ?>
                <div class="empty-state">No overdue books. Everything is on track.</div>
            <?php else: ?>
            <table><thead><tr><th>Member</th><th>Book</th><th>Due Date</th><th>Days Late</th></tr></thead><tbody>
            <?php foreach ($overdue as $row): ?>
                <tr><td class="cell-title"><?= e($row['Member_Name']) ?></td><td><?= e($row['Book_Title']) ?></td>
                <td class="nowrap"><?= dateDisplay($row['Due_Date']) ?></td>
                <td><span class="badge badge-danger"><?= (int)$row['Days_Overdue'] ?> days</span></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h2>Books by category</h2><span class="text-muted" style="font-size:11px;">Distribution of the catalog</span></div>
        <div class="card-body">
            <?php foreach ($categories as $cat): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:9px;">
                    <div style="width:150px;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($cat['Category']) ?></div>
                    <div style="flex:1;background:#f1f5f9;height:9px;border-radius:6px;overflow:hidden;">
                        <div style="width:<?= round(((int)$cat['Total'] / $maxCat) * 100) ?>%;height:100%;background:linear-gradient(90deg,#6366f1,#8b5cf6);"></div>
                    </div>
                    <div style="width:24px;text-align:right;font-size:12px;font-weight:700;"><?= (int)$cat['Total'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Most borrowed books</h2><span class="text-muted" style="font-size:11px;">Popularity ranking</span></div>
        <div class="card-body tight">
            <table><thead><tr><th>#</th><th>Book Title</th><th>Times Borrowed</th></tr></thead><tbody>
            <?php $rank = 1; foreach ($mostBorrowed as $row): ?>
                <tr><td><span class="badge badge-info"><?= $rank++ ?></span></td><td class="cell-title"><?= e($row['Title']) ?></td><td><?= (int)$row['Times_Borrowed'] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Database tasks</h2><p>Every part of the CSE 303 mini project, ready to explore</p></div></div>
    <div class="card-body">
        <div class="grid grid-4">
            <?php foreach ($taskCards as [$href, $task, $title, $desc, $icon]): ?>
                <a href="<?= e($href) ?>" class="stat" style="text-decoration:none;color:inherit;align-items:flex-start;">
                    <div class="stat-icon indigo"><i class="bi <?= e($icon) ?>"></i></div>
                    <div><div class="stat-label"><?= e($task) ?></div><div style="font-weight:700;font-size:14px;"><?= e($title) ?></div><div class="stat-note"><?= e($desc) ?></div></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card mb0">
    <div class="card-head"><h2>System health</h2></div>
    <div class="card-body">
        <div class="grid grid-4">
            <div class="stat"><div class="stat-icon green">✓</div><div><div class="stat-label">MySQL Connection</div><div class="stat-value" style="font-size:16px;">Connected</div></div></div>
            <div class="stat"><div class="stat-icon blue">⚡</div><div><div class="stat-label">Active Triggers</div><div class="stat-value"><?= $stats['triggers'] ?></div></div></div>
            <div class="stat"><div class="stat-icon purple">⚯</div><div><div class="stat-label">Secondary Indexes</div><div class="stat-value"><?= $stats['indexes'] ?></div></div></div>
            <div class="stat"><div class="stat-icon amber">◉</div><div><div class="stat-label">Logged In As</div><div class="stat-value" style="font-size:16px;"><?= e(userRole()) ?></div></div></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
