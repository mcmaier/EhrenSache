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
 * EhrenSache - Migration v1.13.0 → v1.14.0
 *
 * Keine Schemaänderung. 1.14.0 zeigt die Anwesenheit im Kalender und rechnet
 * dafür aus vorhandenen Tabellen; dazu kommen Korrekturen an Token-Sitzung,
 * Kiosk-Aktivzeitraum und zwei Gruppengrenzen.
 *
 * Der Schritt existiert trotzdem: Die Kette in manifest.php muss lückenlos bis
 * zur Version aus version.json führen.
 *
 * Der Versionsstempel wird vom Aufrufer gesetzt (public/update/index.php).
 */
declare(strict_types=1);

function migrate_1_13_0(PDO $pdo, string $prefix, string $configPath): array
{
    return [
        'log' => [
            'Keine Datenbankänderung nötig – 1.14.0 rechnet aus vorhandenen Tabellen',
        ],
        'warnings' => [],
    ];
}
