<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Task 4 · Database Normalization';
$pageSubtitle = 'Unnormalised form → 1NF → 2NF → 3NF, step by step';
$active = 'normalization';

$unnormalized = [
    ['B001', 'Database Systems', 'A. Rahman, S. Ahmed', 'P01', 'Tech Publications', 'M001', 'Nila Sultana', 'Student', 'BR001', '2025-06-01', '2025-06-15', 'R001', '2025-05-30', '100'],
    ['B002', 'Data Structures', 'M. Hasan, R. Ahmed', 'P02', 'Academic Press', 'M002', 'Arif Khan', 'Faculty', 'BR002', '2025-06-02', '2025-06-16', 'R002', '2025-06-01', '0'],
    ['B003', 'Artificial Intelligence', 'T. Islam, N. Hossain', 'P03', 'Smart Learning', 'M003', 'Fahim Ahmed', 'Student', 'BR003', '2025-06-03', '2025-06-17', 'R003', '2025-06-02', '50'],
    ['B004', 'Computer Networks', 'K. Chowdhury, S. Rahman', 'P01', 'Tech Publications', 'M004', 'Nusrat Jahan', 'Faculty', 'BR004', '2025-06-04', '2025-06-18', 'R004', '2025-06-03', '0'],
];
$unfCols = ['Book_ID', 'Book_Title', 'Authors <small>(multi-valued)</small>', 'Pub_ID', 'Pub_Name', 'Member_ID', 'Member_Name', 'Membership_Type', 'Borrowing_ID', 'Issue_Date', 'Due_Date', 'Reservation_ID', 'Reservation_Date', 'Fine'];

$firstNF = [];
foreach ($unnormalized as $r) {
    $authors = explode(', ', $r[2]);
    foreach ($authors as $author) {
        $row = $r;
        $row[2] = $author;
        $firstNF[] = $row;
    }
}
$infCols = ['Book_ID', 'Book_Title', 'Author', 'Pub_ID', 'Pub_Name', 'Member_ID', 'Member_Name', 'Membership_Type', 'Borrowing_ID', 'Issue_Date', 'Due_Date', 'Reservation_ID', 'Reservation_Date', 'Fine'];

$tables2nf = [
    ['BOOK_2NF (PK: Book_ID)', ['Book_ID','Book_Title','Pub_ID','Pub_Name'], [
        ['B001','Database Systems','P01','Tech Publications'],
        ['B002','Data Structures','P02','Academic Press'],
        ['B003','Artificial Intelligence','P03','Smart Learning'],
        ['B004','Computer Networks','P04','Tech Publications'],
    ]],
    ['BOOK_AUTHOR_2NF (Composite PK: Book_ID, Author)', ['Book_ID','Author'], [
        ['B001','A. Rahman'],['B001','S. Ahmed'],['B002','M. Hasan'],['B002','R. Ahmed'],
        ['B003','T. Islam'],['B003','N. Hossain'],['B004','K. Chowdhury'],['B004','S. Rahman'],
    ]],
    ['BORROWING_2NF (PK: Borrowing_ID)', ['Borrowing_ID','Book_ID','Member_ID','Member_Name','Membership_Type','Issue_Date','Due_Date','Fine'], [
        ['BR001','B001','M001','Nila Sultana','Student','2025-06-01','2025-06-15','100'],
        ['BR002','B002','M002','Arif Khan','Faculty','2025-06-02','2025-06-16','0'],
        ['BR003','B003','M003','Fahim Ahmed','Student','2025-06-03','2025-06-17','50'],
        ['BR004','B004','M004','Nusrat Jahan','Faculty','2025-06-04','2025-06-18','0'],
    ]],
    ['RESERVATION_2NF (PK: Reservation_ID)', ['Reservation_ID','Book_ID','Member_ID','Member_Name','Membership_Type','Reservation_Date'], [
        ['R001','B001','M001','Nila Sultana','Student','2025-05-30'],
        ['R002','B002','M002','Arif Khan','Faculty','2025-06-01'],
        ['R003','B003','M003','Fahim Ahmed','Student','2025-06-02'],
        ['R004','B004','M004','Nusrat Jahan','Faculty','2025-06-03'],
    ]],
];

