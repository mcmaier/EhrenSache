<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 * 
 * Copyright (c) 2026 Martin Maier
 * 
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// ============================================
// Gruppen-IDs einer Terminart prüfen
// ============================================
/**
 * Liefert die bereinigte Liste der Gruppen-IDs (ganzzahlig, ohne Dubletten)
 * oder null, wenn group_ids nicht mitgeschickt wurde bzw. kein Array ist.
 * Wirft InvalidArgumentException bei einem Wert, der keine positive Ganzzahl
 * ist, oder einer Gruppe, die es nicht gibt. Ohne diese Vorabprüfung scheiterte
 * der Insert in appointment_type_groups am Fremdschlüssel (1452) als ungefangene
 * Exception: HTTP 200 mit PHP-Fehlertext, die Terminart blieb halb angelegt.
 */
function validatedTypeGroupIds($db, string $prefix, $data): ?array {
    if (!isset($data->group_ids) || !is_array($data->group_ids)) {
        return null;
    }
    $ids = [];
    foreach ($data->group_ids as $raw) {
        $valid = is_int($raw) || (is_string($raw) && ctype_digit($raw));
        if (!$valid || (int) $raw < 1) {
            throw new InvalidArgumentException("group_ids darf nur gültige Gruppen-IDs enthalten");
        }
        $ids[(int) $raw] = (int) $raw;
    }
    $ids = array_values($ids);
    if ($ids === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT group_id FROM {$prefix}member_groups WHERE group_id IN ({$placeholders})");
    $stmt->execute($ids);
    $found = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $missing = array_values(array_diff($ids, $found));
    if ($missing !== []) {
        throw new InvalidArgumentException("Unbekannte Gruppe: " . implode(', ', $missing));
    }
    return $ids;
}

// ============================================
// APPOINTMENT_TYPES Controller
// ============================================
function handleAppointmentTypes($db, $database, $method, $id) {
    
    $prefix = $database->table('');

    switch($method) {
        case 'GET':
            if($id) {
                // Einzelne Terminart mit Gruppen
                $stmt = $db->prepare("SELECT * FROM {$prefix}appointment_types WHERE type_id = ?");
                $stmt->execute([$id]);
                $type = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if($type) {
                    // Lade zugehörige Gruppen
                    $groupStmt = $db->prepare("SELECT g.* FROM {$prefix}member_groups g
                                               INNER JOIN {$prefix}appointment_type_groups atg ON g.group_id = atg.group_id
                                               WHERE atg.type_id = ?");
                    $groupStmt->execute([$id]);
                    $type['groups'] = $groupStmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo json_encode($type);
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "Type not found"]);
                }
            } else {
                // ALLE Types MIT Gruppen
                $stmt = $db->query("SELECT * FROM {$prefix}appointment_types ORDER BY type_name");
                $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Für jeden Type die Gruppen laden
                foreach ($types as &$type) {
                    $stmt = $db->prepare("
                        SELECT g.* 
                        FROM {$prefix}member_groups g
                        INNER JOIN {$prefix}appointment_type_groups atg ON g.group_id = atg.group_id
                        WHERE atg.type_id = ?
                    ");
                    $stmt->execute([$type['type_id']]);
                    $type['groups'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode($types);
                return;

            }
            break;
            
        case 'POST':
            requireAdmin();

            $data = json_decode(file_get_contents("php://input"));
            $data = (object) ($data ?? []);

            try {
                $responseSettings = responseTypeSettings($data, RESPONSE_TYPE_DEFAULTS);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(["message" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }

            try {
                $groupIds = validatedTypeGroupIds($db, $prefix, $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(["message" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Terminart und Gruppenzuordnung gehören zusammen: scheitert eines,
            // bleibt nichts zurück (auch is_default bleibt dann unverändert).
            $db->beginTransaction();
            try {
                // Wenn is_default=true, setze alle anderen auf false
                if(isset($data->is_default) && $data->is_default) {
                    $db->exec("UPDATE {$prefix}appointment_types SET is_default = 0");
                }

                $stmt = $db->prepare("INSERT INTO {$prefix}appointment_types
                                      (type_name, description, is_default, color,
                                       responses_enabled, responses_names_visible,
                                       responses_require_excuse, response_deadline_hours)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $data->type_name,
                    $data->description ?? null,
                    $data->is_default ?? false,
                    $data->color ?? '#667eea',
                    $responseSettings['responses_enabled'],
                    $responseSettings['responses_names_visible'],
                    $responseSettings['responses_require_excuse'],
                    $responseSettings['response_deadline_hours'],
                ]);
                $typeId = $db->lastInsertId();

                // Verknüpfe mit Gruppen
                if($groupIds) {
                    $linkStmt = $db->prepare("INSERT INTO {$prefix}appointment_type_groups (type_id, group_id) VALUES (?, ?)");
                    foreach($groupIds as $groupId) {
                        $linkStmt->execute([$typeId, $groupId]);
                    }
                }
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('appointment_types POST: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(["message" => "Failed to create type"]);
                return;
            }

            http_response_code(201);
            echo json_encode(["message" => "Type created", "id" => $typeId]);
            break;
            
        case 'PUT':
            requireAdmin();

            $data = json_decode(file_get_contents("php://input"));
            $data = (object) ($data ?? []);

            $currentStmt = $db->prepare("SELECT responses_enabled, responses_names_visible,
                                                responses_require_excuse, response_deadline_hours
                                         FROM {$prefix}appointment_types WHERE type_id = ?");
            $currentStmt->execute([$id]);
            $currentRow = $currentStmt->fetch(PDO::FETCH_ASSOC);
            if (!$currentRow) {
                http_response_code(404);
                echo json_encode(["message" => "Type not found"]);
                return;
            }
            $current = [
                'responses_enabled'        => (int) $currentRow['responses_enabled'],
                'responses_names_visible'  => (int) $currentRow['responses_names_visible'],
                'responses_require_excuse' => (int) $currentRow['responses_require_excuse'],
                'response_deadline_hours'  => $currentRow['response_deadline_hours'] === null
                    ? null : (int) $currentRow['response_deadline_hours'],
            ];

            try {
                $responseSettings = responseTypeSettings($data, $current);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(["message" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }

            try {
                $groupIds = validatedTypeGroupIds($db, $prefix, $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(["message" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Nur schreiben, was mitgeschickt wurde (OI-54). Vorher schrieb das
            // UPDATE alle Grundfelder bedingungslos: Ein PUT mit nur der Farbe
            // loeschte die Beschreibung, setzte is_default zurueck und liess
            // type_name leer zuruecke -- MySQL ohne STRICT_TRANS_TABLES nimmt
            // NULL fuer eine NOT NULL-Spalte als leeren String an, der Verlust
            // blieb also unbemerkt. Die Rueckmeldefelder machen es ueber
            // responseTypeSettings() seit 1.7.0 bereits richtig.
            $updateFields = [];
            $updateParams = [];

            foreach (['type_name', 'description', 'color'] as $feld) {
                if (isset($data->$feld)) {
                    $updateFields[] = "{$feld} = ?";
                    $updateParams[] = $data->$feld;
                }
            }

            if (isset($data->is_default)) {
                $updateFields[] = "is_default = ?";
                $updateParams[] = $data->is_default ? 1 : 0;
            }

            $updateFields[] = "responses_enabled = ?";
            $updateParams[] = $responseSettings['responses_enabled'];
            $updateFields[] = "responses_names_visible = ?";
            $updateParams[] = $responseSettings['responses_names_visible'];
            $updateFields[] = "responses_require_excuse = ?";
            $updateParams[] = $responseSettings['responses_require_excuse'];
            $updateFields[] = "response_deadline_hours = ?";
            $updateParams[] = $responseSettings['response_deadline_hours'];

            $updateParams[] = $id;

            $db->beginTransaction();
            try {
                // Wenn is_default=true, setze alle anderen auf false (außer dieser)
                if(isset($data->is_default) && $data->is_default) {
                    $db->prepare("UPDATE {$prefix}appointment_types SET is_default = 0 WHERE type_id != ?")->execute([$id]);
                }

                $stmt = $db->prepare("UPDATE {$prefix}appointment_types
                                      SET " . implode(', ', $updateFields) . "
                                      WHERE type_id = ?");
                $stmt->execute($updateParams);

                // Gruppen-Verknuepfungen: fehlendes Feld laesst sie unangetastet.
                // Das DELETE lief frueher bedingungslos -- ein PUT ohne
                // group_ids loeste damit still alle Gruppen.
                if($groupIds !== null) {
                    $db->prepare("DELETE FROM {$prefix}appointment_type_groups WHERE type_id = ?")->execute([$id]);

                    $linkStmt = $db->prepare("INSERT INTO {$prefix}appointment_type_groups (type_id, group_id) VALUES (?, ?)");
                    foreach($groupIds as $groupId) {
                        $linkStmt->execute([$id, $groupId]);
                    }
                }
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('appointment_types PUT: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(["message" => "Failed to update type"]);
                return;
            }

            echo json_encode(["message" => "Type updated"]);
            break;
            
        case 'DELETE':
            requireAdmin();

            if (!$id) {
                http_response_code(400);
                echo json_encode(["message" => "id ist erforderlich"]);
                break;
            }
            
            $stmt = $db->prepare("DELETE FROM {$prefix}appointment_types WHERE type_id = ?");
            if($stmt->execute([$id])) {
                if($stmt->rowCount() === 0) {
                    http_response_code(404);
                    echo json_encode(["message" => "Type not found"]);
                    break;
                }
                echo json_encode(["message" => "Type deleted"]);
            } else {
                http_response_code(500);
                echo json_encode(["message" => "Failed to delete type"]);
            }
            break;
    }
}

?>