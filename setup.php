<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$sqlFile = __DIR__ . '/database/library_management.sql';

// A fresh installation must remain reachable before any account exists.
// Once the database is installed, only an Admin may reinstall it.
if (Database::isReady()) {
    requireRole(['Admin']);
}
$log = [];
$error = '';
$success = false;

/** Split a SQL dump into individual statements, honoring DELIMITER directives. */
function splitSqlStatements(string $sqlText): array
{
    $delimiter = ';';
    $statements = [];
    $buffer = '';
    $lines = preg_split('/\r\n|\r|\n/', $sqlText);

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '#')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)/i', $trim, $m)) {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
                $buffer = '';
            }
            $delimiter = $m[1];
            continue;
        }
        $buffer .= $line . "\n";
        if (substr(rtrim($line), -strlen($delimiter)) === $delimiter) {
            $stmt = rtrim($buffer);
            $stmt = substr($stmt, 0, strlen($stmt) - strlen($delimiter));
            if (trim($stmt) !== '') {
                $statements[] = trim($stmt);
            }
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
    try {
        if (!is_file($sqlFile)) {
            throw new RuntimeException('SQL file not found: ' . $sqlFile);
        }
        $conn = Database::connectServer();

        // Start from a clean database so the project always matches the report.
        if (!$conn->query('DROP DATABASE IF EXISTS ' . DB_NAME)) {
            throw new RuntimeException('Could not drop database: ' . $conn->error);
        }
        $log[] = 'Dropped existing database (if any).';
        if (!$conn->query('CREATE DATABASE ' . DB_NAME . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) {
            throw new RuntimeException('Could not create database: ' . $conn->error);
        }
        $log[] = 'Created database ' . DB_NAME . '.';

        // Reset the cached connection so it points to the new DB.
        $ref = new ReflectionClass(Database::class);
        $prop = $ref->getProperty('connection');
        $prop->setAccessible(true);
        $prop->setValue(null, null);

        $statements = splitSqlStatements(file_get_contents($sqlFile));
        $done = 0;
        foreach ($statements as $stmt) {
            $preview = preg_replace('/\s+/', ' ', substr(trim($stmt), 0, 62));
            if (!Database::execute($stmt)) {
                throw new RuntimeException('Failed: ' . $preview . ' → ' . Database::$lastError);
            }
            $done++;
            $log[] = '[' . str_pad((string)$done, 2, '0', STR_PAD_LEFT) . '] OK  ' . $preview;
        }

        $stats = getStats();
        $log[] = 'Verification: ' . $stats['books'] . ' books, ' . $stats['members'] . ' members, '
            . $stats['borrowed'] . ' active borrowings, ' . $stats['triggers'] . ' triggers, ' . $stats['indexes'] . ' indexes.';
        $success = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $log[] = 'ERROR: ' . $error;
    }
}

$ready = Database::isReady();
$pageTitle = 'Database Setup';
$active = 'setup';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="setup-wrap">
    <?php if ($success): ?>
        <div class="alert alert-success">
            <strong>Database installed successfully.</strong> All tables, sample data, triggers, indexes and MySQL user accounts are ready.
        </div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"><strong>Installation failed.</strong> <?= e($error) ?></div>
    <?php elseif ($ready): ?>
        <div class="alert alert-info">
            <strong>Database is already installed.</strong> You can use the application normally. Reinstalling will erase all current data and restore the original sample data.
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <strong>Database not detected.</strong> Click the install button below to create everything automatically.
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>One-click database installer</h2>
                <p>Runs <code class="inline">database/library_management.sql</code> against your local XAMPP MySQL server.</p>
            </div>
            <span class="badge <?= $ready ? 'badge-ok' : 'badge-warn' ?>"><?= $ready ? 'Installed' : 'Not installed' ?></span>
        </div>
        <div class="card-body">
            <div class="setup-step"><div class="step-num">1</div><div><strong>Start Apache and MySQL in XAMPP</strong><p>Open XAMPP Control Panel and press Start for both Apache and MySQL.</p></div></div>
            <div class="setup-step"><div class="step-num">2</div><div><strong>Create the database objects</strong><p>Tables, constraints, indexes, triggers, sample rows and MySQL users are created from the SQL file.</p></div></div>
            <div class="setup-step"><div class="step-num">3</div><div><strong>Log in to the application</strong><p>Use one of the demo accounts shown on the login page.</p></div></div>

            <div class="divider"></div>
            <div class="kv">
                <dt>MySQL host</dt><dd><?= e(DB_HOST) ?></dd>
                <dt>Database name</dt><dd><?= e(DB_NAME) ?></dd>
                <dt>SQL source</dt><dd>database/library_management.sql</dd>
                <dt>MySQL accounts</dt><dd>lib_admin, lib_librarian, lib_member</dd>
            </div>

            <form method="post" class="form-actions" onsubmit="return confirm('This will delete all current data in <?= e(DB_NAME) ?>. Continue?');">
                <input type="hidden" name="action" value="install">
                <button type="submit" class="btn btn-primary">Install / Reinstall Database</button>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/">Go to Login</a>
            </form>

            <?php if ($log): ?>
                <div class="log-box"><?= e(implode("\n", $log)) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
