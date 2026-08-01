<?php
/**
 * Migration Utility: Check Unconfigured Rooms
 *
 * Lists all rooms where layout_configured = 0 or IS NULL,
 * and shows how many legacy allocations each room has.
 *
 * Can be run from CLI:  php database/migrations/check-unconfigured-rooms.php
 * Or accessed via browser.
 *
 * Requirements: 17.4, 17.5
 */

$isCli = (php_sapi_name() === 'cli');

// Bootstrap
$rootDir = dirname(__DIR__, 2);
require_once $rootDir . '/config/database.php';

$conn = getDBConnection();

// ── Query 1: Unconfigured rooms ──────────────────────────────────────────────
$unconfiguredQuery = "
    SELECT
        r.room_id,
        r.room_no,
        r.building,
        r.capacity,
        r.rows,
        r.columns,
        r.layout_configured,
        COUNT(sa.allocation_id) AS legacy_allocation_count
    FROM rooms r
    LEFT JOIN seating_allocation sa
        ON sa.room_id = r.room_id
        AND sa.seat_position_id IS NULL
    WHERE r.layout_configured = 0
       OR r.layout_configured IS NULL
    GROUP BY r.room_id, r.room_no, r.building, r.capacity, r.rows, r.columns, r.layout_configured
    ORDER BY r.room_no ASC
";

$result = $conn->query($unconfiguredQuery);
$unconfiguredRooms = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $unconfiguredRooms[] = $row;
    }
    $result->free();
}

// ── Query 2: Overall summary counts ─────────────────────────────────────────
$summaryQuery = "
    SELECT
        COUNT(*) AS total_rooms,
        SUM(CASE WHEN layout_configured = 1 THEN 1 ELSE 0 END) AS configured_rooms,
        SUM(CASE WHEN layout_configured = 0 OR layout_configured IS NULL THEN 1 ELSE 0 END) AS unconfigured_rooms
    FROM rooms
";
$summaryResult = $conn->query($summaryQuery);
$summary = $summaryResult ? $summaryResult->fetch_assoc() : ['total_rooms' => 0, 'configured_rooms' => 0, 'unconfigured_rooms' => 0];

// ── Query 3: Total legacy allocations across all rooms ───────────────────────
$legacyQuery = "
    SELECT COUNT(*) AS total_legacy
    FROM seating_allocation
    WHERE seat_position_id IS NULL
";
$legacyResult = $conn->query($legacyQuery);
$legacyRow = $legacyResult ? $legacyResult->fetch_assoc() : ['total_legacy' => 0];

closeDBConnection($conn);

// ── Output ───────────────────────────────────────────────────────────────────
if ($isCli) {
    outputCli($summary, $legacyRow, $unconfiguredRooms);
} else {
    outputHtml($summary, $legacyRow, $unconfiguredRooms);
}

// ── CLI output ───────────────────────────────────────────────────────────────
function outputCli(array $summary, array $legacyRow, array $rooms): void
{
    echo "\n=== Unconfigured Rooms Report ===\n\n";
    echo "Total rooms          : {$summary['total_rooms']}\n";
    echo "Configured rooms     : {$summary['configured_rooms']}\n";
    echo "Unconfigured rooms   : {$summary['unconfigured_rooms']}\n";
    echo "Total legacy allocs  : {$legacyRow['total_legacy']}\n\n";

    if (empty($rooms)) {
        echo "All rooms have configured layouts. No action required.\n\n";
        return;
    }

    $colWidths = [8, 12, 20, 10, 6, 8, 16];
    $headers   = ['Room ID', 'Room No', 'Building', 'Capacity', 'Rows', 'Columns', 'Legacy Allocs'];

    $line = '+' . implode('+', array_map(fn($w) => str_repeat('-', $w + 2), $colWidths)) . '+';
    echo $line . "\n";
    echo '| ' . implode(' | ', array_map(fn($h, $w) => str_pad($h, $w), $headers, $colWidths)) . " |\n";
    echo $line . "\n";

    foreach ($rooms as $room) {
        $cols = [
            $room['room_id'],
            $room['room_no'],
            $room['building'] ?? '-',
            $room['capacity'],
            $room['rows'] ?? '-',
            $room['columns'] ?? '-',
            $room['legacy_allocation_count'],
        ];
        echo '| ' . implode(' | ', array_map(fn($v, $w) => str_pad((string)$v, $w), $cols, $colWidths)) . " |\n";
    }

    echo $line . "\n\n";
    echo "Action required: Configure layouts for the " . count($rooms) . " room(s) listed above.\n";
    echo "Use modules/seating/bulk-configure-layouts.php to configure them in bulk.\n\n";
}

