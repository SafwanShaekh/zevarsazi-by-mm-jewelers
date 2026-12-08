<?php
/**
 * ============================================================
 *  ZevarSazi - Admin Seeder
 * ------------------------------------------------------------
 *  Run ONCE from the command line after importing schema.sql:
 *
 *      php database/seed.php
 *
 *  SECURITY NOTES:
 *   - This script ONLY runs from the CLI (not via a browser).
 *   - It prompts you to choose your own username and password
 *     interactively, so no default credentials are ever stored.
 *   - After it successfully creates the admin account it renames
 *     itself to seed.php.ran so it cannot be re-executed.
 * ============================================================
 */

// ---- Guard 1: CLI-only. Abort immediately if reached via a web request. ----
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('This script may only be run from the command line.');
}

define('ZEVARSAZI_APP', true);
require_once __DIR__ . '/../includes/db.credentials.php';

// ---- Guard 2: self-disable check. ----
// If the script was already run, a sentinel file exists next to it.
$sentinelFile = __DIR__ . '/seed.php.ran';
if (file_exists($sentinelFile)) {
    echo "[ABORTED] seed.php has already been run (seed.php.ran exists).\n";
    echo "If you need to reset, delete the sentinel file manually and re-import schema.sql first.\n";
    exit(1);
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    echo "[ERROR] DB connection failed: " . $e->getMessage() . "\n";
    echo "Check DB_HOST / DB_NAME / DB_USER / DB_PASS in includes/db.credentials.php\n";
    exit(1);
}

// ---- Interactive credential prompt (no hardcoded defaults) ----
echo "=== ZevarSazi Admin Account Setup ===\n";
echo "Enter the admin username: ";
$username = trim(fgets(STDIN));
if ($username === '') {
    echo "[ERROR] Username cannot be empty.\n";
    exit(1);
}

// Read password without echoing it back (Linux/Mac: stty; Windows: fallback)
if (DIRECTORY_SEPARATOR === '/') {
    echo "Enter admin password (input hidden): ";
    system('stty -echo');
    $password = trim(fgets(STDIN));
    system('stty echo');
    echo "\n";
} else {
    // Windows fallback
    echo "Enter admin password: ";
    $password = trim(fgets(STDIN));
}

if (strlen($password) < 10) {
    echo "[ERROR] Password must be at least 10 characters.\n";
    exit(1);
}

echo "Enter full name (e.g. Store Admin): ";
$fullName = trim(fgets(STDIN));
if ($fullName === '') $fullName = 'Store Admin';

// ---- Check for existing admin ----
$stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
$stmt->execute([$username]);
if ($stmt->fetch()) {
    echo "[INFO] An admin with username \"$username\" already exists. Nothing inserted.\n";
    exit(0);
}

// ---- Insert admin with hashed password ----
$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO admins (username, password, full_name) VALUES (?, ?, ?)')
    ->execute([$username, $hash, $fullName]);

echo "\n[OK] Admin account created.\n";
echo "Username : $username\n";
echo "Password : (the one you just typed)\n";
echo "Log in at: /admin/login.php and keep your password somewhere safe.\n\n";

// ---- Seed sample categories & types ----
require_once __DIR__ . '/../includes/functions.php';
$sampleCategories = ['Bridal Sets', 'Necklace Sets', 'Locket Sets', 'Lockets & Pendants', 'Earrings', 'Rings', 'Bangles & Kangan', 'Bracelets', 'Chains', 'Nose Pins', 'Tikka & Jhoomar'];
$sampleTypes      = ['Gold', 'Diamond', 'Silver'];

function seed_taxonomy($pdo, $table, $names) {
    $check  = $pdo->prepare("SELECT id FROM $table WHERE slug = ?");
    $insert = $pdo->prepare("INSERT INTO $table (name, slug) VALUES (?, ?)");
    foreach ($names as $name) {
        $slug = slugify($name);
        $check->execute([$slug]);
        if (!$check->fetch()) {
            $insert->execute([$name, $slug]);
        }
    }
}

seed_taxonomy($pdo, 'categories', $sampleCategories);
seed_taxonomy($pdo, 'types', $sampleTypes);
echo "[OK] Sample categories and types seeded.\n";

// ---- Self-disable: create sentinel file so this cannot be re-run ----
file_put_contents($sentinelFile, date('Y-m-d H:i:s') . " - seed completed\n");
echo "[OK] Sentinel file created (database/seed.php.ran). Script will not run again.\n";
