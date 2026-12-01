<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Task 3 · RAID 4 Recovery';
$pageSubtitle = 'Parity calculation, single-disk failure simulation and data reconstruction';
$active = 'recovery';

$defaults = ['1010', '1100', '0111', '1001', '0011', '1110'];
$labels = ['Book Data', 'Author Data', 'Publisher Data', 'Member Data', 'Borrowing Data', 'Reservation Data'];
$values = $defaults;
$failedIndex = 4; // D5
$calculation = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [];
    for ($i = 0; $i < 6; $i++) {
        $v = trim($_POST['d' . ($i + 1)] ?? '');
        if (!preg_match('/^[01]{4}$/', $v)) {
            $error = 'All six blocks must be exactly 4 binary digits (0 or 1).';
            break;
        }
        $values[] = $v;
    }
    $failedIndex = max(0, min(5, (int)($_POST['failed'] ?? 4)));
    if (!$error) {
        $calculation = computeRaid4($values, $failedIndex);
    }
}

/** XOR two 4-bit strings bit by bit. */
function xorBits(string $a, string $b): string
{
    $out = '';
    for ($i = 0; $i < strlen($a); $i++) {
        $out .= ($a[$i] === $b[$i]) ? '0' : '1';
    }
    return $out;
}

/** Compute parity, simulate a failed disk, and recover it. */
function computeRaid4(array $blocks, int $failed): array
{
    $paritySteps = [];
    $p = $blocks[0];
    $paritySteps[] = ['label' => 'Start (D1)', 'result' => $p, 'detail' => $blocks[0]];
    for ($i = 1; $i < 6; $i++) {
        $before = $p;
        $p = xorBits($p, $blocks[$i]);
        $paritySteps[] = [
            'label' => '⊕ D' . ($i + 1),
            'result' => $p,
            'detail' => $before . ' ⊕ ' . $blocks[$i] . ' = ' . $p,
        ];
    }

    $recoveredSteps = [];
    $r = $p;
    $recoveredSteps[] = ['label' => 'Start (P)', 'result' => $r, 'detail' => $p];
    for ($i = 0; $i < 6; $i++) {
        if ($i === $failed) continue;
        $before = $r;
        $r = xorBits($r, $blocks[$i]);
        $recoveredSteps[] = [
            'label' => '⊕ D' . ($i + 1),
            'result' => $r,
            'detail' => $before . ' ⊕ ' . $blocks[$i] . ' = ' . $r,
        ];
    }

    return [
        'parity' => $p,
        'parity_steps' => $paritySteps,
        'recovered' => $r,
        'recovery_steps' => $recoveredSteps,
        'original' => $blocks[$failed],
        'verified' => $r === $blocks[$failed],
        'failed' => $failed,
    ];
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card">
    <div class="card-head"><div><h2>RAID Level 4 configuration</h2><p>Six data disks (D1–D6) and one dedicated parity disk (P), 4 bits per block</p></div></div>
    <div class="card-body">
        <form method="post">
            <div class="form-grid cols-3">
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <div class="form-group">
                        <label>D<?= $i + 1 ?> · <?= e($labels[$i]) ?></label>
                        <input type="text" name="d<?= $i + 1 ?>" value="<?= e($values[$i]) ?>" maxlength="4" pattern="[01]{4}" required style="font-family:Consolas,monospace;letter-spacing:4px;font-size:16px;">
                    </div>
                <?php endfor; ?>
                <div class="form-group">
                    <label>Disk to simulate as failed</label>
                    <select name="failed"><?php for ($i = 0; $i < 6; $i++): ?><option value="<?= $i ?>" <?= $failedIndex === $i ? 'selected' : '' ?>>D<?= $i + 1 ?> · <?= e($labels[$i]) ?></option><?php endfor; ?></select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Calculate Parity &amp; Recover</button>
                <a href="recovery.php" class="btn btn-ghost">Reset to Report Values</a>
            </div>
        </form>

        <?php if ($error): ?><div class="alert alert-danger" style="margin-top:16px;"><?= e($error) ?></div><?php endif; ?>
    </div>
</div>

<?php if ($calculation): ?>
<?php $c = $calculation; ?>
<div class="card">
    <div class="card-head"><div><h2>(a) RAID 4 structure</h2><p>Block-level striping across D1–D6 with a single dedicated parity disk</p></div></div>
    <div class="card-body">
        <div class="disk-grid">
            <?php foreach ($values as $i => $v): ?>
                <div class="disk <?= $i === $c['failed'] ? 'failed' : '' ?>">
                    <div class="disk-name">D<?= $i + 1 ?><?= $i === $c['failed'] ? ' · FAILED' : '' ?></div>
                    <div class="disk-bits"><?= $i === $c['failed'] ? '????' : e($v) ?></div>
                    <div class="disk-label"><?= e($labels[$i]) ?></div>
                </div>
            <?php endforeach; ?>
            <div class="disk parity"><div class="disk-name">P · Parity</div><div class="disk-bits"><?= e($c['parity']) ?></div><div class="disk-label">XOR of all six data disks</div></div>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><div><h2>(b) Parity calculation</h2><p>P = D1 ⊕ D2 ⊕ D3 ⊕ D4 ⊕ D5 ⊕ D6</p></div><span class="badge badge-info">Result: <?= e($c['parity']) ?></span></div>
        <div class="card-body">
            <?php foreach ($c['parity_steps'] as $s): ?>
                <div class="xor-line"><span style="display:inline-block;width:70px;color:var(--muted);"><?= e($s['label']) ?></span> <strong><?= e($s['result']) ?></strong> <span class="text-muted">— <?= e($s['detail']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>(c) Recover D<?= $c['failed'] + 1 ?></h2><p>D<?= $c['failed'] + 1 ?> = P ⊕ all remaining data blocks</p></div><span class="badge badge-info">Result: <?= e($c['recovered']) ?></span></div>
        <div class="card-body">
            <?php foreach ($c['recovery_steps'] as $s): ?>
                <div class="xor-line"><span style="display:inline-block;width:70px;color:var(--muted);"><?= e($s['label']) ?></span> <strong><?= e($s['result']) ?></strong> <span class="text-muted">— <?= e($s['detail']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>(d) Verification</h2><p>Recovered block compared with the original value</p></div>
        <?= $c['verified'] ? '<span class="badge badge-ok">✓ Verified — values match</span>' : '<span class="badge badge-danger">✗ Mismatch</span>' ?>
    </div>
    <div class="card-body"><div class="kv">
        <dt>Original D<?= $c['failed'] + 1 ?></dt><dd style="font-family:Consolas,monospace;font-size:16px;"><?= e($c['original']) ?></dd>
        <dt>Recovered D<?= $c['failed'] + 1 ?></dt><dd style="font-family:Consolas,monospace;font-size:16px;"><?= e($c['recovered']) ?></dd>
        <dt>Parity block P</dt><dd style="font-family:Consolas,monospace;font-size:16px;"><?= e($c['parity']) ?></dd>
        <dt>Result</dt><dd><?= $c['verified'] ? 'The recovered value matches the original block exactly.' : 'The recovered value does not match — check the input values.' ?></dd>
    </div></div>
</div>
<?php else: ?>
<div class="alert alert-info">Submit the six 4-bit blocks to see the parity calculation, simulated disk failure and recovery steps.</div>
<?php endif; ?>

<div class="card mb0">
    <div class="card-head"><div><h2>(e) Why RAID 4 recovers from a single disk failure</h2></div></div>
    <div class="card-body">
        <p style="font-size:13px;">RAID 4 stores one XOR parity block for every stripe on a dedicated parity disk. Because XOR is its own inverse (<code class="inline">A ⊕ A = 0</code> and <code class="inline">A ⊕ 0 = A</code>), any single missing data block can be rebuilt by XOR-ing the parity block with all surviving data blocks:</p>
        <pre class="sql">Dₓ = P ⊕ D1 ⊕ D2 ⊕ ... ⊕ Dₙ  (excluding the failed disk Dₓ)</pre>
        <p style="font-size:13px;margin-top:12px;">As long as at most one data disk fails, the parity block contains enough information to reconstruct the lost data exactly. RAID 4 cannot recover two simultaneous data-disk failures with only one parity block. The dedicated parity disk is also a write bottleneck because every write must update it.</p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
