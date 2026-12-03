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
 * EhrenSache - Migration v1.24.0 → v1.25.0
 *
 * Keine Schemaänderung. 1.25.0 bringt die Terminabstimmung in die Check-in-App
 * (my_polls), die Frist vor dem ersten Vorschlag und die Übersicht der Zusagen
 * (FI-26) — ohne Änderung an Tabellen.
 *
 * Der Schritt existiert trotzdem: Die Kette in manifest.php muss lückenlos bis
 * zur Version aus version.json führen.
 *
 * Der Versionsstempel wird vom Aufrufer gesetzt (public/update/index.php).
 */
declare(strict_types=1);

function migrate_1_24_0(PDO $pdo, string $prefix, string $configPath): array
{
    return [
        'log' => [
            'Keine Datenbankänderung nötig – 1.25.0 kommt ohne Schemaänderung aus',
        ],
        'warnings' => [],
    ];
}
