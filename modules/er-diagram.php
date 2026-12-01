<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Task 1 · ER Diagram';
$pageSubtitle = 'Entities, attributes, domains, candidate keys, primary keys and relationships';
$active = 'er-diagram';

$entities = [
    ['Book', 'Book_ID, Title, ISBN, Publication_Year, Category, Edition, Availability_Status, Publisher_ID',
     'INT, VARCHAR(200), VARCHAR(20), INT, VARCHAR(100), VARCHAR(50), VARCHAR(20), INT', 'Book_ID, ISBN', 'Book_ID'],
    ['Author', 'Author_ID, Full_Name, Nationality, Date_of_Birth, Biography',
     'INT, VARCHAR(150), VARCHAR(100), DATE, TEXT', 'Author_ID', 'Author_ID'],
    ['Publisher', 'Publisher_ID, Publisher_Name, Address, Contact_Number, Website',
     'INT, VARCHAR(150), VARCHAR(255), VARCHAR(20), VARCHAR(255)', 'Publisher_ID, Website', 'Publisher_ID'],
    ['Member', 'Member_ID, Full_Name, Email, Phone_Number, Membership_Type, Registration_Date, Membership_Status',
     'INT, VARCHAR(150), VARCHAR(150), VARCHAR(20), VARCHAR(20), DATE, VARCHAR(20)', 'Member_ID, Email', 'Member_ID'],
    ['Borrowing', 'Borrowing_ID, Member_ID, Book_ID, Issue_Date, Due_Date, Return_Date, Fine_Amount',
     'INT, INT, INT, DATE, DATE, DATE, DECIMAL(10,2)', 'Borrowing_ID', 'Borrowing_ID'],
    ['Reservation', 'Reservation_ID, Member_ID, Book_ID, Reservation_Date, Expiry_Date, Reservation_Status',
     'INT, INT, INT, DATE, DATE, VARCHAR(20)', 'Reservation_ID', 'Reservation_ID'],
    ['Fine', 'Fine_ID, Borrowing_ID, Fine_Amount, Payment_Date, Payment_Status',
     'INT, INT, DECIMAL(10,2), DATE, VARCHAR(20)', 'Fine_ID', 'Fine_ID'],
    ['Book_Author', 'Book_ID, Author_ID', 'INT, INT', 'Book_ID + Author_ID', 'Book_ID, Author_ID'],
];

