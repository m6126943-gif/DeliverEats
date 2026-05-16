<?php
/**
 * Simple SQLite Database Viewer
 * شبه phpMyAdmin بس للـ SQLite
 */

$dbPath = __DIR__ . '/../database/database.sqlite';

if (!file_exists($dbPath)) {
    die("Error: Database file not found at $dbPath");
}

try {
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}

$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);

$currentTable = $_GET['table'] ?? ($tables[0] ?? null);
$data = [];
$columns = [];

if ($currentTable) {
    $data = $db->query("SELECT * FROM \"$currentTable\" LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($data)) {
        $columns = array_keys($data[0]);
    } else {
        // Get columns if table is empty
        $cols = $db->query("PRAGMA table_info(\"$currentTable\")")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) $columns[] = $c['name'];
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مدير قاعدة البيانات - DeliverEats</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; margin: 0; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: #2c3e50; color: white; padding: 20px; overflow-y: auto; }
        .sidebar h2 { font-size: 18px; border-bottom: 1px solid #34495e; padding-bottom: 10px; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar li { margin-bottom: 10px; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 8px; border-radius: 4px; }
        .sidebar a:hover, .sidebar a.active { background: #3498db; color: white; }
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        h1 { color: #2c3e50; margin: 0; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 12px; text-align: right; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #333; font-weight: 600; }
        tr:hover { background: #f1f1f1; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 11px; background: #e9ecef; color: #495057; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>الجداول (Tables)</h2>
        <ul>
            <?php foreach ($tables as $table): ?>
                <li>
                    <a href="?table=<?= $table ?>" class="<?= $currentTable === $table ? 'active' : '' ?>">
                        <?= $table ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="main">
        <div class="header">
            <h1>بيانات الجدول: <?= htmlspecialchars($currentTable) ?></h1>
            <div class="badge"><?= count($data) ?> سجل معروض</div>
        </div>

        <?php if ($currentTable): ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <th><?= htmlspecialchars($col) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="<?= count($columns) ?>" style="text-align:center;">لا توجد بيانات في هذا الجدول.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <?php foreach ($row as $val): ?>
                                    <td><?= htmlspecialchars($val ?? 'NULL') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>برجاء اختيار جدول من القائمة الجانبية.</p>
        <?php endif; ?>
    </div>
</body>
</html>