<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

declare(strict_types=1);

/**
 * Verträglichkeit mit MySQL 8 und MariaDB in Standardeinstellung.
 *
 * Bis 1.23.1 lief die lokale Entwicklungsdatenbank ohne STRICT_TRANS_TABLES und
 * in derselben Zeitzone wie PHP. Drei Fehler fielen deshalb erst auf einer
 * MySQL-8.4-Testinstallation auf: false als '' in INT-Spalten (Fehler 1366),
 * NOW() in der Zeitzone des Servers statt der von PHP, und der Alias `groups`,
 * seit MySQL 8.0.2 ein reserviertes Wort. Diese Suite prüft alle drei, auch
 * wenn die lokale Datenbank nachsichtiger eingestellt ist.
 */

require_once __DIR__ . '/../../private/helpers/database.php';
require_once __DIR__ . '/../../private/helpers/config_reader.php';

$repoRoot = dirname(__DIR__, 2);

/**
 * Seit MySQL 8.0 reservierte Wörter, die als Alias naheliegen. MariaDB
 * reserviert sie nicht -- dort fällt ein Verstoß nie auf.
 */
const DB_COMPAT_RESERVED_ALIASES = [
    'groups', 'rank', 'row', 'rows', 'window', 'over', 'lead', 'lag', 'system',
    'cube', 'grouping', 'lateral', 'member', 'array', 'function', 'of', 'recursive',
    'dense_rank', 'row_number', 'percent_rank', 'cume_dist', 'ntile',
    'first_value', 'last_value', 'nth_value', 'empty', 'json_table',
];

test('SQL: kein unmaskierter Alias aus den reservierten Woertern von MySQL 8', function () use ($repoRoot) {
    $words = implode('|', DB_COMPAT_RESERVED_ALIASES);
    $found = [];
    foreach (['private', 'public'] as $dir) {
        foreach (projectFiles($repoRoot . '/' . $dir, 'php') as $file) {
            foreach (sourceLines($file) as $i => $line) {
                // "foreach (... as $x)" ist PHP, kein SQL; der Alias steht ohne $.
                if (preg_match('/\bAS\s+(' . $words . ')\b(?!\s*\()/i', $line, $m)
                    && !preg_match('/\bas\s+\$/i', $line)) {
                    $found[] = substr($file, strlen($repoRoot) + 1) . ':' . ($i + 1) . ' (' . $m[1] . ')';
                }
            }
        }
    }
    assertSame([], $found, 'Alias in Backticks setzen, z. B. AS `groups`');
});

$configPath = $repoRoot . '/private/config/config.php';
if (!is_file($configPath) || !extension_loaded('pdo_mysql')) {
    return;
}

function dbCompatConnection(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'));
        $pdo = (new Database($cfg['db']))->getConnection();
    }

    return $pdo;
}

test('Verbindung: false und true aus execute() landen auch im Strict-Modus als 0 und 1', function () {
    $pdo = dbCompatConnection();
    // Strict ausdrücklich für diese Sitzung, unabhängig von der Serverkonfiguration.
    $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    $pdo->exec('CREATE TEMPORARY TABLE db_compat_flags (flag TINYINT(1) NOT NULL) ENGINE=InnoDB');
    try {
        $stmt = $pdo->prepare('INSERT INTO db_compat_flags (flag) VALUES (?), (?)');
        $stmt->execute([false, true]);
        $werte = $pdo->query('SELECT flag FROM db_compat_flags ORDER BY flag')->fetchAll(PDO::FETCH_COLUMN);
        assertSame(['0', '1'], array_map('strval', $werte));

        // Benannte Platzhalter laufen über denselben Weg.
        $named = $pdo->prepare('SELECT COUNT(*) FROM db_compat_flags WHERE flag = :f');
        $named->execute([':f' => false]);
        assertSame(1, (int) $named->fetchColumn(), 'benannter Platzhalter mit false');
    } finally {
        $pdo->exec('DROP TEMPORARY TABLE IF EXISTS db_compat_flags');
    }
});

test('Verbindung: die Sitzung rechnet in der Zeitzone von PHP', function () {
    $pdo = dbCompatConnection();
    $row = $pdo->query('SELECT @@session.time_zone AS tz, NOW() AS jetzt')->fetch(PDO::FETCH_ASSOC);
    assertSame((new DateTimeImmutable())->format('P'), $row['tz'], 'time_zone der Sitzung');
    $abstand = abs(strtotime((string) $row['jetzt']) - time());
    assertTrue($abstand < 60, "NOW() weicht {$abstand} s von der PHP-Zeit ab");
});
