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
 * EhrenSache - Minimaler Testharness
 *
 * Bewusst ohne Abhängigkeiten: kein composer, kein vendor/, kein Build-Step.
 * Eine Suite ist eine PHP-Datei, die test(...) aufruft.
 */
declare(strict_types=1);

final class TestHarness
{
    /** @var array<int, array{name: string, ok: bool, message: string}> */
    public static array $results = [];
}

function test(string $name, callable $fn): void
{
    try {
        $fn();
        TestHarness::$results[] = ['name' => $name, 'ok' => true, 'message' => ''];
    } catch (Throwable $e) {
        // Scheitert das Aufraeumen im finally eines gescheiterten Tests, haengt
        // PHP den eigentlichen Fehler als previous an -- er darf nicht verschwinden.
        $message = $e->getMessage();
        for ($prev = $e->getPrevious(); $prev !== null; $prev = $prev->getPrevious()) {
            $message .= ' — vorher: ' . $prev->getMessage();
        }
        TestHarness::$results[] = ['name' => $name, 'ok' => false, 'message' => $message];
    }
}

function assertSame($expected, $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            ($msg !== '' ? $msg . ' — ' : '')
            . 'erwartet ' . var_export($expected, true)
            . ', erhalten ' . var_export($actual, true)
        );
    }
}

function assertTrue($cond, string $msg = ''): void
{
    if ($cond !== true) {
        throw new RuntimeException($msg !== '' ? $msg : 'Bedingung war nicht true');
    }
}

/**
 * Erwartet eine Exception.
 *
 * Fängt bewusst nur Exception, nicht Throwable: Ein PHP-Error wie
 * "Call to undefined function" ist ein Programmierfehler und muss den Test
 * scheitern lassen, nicht bestehen. Sonst meldet die Suite bei einem
 * Tippfehler im Funktionsnamen grün.
 */
function assertThrows(callable $fn, string $msg = ''): void
{
    try {
        $fn();
    } catch (Exception $e) {
        return;
    }
    throw new RuntimeException($msg !== '' ? $msg : 'Es wurde keine Exception geworfen');
}

function harnessSummary(): int
{
    $failed = 0;
    foreach (TestHarness::$results as $r) {
        if ($r['ok']) {
            echo "  PASS  {$r['name']}\n";
        } else {
            $failed++;
            echo "  FAIL  {$r['name']}\n";
            echo "        {$r['message']}\n";
        }
    }
    $total = count(TestHarness::$results);
    echo "\n{$total} Test(s), " . ($total - $failed) . " bestanden, {$failed} fehlgeschlagen\n";

    return $failed === 0 ? 0 : 1;
}
