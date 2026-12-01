<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Task 5 · Hashing & Indexing';
$pageSubtitle = 'B-Tree, B+ Tree, search demonstrations and real MySQL indexes';
$active = 'indexing';

$books = Database::fetchAll('SELECT Book_ID, Title FROM Book ORDER BY Book_ID');
$bookMap = [];
foreach ($books as $b) { $bookMap[(int)$b['Book_ID']] = $b['Title']; }

$indexes = Database::fetchAll("
    SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS Columns_List, NON_UNIQUE
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
    GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
    ORDER BY TABLE_NAME, INDEX_NAME
");

$explain = Database::fetchAll('EXPLAIN SELECT * FROM Book WHERE Book_ID = 112');
$explainTitle = Database::fetchAll("EXPLAIN SELECT * FROM Book WHERE Title LIKE 'Database%'");

$btreeSearch = [
    ['Start at root [109]. Since 112 &gt; 109, follow the right child pointer.'],
    ['Arrive at internal node [112]. The search key matches 112.'],
    ['Follow the associated data pointer to retrieve the book record.'],
    ['<strong>Result:</strong> Book_ID = 112 found — <em>' . e($bookMap[112] ?? 'Distributed Systems') . '</em>'],
];
$bplusSearch = [
    ['Start at root [107]. Since 105 &lt; 107, follow the left child pointer.'],
    ['Arrive at internal node [103, 105]. Since 105 &gt;= 105, follow the third (rightmost) child pointer.'],
    ['Arrive at leaf node [105, 106]. The key 105 is found in this leaf.'],
    ['Follow the record pointer to retrieve the book record.'],
    ['<strong>Result:</strong> Book_ID = 105 found — <em>' . e($bookMap[105] ?? 'Artificial Intelligence') . '</em>'],
];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card">
    <div class="card-head"><div><h2>Scenario</h2><p>Keys inserted in ascending order: 101 … 113 · Maximum 3 keys per node · Trees remain balanced</p></div><span class="badge badge-info">13 keys</span></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>Book_ID</th><th>Book_Title</th><th>Book_ID</th><th>Book_Title</th><th>Book_ID</th><th>Book_Title</th></tr></thead><tbody>
    <?php for ($i = 0; $i < 5; $i++): ?>
        <tr>
        <?php for ($j = 0; $j < 3; $j++): $id = 101 + $i + $j * 5; ?>
            <?php if ($id <= 113): ?><td><strong><?= $id ?></strong></td><td><?= e($bookMap[$id] ?? '—') ?></td><?php else: ?><td>—</td><td>—</td><?php endif; ?>
        <?php endfor; ?>
        </tr>
    <?php endfor; ?>
    </tbody></table></div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>(a) B-Tree after all insertions</h2><p>Keys appear in both internal and leaf nodes (max 3 keys per node)</p></div></div>
        <div class="card-body">
            <div class="tree">
                <div class="tree-node root">[ 109 ]</div>
                <div class="tree-connector"></div>
                <div class="tree-level">
                    <div class="tree-node">[ 103 | 106 ]</div>
                    <div class="tree-node">[ 112 ]</div>
                </div>
                <div class="tree-connector"></div>
                <div class="tree-level">
                    <div class="tree-node leaf">[101, 102]</div>
                    <div class="tree-node leaf">[104, 105]</div>
                    <div class="tree-node leaf">[107, 108]</div>
                    <div class="tree-node leaf">[110, 111]</div>
                    <div class="tree-node leaf">[113]</div>
                </div>
            </div>
            <p class="hint" style="text-align:center;margin-top:14px;">Root: [109] · Left internal: [103, 106] · Right internal: [112]</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>(b) B+ Tree after all insertions</h2><p>All keys appear in linked leaves; internal nodes hold separators only</p></div></div>
        <div class="card-body">
            <div class="tree">
                <div class="tree-node root">[ 107 ]</div>
                <div class="tree-connector"></div>
                <div class="tree-level">
                    <div class="tree-node">[ 103 | 105 ]</div>
                    <div class="tree-node">[ 109 | 111 ]</div>
                </div>
                <div class="tree-connector"></div>
                <div class="leaf-chain">
                    <span class="tree-node leaf">[101, 102]</span><span class="arrow">→</span>
                    <span class="tree-node leaf">[103, 104]</span><span class="arrow">→</span>
                    <span class="tree-node leaf">[105, 106]</span><span class="arrow">→</span>
                    <span class="tree-node leaf">[107, 108]</span><span class="arrow">→</span>
                    <span class="tree-node leaf">[109, 110]</span><span class="arrow">→</span>
                    <span class="tree-node leaf">[111, 112, 113]</span>
                </div>
            </div>
            <p class="hint" style="text-align:center;margin-top:14px;">Root: [107] · Internal: [103, 105] and [109, 111] · Leaves linked left to right</p>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>(c) Search Book_ID = 112 in B-Tree</h2><p>3 node comparisons to reach the key</p></div><span class="badge badge-ok">Found</span></div>
        <div class="card-body"><ol class="search-steps"><?php foreach ($btreeSearch as $step): ?><li><?= $step ?></li><?php endforeach; ?></ol></div>
    </div>
    <div class="card">
        <div class="card-head"><div><h2>(d) Search Book_ID = 105 in B+ Tree</h2><p>Root → internal node → leaf node</p></div><span class="badge badge-ok">Found</span></div>
        <div class="card-body"><ol class="search-steps"><?php foreach ($bplusSearch as $step): ?><li><?= $step ?></li><?php endforeach; ?></ol></div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Real indexes in MySQL</h2><p>Created by the installer — these accelerate the same kind of lookups</p></div><span class="badge badge-info"><?= count($indexes) ?> indexes</span></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>Table</th><th>Index Name</th><th>Column(s)</th><th>Non-Unique</th></tr></thead><tbody>
    <?php foreach ($indexes as $idx): ?><tr>
        <td class="cell-title"><?= e($idx['TABLE_NAME']) ?></td><td><?= e($idx['INDEX_NAME']) ?></td>
        <td><?= e($idx['Columns_List']) ?></td><td><?= $idx['NON_UNIQUE'] == 0 ? '<span class="badge badge-ok">No (UNIQUE)</span>' : '<span class="badge badge-muted">Yes</span>' ?></td>
    </tr><?php endforeach; ?>
    </tbody></table></div></div>
</div>

<div class="grid grid-2">
    <div class="card"><div class="card-head"><div><h3>EXPLAIN · primary key lookup</h3><p><code class="inline">SELECT * FROM Book WHERE Book_ID = 112</code></p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>table</th><th>type</th><th>possible_keys</th><th>key</th><th>rows</th><th>Extra</th></tr></thead><tbody>
    <?php foreach ($explain as $r): ?><tr><td><?= e($r['table']) ?></td><td><span class="badge badge-ok"><?= e($r['type']) ?></span></td><td><?= e($r['possible_keys'] ?: '—') ?></td><td><?= e($r['key'] ?: '—') ?></td><td><?= e($r['rows']) ?></td><td><?= e($r['Extra'] ?: '—') ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>

    <div class="card"><div class="card-head"><div><h3>EXPLAIN · secondary index lookup</h3><p><code class="inline">SELECT * FROM Book WHERE Title LIKE 'Database%'</code></p></div></div>
    <div class="card-body tight"><div class="table-wrap"><table><thead><tr><th>table</th><th>type</th><th>possible_keys</th><th>key</th><th>rows</th><th>Extra</th></tr></thead><tbody>
    <?php foreach ($explainTitle as $r): ?><tr><td><?= e($r['table']) ?></td><td><span class="badge badge-ok"><?= e($r['type']) ?></span></td><td><?= e($r['possible_keys'] ?: '—') ?></td><td><?= e($r['key'] ?: '—') ?></td><td><?= e($r['rows']) ?></td><td><?= e($r['Extra'] ?: '—') ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>

<div class="card mb0"><div class="card-head"><div><h2>Hashing vs indexing</h2></div></div><div class="card-body">
<div class="grid grid-2">
<div><h4 style="font-size:13px;">Hashing</h4><p style="font-size:12px;color:var(--muted);">A hash function maps a search key directly to a bucket address. Equality lookups are O(1) on average, but range queries and ordered scans are not supported. Collisions are handled by chaining or open addressing.</p></div>
<div><h4 style="font-size:13px;">B-Tree / B+ Tree indexing</h4><p style="font-size:12px;color:var(--muted);">Balanced multi-way trees keep data sorted and support both equality and range searches in O(log n). B+ Trees keep all records in linked leaves, which makes sequential scans efficient — this is why MySQL InnoDB uses B+ Trees for its indexes.</p></div>
</div>
</div></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