$tables3nf = [
    ['PUBLISHER (PK: Pub_ID)', ['Pub_ID','Pub_Name'], [
        ['P01','Tech Publications'],['P02','Academic Press'],['P03','Smart Learning'],['P04','Tech Publications'],
    ]],
    ['BOOK (PK: Book_ID, FK: Pub_ID)', ['Book_ID','Book_Title','Pub_ID'], [
        ['B001','Database Systems','P01'],['B002','Data Structures','P02'],
        ['B003','Artificial Intelligence','P03'],['B004','Computer Networks','P04'],
    ]],
    ['BOOK_AUTHOR (Composite PK: Book_ID, Author)', ['Book_ID','Author'], [
        ['B001','A. Rahman'],['B001','S. Ahmed'],['B002','M. Hasan'],['B002','R. Ahmed'],
        ['B003','T. Islam'],['B003','N. Hossain'],['B004','K. Chowdhury'],['B004','S. Rahman'],
    ]],
    ['MEMBER (PK: Member_ID)', ['Member_ID','Member_Name','Membership_Type'], [
        ['M001','Nila Sultana','Student'],['M002','Arif Khan','Faculty'],
        ['M003','Fahim Ahmed','Student'],['M004','Nusrat Jahan','Faculty'],
    ]],
    ['BORROWING (PK: Borrowing_ID, FKs: Book_ID, Member_ID)', ['Borrowing_ID','Book_ID','Member_ID','Issue_Date','Due_Date','Fine'], [
        ['BR001','B001','M001','2025-06-01','2025-06-15','100'],
        ['BR002','B002','M002','2025-06-02','2025-06-16','0'],
        ['BR003','B003','M003','2025-06-03','2025-06-17','50'],
        ['BR004','B004','M004','2025-06-04','2025-06-18','0'],
    ]],
    ['RESERVATION (PK: Reservation_ID, FKs: Book_ID, Member_ID)', ['Reservation_ID','Book_ID','Member_ID','Reservation_Date'], [
        ['R001','B001','M001','2025-05-30'],['R002','B002','M002','2025-06-01'],
        ['R003','B003','M003','2025-06-02'],['R004','B004','M004','2025-06-03'],
    ]],
];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card">
    <div class="card-head"><div><h2>Normalisation process</h2><p>Removing redundancy step by step from the sample library table</p></div></div>
    <div class="card-body">
        <div class="flow">
            <span class="flow-step">UNF</span><span class="flow-arrow">→</span>
            <span class="flow-step">1NF</span><span class="flow-arrow">→</span>
            <span class="flow-step">2NF</span><span class="flow-arrow">→</span>
            <span class="flow-step current">3NF</span>
        </div>

        <div class="tabs">
            <button class="tab active" data-tab="unf">Unnormalised</button>
            <button class="tab" data-tab="1nf">1NF</button>
            <button class="tab" data-tab="2nf">2NF</button>
            <button class="tab" data-tab="3nf">3NF</button>
        </div>

        <div class="tab-panel active" id="tab-unf">
            <div class="alert alert-warning">The <strong>Authors</strong> column holds multiple values in one cell, so the table violates 1NF. The composite key is {Book_ID, Author, Borrowing_ID, Reservation_ID}.</div>
            <div class="table-wrap"><table><thead><tr><?php foreach ($unfCols as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr></thead><tbody>
            <?php foreach ($unnormalized as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
            </tbody></table></div>
        </div>

        <div class="tab-panel" id="tab-1nf">
            <div class="alert alert-info"><strong>1NF rule:</strong> eliminate multi-valued attributes — every cell must contain a single atomic value. The <code class="inline">Authors</code> column is split into one row per author.</div>
            <div class="table-wrap"><table><thead><tr><?php foreach ($infCols as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr></thead><tbody>
            <?php foreach ($firstNF as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
            </tbody></table></div>
            <p class="hint" style="margin-top:10px;"><?= count($firstNF) ?> atomic rows produced from <?= count($unnormalized) ?> unnormalised rows.</p>
        </div>

        <div class="tab-panel" id="tab-2nf">
            <div class="alert alert-info"><strong>2NF rule:</strong> the table must be in 1NF and every non-prime attribute must depend on the whole primary key — remove partial dependencies.</div>
            <ul class="dep-list">
                <li>Book_ID → Book_Title, Pub_ID, Pub_Name</li>
                <li>Borrowing_ID → Book_ID, Member_ID, Member_Name, Membership_Type, Issue_Date, Due_Date, Fine</li>
                <li>Reservation_ID → Book_ID, Member_ID, Member_Name, Membership_Type, Reservation_Date</li>
            </ul>
            <div class="grid grid-2 mt16">
                <?php foreach ($tables2nf as [$title, $cols, $rows]): ?>
                <div style="border:1px solid var(--line);border-radius:8px;overflow:hidden;margin-bottom:14px;">
                    <div style="background:#f9fafb;padding:8px 12px;font-weight:700;font-size:12px;border-bottom:1px solid var(--line);"><?= e($title) ?></div>
                    <div class="table-wrap"><table><thead><tr><?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead><tbody>
                    <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                    </tbody></table></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="tab-panel" id="tab-3nf">
            <div class="alert alert-success"><strong>3NF rule:</strong> the table must be in 2NF and there must be no transitive dependencies between non-prime attributes.</div>
            <ul class="dep-list">
                <li>Book_ID → Pub_ID → Pub_Name <span class="text-muted">(transitive — remove Pub_Name from BOOK)</span></li>
                <li>Borrowing_ID → Member_ID → Member_Name, Membership_Type <span class="text-muted">(remove member details from BORROWING)</span></li>
                <li>Reservation_ID → Member_ID → Member_Name, Membership_Type <span class="text-muted">(remove member details from RESERVATION)</span></li>
            </ul>
            <div class="grid grid-2 mt16">
                <?php foreach ($tables3nf as [$title, $cols, $rows]): ?>
                <div style="border:1px solid var(--line);border-radius:8px;overflow:hidden;margin-bottom:14px;">
                    <div style="background:#ecfdf5;padding:8px 12px;font-weight:700;font-size:12px;border-bottom:1px solid var(--line);"><?= e($title) ?></div>
                    <div class="table-wrap"><table><thead><tr><?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead><tbody>
                    <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                    </tbody></table></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb0">
    <div class="card-head"><div><h2>Why normalisation matters here</h2></div></div>
    <div class="card-body">
        <div class="grid grid-3">
            <div><h4 style="font-size:13px;margin-bottom:6px;">No update anomalies</h4><p style="font-size:12px;color:var(--muted);">A publisher's name is stored once in PUBLISHER, not repeated in every book row.</p></div>
            <div><h4 style="font-size:13px;margin-bottom:6px;">No insertion anomalies</h4><p style="font-size:12px;color:var(--muted);">A new member can be added without needing a borrowing or reservation record.</p></div>
            <div><h4 style="font-size:13px;margin-bottom:6px;">No deletion anomalies</h4><p style="font-size:12px;color:var(--muted);">Deleting a reservation does not remove the member's details from the database.</p></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