// ── HTML output ──────────────────────────────────────────────────────────────
function outputHtml(array $summary, array $legacyRow, array $rooms): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unconfigured Rooms Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; color: #333; }
        h1   { color: #4f46e5; }
        .summary-cards { display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 1rem 1.5rem; min-width: 160px; }
        .card h3 { margin: 0 0 .25rem; font-size: 2rem; color: #4f46e5; }
        .card p  { margin: 0; color: #6b7280; font-size: .875rem; }
        .card.warn h3 { color: #d97706; }
        .card.ok   h3 { color: #059669; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #e5e7eb; padding: .6rem 1rem; text-align: left; }
        th { background: #f3f4f6; }
        tr:hover td { background: #f9fafb; }
        .badge-warn { background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-size: .8rem; }
        .badge-ok   { background: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 4px; font-size: .8rem; }
        .empty { color: #6b7280; font-style: italic; padding: 1rem 0; }
        .action-link { display: inline-block; margin-top: 1.5rem; padding: .6rem 1.2rem;
                       background: #4f46e5; color: #fff; border-radius: 6px; text-decoration: none; }
        .action-link:hover { background: #4338ca; }
    </style>
</head>
<body>
    <h1>Unconfigured Rooms Report</h1>
    <p>Generated: <?php echo htmlspecialchars(date('d-m-Y H:i:s')); ?></p>

    <div class="summary-cards">
        <div class="card">
            <h3><?php echo (int)$summary['total_rooms']; ?></h3>
            <p>Total Rooms</p>
        </div>
        <div class="card ok">
            <h3><?php echo (int)$summary['configured_rooms']; ?></h3>
            <p>Configured</p>
        </div>
        <div class="card warn">
            <h3><?php echo (int)$summary['unconfigured_rooms']; ?></h3>
            <p>Unconfigured</p>
        </div>
        <div class="card warn">
            <h3><?php echo (int)$legacyRow['total_legacy']; ?></h3>
            <p>Legacy Allocations</p>
        </div>
    </div>

    <?php if (empty($rooms)): ?>
        <p class="empty">All rooms have configured layouts. No action required.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Room ID</th>
                    <th>Room No</th>
                    <th>Building</th>
                    <th>Capacity</th>
                    <th>Rows</th>
                    <th>Columns</th>
                    <th>Layout Status</th>
                    <th>Legacy Allocations</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?php echo (int)$room['room_id']; ?></td>
                        <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                        <td><?php echo htmlspecialchars($room['building'] ?? '-'); ?></td>
                        <td><?php echo (int)$room['capacity']; ?></td>
                        <td><?php echo $room['rows'] !== null ? (int)$room['rows'] : '-'; ?></td>
                        <td><?php echo $room['columns'] !== null ? (int)$room['columns'] : '-'; ?></td>
                        <td><span class="badge-warn">Not Configured</span></td>
                        <td>
                            <?php if ((int)$room['legacy_allocation_count'] > 0): ?>
                                <span class="badge-warn"><?php echo (int)$room['legacy_allocation_count']; ?> legacy</span>
                            <?php else: ?>
                                <span class="badge-ok">None</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <a href="../../modules/seating/bulk-configure-layouts.php" class="action-link">
            Configure Layouts in Bulk &rarr;
        </a>
    <?php endif; ?>
</body>
</html>
    <?php
}