$relationships = [
    ['Publisher — Book', 'publishes', '1 : N', 'A publisher publishes many books; each book has one publisher.'],
    ['Book — Author', 'written by (Book_Author)', 'M : N', 'Resolved by the associative entity Book_Author with composite key (Book_ID, Author_ID).'],
    ['Member — Book', 'borrows (Borrowing)', 'M : N', 'A member borrows many books; a book can be borrowed many times over time.'],
    ['Member — Book', 'reserves (Reservation)', 'M : N', 'Reservations track unavailable books with expiry and status.'],
    ['Borrowing — Fine', 'incurs', '1 : 1', 'A fine is tied to exactly one borrowing record (weak/strong dependency).'],
];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card">
    <div class="card-head"><div><h2>Entity specification</h2><p>One row per entity, with attribute domains and keys</p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table>
    <thead><tr><th>Entity</th><th>Attribute list</th><th>Domain of each attribute</th><th>Candidate key(s)</th><th>Primary key</th></tr></thead>
    <tbody><?php foreach ($entities as $row): ?><tr>
        <td class="cell-title"><?= e($row[0]) ?></td>
        <td style="font-size:12px;"><?= e($row[1]) ?></td>
        <td style="font-size:12px;" class="text-muted"><?= e($row[2]) ?></td>
        <td style="font-size:12px;"><?= e($row[3]) ?></td>
        <td><span class="badge badge-ok"><?= e($row[4]) ?></span></td>
    </tr><?php endforeach; ?></tbody></table></div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Detailed ER diagram</h2><p>Entity sets with attributes, keys, relationship sets with cardinality and roles</p></div></div>
    <div class="card-body">
        <div class="er-canvas">
            <div class="er-row">
                <div class="er-entity"><h4>Publisher</h4><ul>
                    <li><span class="pk">PK</span> Publisher_ID</li><li>Publisher_Name</li><li>Address</li><li>Contact_Number</li><li>Website <span class="fk">(CK)</span></li></ul></div>
                <div class="er-rel">publishes<br><small>1 : N</small></div>
                <div class="er-entity"><h4>Book</h4><ul>
                    <li><span class="pk">PK</span> Book_ID</li><li>Title</li><li>ISBN <span class="fk">(CK)</span></li><li>Publication_Year</li><li>Category</li><li>Edition</li><li>Availability_Status</li><li><span class="fk">FK</span> Publisher_ID</li></ul></div>
            </div>
            <div class="er-note">Each Book has exactly one Publisher; a Publisher may publish zero or many Books.</div>

            <div class="er-row">
                <div class="er-entity"><h4>Author</h4><ul>
                    <li><span class="pk">PK</span> Author_ID</li><li>Full_Name</li><li>Nationality</li><li>Date_of_Birth</li><li>Biography</li></ul></div>
                <div class="er-rel">writes<br><small>M : N</small></div>
                <div class="er-entity weak"><h4>Book_Author (associative)</h4><ul>
                    <li><span class="pk">PK/FK</span> Book_ID</li><li><span class="pk">PK/FK</span> Author_ID</li></ul></div>
                <div class="er-rel">belongs to<br><small>M : 1</small></div>
                <div class="er-entity"><h4>Book</h4><ul><li><span class="pk">PK</span> Book_ID</li><li>Title</li></ul></div>
            </div>
            <div class="er-note">The M:N relationship Book–Author is decomposed into the associative entity Book_Author.</div>

            <div class="er-row">
                <div class="er-entity"><h4>Member</h4><ul>
                    <li><span class="pk">PK</span> Member_ID</li><li>Full_Name</li><li>Email <span class="fk">(CK)</span></li><li>Phone_Number</li><li>Membership_Type {Student, Faculty}</li><li>Registration_Date</li><li>Membership_Status {Active, Inactive}</li></ul></div>
                <div class="er-rel">borrows<br><small>1 : N</small></div>
                <div class="er-entity"><h4>Borrowing (relationship set)</h4><ul>
                    <li><span class="pk">PK</span> Borrowing_ID</li><li><span class="fk">FK</span> Member_ID</li><li><span class="fk">FK</span> Book_ID</li><li>Issue_Date</li><li>Due_Date</li><li>Return_Date</li><li>Fine_Amount</li></ul></div>
                <div class="er-rel">of<br><small>N : 1</small></div>
                <div class="er-entity"><h4>Book</h4><ul><li><span class="pk">PK</span> Book_ID</li><li>Title</li><li>Availability_Status</li></ul></div>
            </div>

            <div class="er-row">
                <div class="er-entity"><h4>Member</h4><ul><li><span class="pk">PK</span> Member_ID</li><li>Full_Name</li></ul></div>
                <div class="er-rel">reserves<br><small>1 : N</small></div>
                <div class="er-entity"><h4>Reservation (relationship set)</h4><ul>
                    <li><span class="pk">PK</span> Reservation_ID</li><li><span class="fk">FK</span> Member_ID</li><li><span class="fk">FK</span> Book_ID</li><li>Reservation_Date</li><li>Expiry_Date</li><li>Reservation_Status</li></ul></div>
                <div class="er-rel">for<br><small>N : 1</small></div>
                <div class="er-entity"><h4>Book</h4><ul><li><span class="pk">PK</span> Book_ID</li><li>Title</li></ul></div>
            </div>

            <div class="er-row">
                <div class="er-entity"><h4>Borrowing</h4><ul><li><span class="pk">PK</span> Borrowing_ID</li></ul></div>
                <div class="er-rel">incurs<br><small>1 : 1</small></div>
                <div class="er-entity weak"><h4>Fine (weak entity)</h4><ul>
                    <li><span class="pk">PK</span> Fine_ID</li><li><span class="fk">FK</span> Borrowing_ID (UNIQUE)</li><li>Fine_Amount</li><li>Payment_Date</li><li>Payment_Status</li><li>Overdue_Days</li><li>Daily_Fine_Rate</li></ul></div>
            </div>

            <div class="legend">
                <span><b><span style="color:#dc2626;">PK</span></b> Primary key</span>
                <span><b><span style="color:#0369a1;">FK</span></b> Foreign key</span>
                <span><b>CK</b> Candidate key</span>
                <span><b>Dashed border</b> Weak / associative entity</span>
                <span><b>Diamond</b> Relationship set with cardinality</span>
            </div>
        </div>
    </div>
</div>

<div class="card mb0">
    <div class="card-head"><div><h2>Relationship sets and cardinality</h2><p>Roles, participation and business meaning</p></div></div>
    <div class="card-body tight"><table><thead><tr><th>Entities</th><th>Relationship</th><th>Cardinality</th><th>Description / roles</th></tr></thead><tbody>
    <?php foreach ($relationships as $r): ?><tr><td class="cell-title"><?= e($r[0]) ?></td><td><?= e($r[1]) ?></td><td><span class="badge badge-info"><?= e($r[2]) ?></span></td><td><?= e($r[3]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
