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
 * Legt die Tabellen der Terminabstimmung (FI-26) in der Datenbank aus
 * private/config/config.php an. Fuer Testdatenbanken, solange der
 * Migrationsschritt fehlt (Release-Sitzung).
 *
 *   php tests/db/create_poll_tables.php
 */
require_once __DIR__ . '/../../private/helpers/config_reader.php';
require_once __DIR__ . '/../../private/helpers/poll_schema.php';

$cfg = configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'));
$db  = $cfg['db'];
$pdo = new PDO(
    'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$result = pollsMigrate($pdo, $db['prefix']);
echo "Datenbank {$db['name']}:\n";
foreach ($result['log'] as $zeile) {
    echo "  {$zeile}\n";
}
foreach ($result['warnings'] as $zeile) {
    echo "  WARNUNG: {$zeile}\n";
}
