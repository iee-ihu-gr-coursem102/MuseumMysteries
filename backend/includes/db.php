<?php
/**
 * Σύνδεση με τη MySQL μέσω PDO.
 *
 * Χρήση:
 *   $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
 *   $stmt->execute([$email]);
 *   $user = $stmt->fetch();
 *
 * Πάντα prepared statements, ποτέ τιμές μέσα στο SQL string.
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = config('db');
        // users.iee.ihu.gr: σύνδεση μόνο μέσω unix socket (το βρίσκεις στο ~/.my.cnf)
        if (!empty($c['socket'])) {
            $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s',
                $c['socket'], $c['name'], $c['charset'] ?? 'utf8mb4');
        } else {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['host'], $c['port'] ?? 3306, $c['name'], $c['charset'] ?? 'utf8mb4');
        }

        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}

/** true αν η σύνδεση πετυχαίνει, αλλιώς το μήνυμα σφάλματος */
function db_check()
{
    try {
        db()->query('SELECT 1');
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}
