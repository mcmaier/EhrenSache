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
 * EhrenSache - Migration v1.23.1 → v1.24.0
 *
 * Terminabstimmung ohne Konto (FI-26): Tabellen polls, poll_options,
 * poll_groups, poll_votes, poll_vote_choices und poll_appointments. Die Arbeit
 * macht pollsMigrate() — sie legt fehlende Tabellen an und verändert keine
 * Daten. Die Einstellungszeile polls_enabled braucht es nicht: Ohne Zeile gilt
 * der Default aus FEATURES (aus).
 *
 * Wiederholbar.
 *
 * Der Versionsstempel wird vom Aufrufer gesetzt (public/update/index.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/../helpers/poll_schema.php';

function migrate_1_23_1(PDO $pdo, string $prefix, string $configPath): array
{
    return pollsMigrate($pdo, $prefix);
}
