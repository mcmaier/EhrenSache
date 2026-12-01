<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

/**
 * EhrenSache - Migration v1.17.0 → v1.17.1
 *
 * Keine Schemaänderung. 1.17.1 ist ein Korrekturrelease (Sortierung, PUT users,
 * Tastaturbedienung im Kalender) — alles ohne Änderung an Tabellen.
 *
 * Der Schritt existiert trotzdem: Die Kette in manifest.php muss lückenlos bis
 * zur Version aus version.json führen.
 *
 * Der Versionsstempel wird vom Aufrufer gesetzt (public/update/index.php).
 */
declare(strict_types=1);

function migrate_1_17_0(PDO $pdo, string $prefix, string $configPath): array
{
    return [
        'log' => [
            'Keine Datenbankänderung nötig – 1.17.1 kommt ohne Schemaänderung aus',
        ],
        'warnings' => [],
    ];
}
