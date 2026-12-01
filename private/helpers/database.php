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
 * Bis 1.5.1 stand diese Klasse in private/config/config.php -- einer Datei, die
 * nie überschrieben wird. Ihr Code veraltete dadurch bei jedem Release still,
 * und Migrationen mussten ihn per preg_replace nachziehen. Hier liegt er im
 * Paket und wird ganz normal mit ausgetauscht.
 *
 * getConnection() und table() verhalten sich wie zuvor, damit die
 * $database->table(...)-Aufrufe im Bestand unberührt bleiben. Neu ist nur, dass
 * der Konstruktor die Zugangsdaten bekommt: new Database(appConfig()['db']).
 */
declare(strict_types=1);

/**
 * Statement-Klasse aller Verbindungen aus Database::getConnection().
 *
 * PDO bindet die Werte aus execute([...]) als Zeichenketten, aus false wird
 * dabei ''. In eine INT-Spalte lässt sich '' nur ohne STRICT_TRANS_TABLES
 * schreiben -- MySQL 8 und MariaDB haben den Modus standardmäßig an und
 * brechen mit Fehler 1366 ab. JSON-Booleans aus dem Request (is_default,
 * active, ...) landen so an vielen Stellen ungewandelt im execute(); hier
 * werden sie an einer Stelle zu 0/1.
 */
final class EhrenSacheStatement extends PDOStatement
{
    /** PDO verlangt einen nicht öffentlichen Konstruktor. */
    protected function __construct()
    {
    }

    public function execute(?array $params = null): bool
    {
        if ($params !== null) {
            foreach ($params as $key => $value) {
                if (is_bool($value)) {
                    $params[$key] = (int) $value;
                }
            }
        }
        return parent::execute($params);
    }
}

class Database
{
    /** @var array{host:string,name:string,user:string,pass:string,prefix:string} */
    private array $cfg;

    public $conn;

    public function __construct(array $dbConfig)
    {
        $this->cfg = $dbConfig + ['host' => '', 'name' => '', 'user' => '', 'pass' => '', 'prefix' => ''];
    }

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                'mysql:host=' . $this->cfg['host'] . ';dbname=' . $this->cfg['name'],
                $this->cfg['user'],
                $this->cfg['pass']
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_STATEMENT_CLASS, [EhrenSacheStatement::class, []]);
            // Zeitzone der Sitzung = Zeitzone von PHP. Sonst rechnen NOW() und
            // CURDATE() in der Zeitzone des Datenbankservers (bei Hostern oft
            // UTC), PHP aber in date.timezone -- Terminbeginn, Fristen und
            // Sperren laufen dann um Stunden auseinander. Ein Offset statt
            // eines Zonennamens, weil die Zeitzonentabellen auf vielen Servern
            // fehlen; er gilt für die Dauer der Anfrage.
            $offset = (new DateTimeImmutable())->format('P');
            $this->conn->exec("SET NAMES utf8mb4, time_zone = '{$offset}'");
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Database connection error']);
            exit();
        }
        return $this->conn;
    }

    /** Vollständiger Tabellenname inklusive Präfix. */
    public function table($tableName)
    {
        return $this->cfg['prefix'] . $tableName;
    }
}
