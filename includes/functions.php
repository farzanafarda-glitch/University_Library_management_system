<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/** HTML-escape helper. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to an absolute URL, or to a path relative to the current script.
 * If the file does not exist beside the current script, BASE_URL is used as
 * the root (so modules can still redirect to index.php / setup.php).
 */
function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
        header('Location: ' . $path);
        exit;
    }

    $relative = ltrim($path, '/');
    $targetFile = parse_url($relative, PHP_URL_PATH) ?: $relative;
    $scriptDir = dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__);

    if (is_file($scriptDir . DIRECTORY_SEPARATOR . $targetFile)) {
        $urlDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        header('Location: ' . rtrim($urlDir, '/') . '/' . $relative);
    } else {
        header('Location: ' . BASE_URL . '/' . $relative);
    }
    exit;
}

/** Flash messages stored in session. */
function setFlash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function getFlash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** CSS class for a status value. */
function statusClass(string $status): string
{
    return match (strtolower($status)) {
        'available', 'active', 'paid', 'fulfilled' => 'ok',
        'unavailable', 'inactive', 'unpaid', 'pending', 'overdue', 'expired' => 'warn',
        'cancelled' => 'muted',
        default => 'muted',
    };
}

/** Bootstrap-like badge markup without external CSS dependency. */
function badge(string $status): string
{
    $class = statusClass($status);
    return '<span class="badge badge-' . $class . '">' . e($status) . '</span>';
}

function money($amount): string
{
    return 'TK ' . number_format((float)$amount, 2);
}

function dateDisplay($date): string
{
    if (!$date) {
        return '<span class="text-muted">—</span>';
    }
    return e(date('d M Y', strtotime($date)));
}

/** Highlight overdue borrowings. */
function isOverdue(array $row): bool
{
    return empty($row['Return_Date']) && strtotime($row['Due_Date']) < strtotime(date('Y-m-d'));
}

/** Dashboard statistics used by several pages. */
function getStats(): array
{
    return [
        'books'          => (int)(Database::scalar('SELECT COUNT(*) FROM Book') ?? 0),
        'authors'        => (int)(Database::scalar('SELECT COUNT(*) FROM Author') ?? 0),
        'publishers'     => (int)(Database::scalar('SELECT COUNT(*) FROM Publisher') ?? 0),
        'members'        => (int)(Database::scalar("SELECT COUNT(*) FROM Member WHERE Membership_Status = 'Active'") ?? 0),
        'borrowed'       => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Return_Date IS NULL') ?? 0),
        'overdue'        => (int)(Database::scalar('SELECT COUNT(*) FROM Borrowing WHERE Return_Date IS NULL AND Due_Date < CURDATE()') ?? 0),
        'reservations'   => (int)(Database::scalar("SELECT COUNT(*) FROM Reservation WHERE Reservation_Status = 'Pending'") ?? 0),
        'fines_paid'     => (float)(Database::scalar("SELECT IFNULL(SUM(Fine_Amount),0) FROM Fine WHERE Payment_Status = 'Paid'") ?? 0),
        'fines_unpaid'   => (float)(Database::scalar("SELECT IFNULL(SUM(Fine_Amount),0) FROM Fine WHERE Payment_Status = 'Unpaid'") ?? 0),
        'available'      => (int)(Database::scalar("SELECT COUNT(*) FROM Book WHERE Availability_Status = 'Available'") ?? 0),
        'triggers'       => (int)(Database::scalar("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()") ?? 0),
        'indexes'        => (int)(Database::scalar("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME <> 'PRIMARY'") ?? 0),
    ];
}

/** Render flash messages. */
function renderFlash(): void
{
    foreach (getFlash() as $flash) {
        echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
}

/** Pagination helper: returns [offset, totalPages] for a page number. */
function pagination(int $total, int $perPage = 10, int $page = 1): array
{
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    return [($page - 1) * $perPage, $totalPages, $page];
}

/** Render pagination links for the current page. */
function renderPagination(int $page, int $totalPages, string $base = ''): void
{
    if ($totalPages <= 1) {
        return;
    }
    echo '<div class="pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $url = $base . (str_contains($base, '?') ? '&' : '?') . 'page=' . $i;
        echo '<a href="' . e($url) . '" class="' . ($i === $page ? 'active' : '') . '">' . $i . '</a>';
    }
    echo '</div>';
}

/** Convert a list of DB rows into an HTML table. */
function renderTable(array $rows, array $columns): void
{
    if (empty($rows)) {
        echo '<div class="empty-state">No records found.</div>';
        return;
    }
    echo '<div class="table-wrap"><table><thead><tr>';
    foreach ($columns as $label) {
        echo '<th>' . e($label) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . $cell . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
