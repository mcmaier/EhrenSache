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
 * EhrenSache - Migration v1.16.0 → v1.17.0
 *
 * Keine Schemaänderung. 1.17.0 schließt Maskierungslücken, bringt die CSP für Anmeldung,
 * Check-in-App und Station, das Hardware-Terminal und OI-109 — alles ohne neue Spalten.
 *
 * Der Schritt existiert trotzdem: Die Kette in manifest.php muss lückenlos bis
 * zur Version aus version.json führen.
 *
 * Der Versionsstempel wird vom Aufrufer gesetzt (public/update/index.php).
 */
declare(strict_types=1);

function migrate_1_16_0(PDO $pdo, string $prefix, string $configPath): array
{
    return [
        'log' => [
            'Keine Datenbankänderung nötig – 1.17.0 kommt ohne Schemaänderung aus',
        ],
        'warnings' => [],
    ];
}
