<?php
// apply_patch_safe.php
// Usage: php scripts\apply_patch_safe.php --host=127.0.0.1 --port=3306 --user=root --pass=yourpass --db=cwmsdb
// Prompts for password if --pass is omitted.

$options = getopt('', ['host::', 'port::', 'user::', 'pass::', 'db::', 'file::']);
$host = $options['host'] ?? '127.0.0.1';
$port = $options['port'] ?? '3306';
$user = $options['user'] ?? 'root';
$pass = $options['pass'] ?? null;
$db = $options['db'] ?? 'cwmsdb';
$file = $options['file'] ?? __DIR__ . '/../SQL File/patch_schema.sql';

if (!file_exists($file)) {
    fwrite(STDERR, "Patch file not found: $file\n");
    exit(2);
}

if ($pass === null) {
    fwrite(STDOUT, "Enter MySQL password for user $user: ");
    $pass = trim(fgets(STDIN));
}

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    fwrite(STDERR, "Connection failed: " . $e->getMessage() . "\n");
    exit(3);
}

$sql = file_get_contents($file);
// Split into statements by semicolon; preserve semicolons inside parentheses by a simple state machine
$stmts = [];
$len = strlen($sql);
$buf = '';
$paren = 0;
$inString = false;
$quoteChar = '';
for ($i = 0; $i < $len; $i++) {
    $ch = $sql[$i];
    $buf .= $ch;
    if ($inString) {
        if ($ch === $quoteChar) {
            $inString = false;
            $quoteChar = '';
        } elseif ($ch === "\\") {
            // skip escaped
            $i++;
            if ($i < $len) $buf .= $sql[$i];
        }
        continue;
    } else {
        if ($ch === '"' || $ch === "'") {
            $inString = true;
            $quoteChar = $ch;
            continue;
        }
        if ($ch === '(') $paren++;
        if ($ch === ')') $paren = max(0, $paren - 1);
        if ($ch === ';' && $paren === 0) {
            $stmts[] = trim($buf);
            $buf = '';
        }
    }
}
if (trim($buf) !== '') $stmts[] = trim($buf);

function columnExists(PDO $pdo, $db, $table, $column) {
    $sql = 'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$db, $table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function indexExists(PDO $pdo, $db, $table, $index) {
    $sql = 'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$db, $table, $index]);
    return (int)$stmt->fetchColumn() > 0;
}

foreach ($stmts as $stmt) {
    $s = trim($stmt);
    if ($s === '') continue;
    $lower = strtolower($s);
    try {
        if (strpos($lower, 'create table') === 0) {
            // Safe to run CREATE TABLE IF NOT EXISTS as-is
            echo "Executing: CREATE TABLE block...\n";
            $pdo->exec($s . ';');
            echo "OK\n";
            continue;
        }
        if (preg_match('/^create index/i', $s)) {
            // CREATE INDEX IF NOT EXISTS ... -> extract index/table/cols
            if (preg_match('/CREATE\s+INDEX(\s+IF\s+NOT\s+EXISTS)?\s+`?(\w+)`?\s+ON\s+`?(\w+)`?\s*\((.+)\)/is', $s, $m)) {
                $idx = $m[2]; $tbl = $m[3]; $cols = $m[4];
                if (indexExists($pdo, $db, $tbl, $idx)) {
                    echo "Index $idx on $tbl already exists. Skipping.\n";
                } else {
                    $create = "CREATE INDEX `$idx` ON `$tbl` ($cols)";
                    echo "Creating index $idx on $tbl...\n";
                    $pdo->exec($create);
                    echo "OK\n";
                }
            } else {
                echo "Unrecognized CREATE INDEX statement, running raw: $s\n";
                $pdo->exec($s . ';');
            }
            continue;
        }
        if (strpos($lower, 'alter table') === 0) {
            // Handle ALTER TABLE ... ADD COLUMN IF NOT EXISTS ... (possibly multiple ADDs)
            if (preg_match('/^ALTER\s+TABLE\s+`?(\w+)`?\s+(.*)$/is', $s, $m)) {
                $table = $m[1];
                $rest = trim($m[2]);
                // Find ADD COLUMN IF NOT EXISTS occurrences
                if (preg_match_all('/ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS\s+`?(\w+)`?\s+([^,]+)(?:,|$)/i', $rest, $cols, PREG_SET_ORDER)) {
                    foreach ($cols as $c) {
                        $colName = $c[1];
                        $colDef = trim($c[2]);
                        if (columnExists($pdo, $db, $table, $colName)) {
                            echo "Column $colName already exists on $table. Skipping.\n";
                        } else {
                            $alter = "ALTER TABLE `$table` ADD COLUMN `$colName` $colDef";
                            echo "Adding column $colName to $table...\n";
                            $pdo->exec($alter);
                            echo "OK\n";
                        }
                    }
                    continue;
                }
                // Handle ADD INDEX IF NOT EXISTS ...
                if (preg_match_all('/ADD\s+(?:INDEX|KEY)\s+IF\s+NOT\s+EXISTS\s+`?(\w+)`?\s*\(([^)]+)\)/i', $rest, $idxs, PREG_SET_ORDER)) {
                    foreach ($idxs as $ix) {
                        $idxName = $ix[1];
                        $idxCols = $ix[2];
                        if (indexExists($pdo, $db, $table, $idxName)) {
                            echo "Index $idxName on $table already exists. Skipping.\n";
                        } else {
                            $create = "ALTER TABLE `$table` ADD INDEX `$idxName` ($idxCols)";
                            echo "Adding index $idxName to $table...\n";
                            $pdo->exec($create);
                            echo "OK\n";
                        }
                    }
                    continue;
                }
                // Fallback: run raw ALTER
                echo "Running raw ALTER: $s\n";
                $pdo->exec($s . ';');
                echo "OK\n";
                continue;
            }
        }
        // For other statements, try to run them but ignore IF NOT EXISTS syntax that may be unsupported
        // Replace "IF NOT EXISTS" in CREATE INDEX or ADD INDEX contexts and attempt execution wrapped in try/catch
        $clean = preg_replace('/\sIF\s+NOT\s+EXISTS\s+/i', ' ', $s);
        echo "Executing statement...\n";
        $pdo->exec($clean . ';');
        echo "OK\n";
    } catch (PDOException $e) {
        fwrite(STDERR, "Statement failed: " . $e->getMessage() . "\nSQL: $s\n");
        // continue to next statement
    }
}

echo "Patch application finished. Please reload the app and check logs/error.log for issues.\n";
