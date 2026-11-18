<?php

namespace App\Services;

use PDO;

class InventoryRepository
{
    /**
     * Normaliza campos de entrada de una sustancia (creación o edición).
     */
    private static function extractPresentationImages(mixed $rawPresImgs, string $default = '[]'): string
    {
        if (is_array($rawPresImgs)) {
            return json_encode($rawPresImgs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }
        if (is_string($rawPresImgs) && trim($rawPresImgs) !== '') {
            return trim($rawPresImgs);
        }
        return $default;
    }

    /**
     * Ejecuta un bloque dentro de una transacción si aún no existe una activa.
     */
    private static function transactional(PDO $pdo, callable $fn): mixed
    {
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) {
            $pdo->beginTransaction();
        }
        try {
            $res = $fn($pdo);
            if ($ownTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $res;
        } catch (\Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // SUSTANCIAS
    // ------------------------------------------------------------------

    public static function createSubstance(PDO $pdo, array $data, string $actor): array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($data, $actor): array {
            $name = trim((string) ($data['name'] ?? ''));
            $quantity = (float) ($data['quantity'] ?? ($data['amount'] ?? 0));
            $containerContent = trim((string) ($data['container_content'] ?? ($data['container'] ?? '')));

            $unit = trim((string) ($data['unit'] ?? ''));
            if ($unit === '') {
                if ($containerContent !== '' && preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ°%]+$/u', $containerContent, $m)) {
                    $unit = $m[0];
                } else {
                    $unit = 'g';
                }
            }

            $stockUnits = is_numeric($data['stock_units'] ?? null) ? (int) $data['stock_units'] : 1;
            $chemicalFormula = trim((string) ($data['chemical_formula'] ?? ($data['formula'] ?? '')));
            $casNumber = trim((string) ($data['cas_number'] ?? ($data['cas'] ?? '')));
            $composition = trim((string) ($data['composition'] ?? ''));
            $concentration = trim((string) ($data['concentration'] ?? ($data['purity'] ?? '')));
            $observations = trim((string) ($data['observations'] ?? ($data['notes'] ?? '')));

            $risks = trim((string) ($data['risks_warnings'] ?? ''));
            if ($risks === '' && array_key_exists('health_risk', $data)) {
                $risks = sprintf(
                    'Salud: %s, Inflamabilidad: %s, Reactividad: %s',
                    $data['health_risk'] ?? 0,
                    $data['flammability_risk'] ?? 0,
                    $data['reactivity_risk'] ?? 0
                );
            }

            $fields = [
                'physical_state', 'color', 'odor', 'location',
                'entry_date', 'expiration_date', 'responsible', 'image_path',
                'external_links', 'pdf_path', 'substance_group',
            ];
            $opt = [];
            foreach ($fields as $f) {
                $opt[$f] = array_key_exists($f, $data) && $data[$f] !== null ? trim((string) $data[$f]) : null;
            }
            if (($opt['responsible'] === null || $opt['responsible'] === '') && $actor !== '') {
                $opt['responsible'] = $actor;
            }

            $presImgsStr = self::extractPresentationImages($data['presentation_images'] ?? null, '[]');

            $stmt = $pdo->prepare('INSERT INTO substances (
                name, chemical_formula, cas_number, composition, concentration,
                physical_state, color, odor, risks_warnings, quantity, unit,
                location, entry_date, expiration_date, responsible, observations, image_path,
                external_links, pdf_path, substance_group, stock_units, container_content, presentation_images
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $name, $chemicalFormula, $casNumber, $composition, $concentration,
                $opt['physical_state'], $opt['color'], $opt['odor'], $risks,
                $quantity, $unit, $opt['location'], $opt['entry_date'], $opt['expiration_date'],
                $opt['responsible'], $observations, $opt['image_path'],
                $opt['external_links'], $opt['pdf_path'], $opt['substance_group'],
                $stockUnits, $containerContent, $presImgsStr,
            ]);

            $recordId = (int) $pdo->lastInsertId();
            $customQr = trim((string) ($data['qr_content'] ?? '')) ?: "LAB-SUB-{$recordId}";
            [$qrPath, $qrContent] = QrService::generateQr('substances', $recordId, $customQr);
            $pdo->prepare('UPDATE substances SET qr_path = ?, qr_content = ? WHERE id = ?')->execute([$qrPath, $qrContent, $recordId]);

            HistoryLogger::logCreation($pdo, $actor, 'substances', $recordId);

            $rowStmt = $pdo->prepare('SELECT * FROM substances WHERE id = ?');
            $rowStmt->execute([$recordId]);
            return $rowStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $recordId];
        });
    }

    public static function updateSubstance(PDO $pdo, int $id, array $data, string $actor): ?array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $data, $actor): ?array {
            $oldStmt = $pdo->prepare('SELECT * FROM substances WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$oldRow) {
                return null;
            }

            $name = (isset($data['name']) && trim((string) $data['name']) !== '') ? trim((string) $data['name']) : (string) $oldRow['name'];
            $quantity = (isset($data['quantity']) && trim((string) $data['quantity']) !== '' && is_numeric($data['quantity']))
                ? (float) $data['quantity']
                : (float) ($oldRow['quantity'] ?? 0);
            $unit = (isset($data['unit']) && trim((string) $data['unit']) !== '') ? trim((string) $data['unit']) : ($oldRow['unit'] ?: 'g');
            $stockUnits = (isset($data['stock_units']) && is_numeric($data['stock_units']))
                ? (int) $data['stock_units']
                : (int) ($oldRow['stock_units'] ?? 1);

            $fields = [
                'chemical_formula', 'cas_number', 'composition', 'concentration',
                'physical_state', 'color', 'odor', 'risks_warnings', 'location',
                'entry_date', 'expiration_date', 'responsible', 'observations', 'image_path',
                'external_links', 'pdf_path', 'substance_group', 'container_content',
            ];
            $opt = [];
            foreach ($fields as $f) {
                if (array_key_exists($f, $data) && $data[$f] !== null) {
                    $opt[$f] = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
                } else {
                    $opt[$f] = $oldRow[$f] ?? null;
                }
            }

            if (!empty($data['formula'])) {
                $opt['chemical_formula'] = trim((string) $data['formula']);
            }
            if (!empty($data['cas'])) {
                $opt['cas_number'] = trim((string) $data['cas']);
            }
            if (!empty($data['notes'])) {
                $opt['observations'] = trim((string) $data['notes']);
            }
            if (!empty($data['container'])) {
                $opt['container_content'] = trim((string) $data['container']);
            }
            if (!empty($data['purity'])) {
                $opt['concentration'] = trim((string) $data['purity']);
            }
            $opt['presentation_images'] = self::extractPresentationImages(
                $data['presentation_images'] ?? null,
                (string) ($oldRow['presentation_images'] ?: '[]')
            );

            $newData = array_merge([
                'name' => $name,
                'quantity' => $quantity,
                'unit' => $unit,
                'stock_units' => $stockUnits,
            ], $opt);

            $qrPath = $oldRow['qr_path'] ?: "/static/uploads/qrs/qr_substances_{$id}.png";
            $qrContent = $oldRow['qr_content'] ?: "LAB-SUB-{$id}";
            if (!empty($data['qr_content']) && trim((string) $data['qr_content']) !== $oldRow['qr_content']) {
                [$qrPath, $qrContent] = QrService::generateQr('substances', $id, trim((string) $data['qr_content']));
                $newData['qr_content'] = $qrContent;
            }

            HistoryLogger::logUpdates($pdo, $actor, 'substances', $id, $oldRow, $newData);

            $pdo->prepare('UPDATE substances SET
                name = ?, chemical_formula = ?, cas_number = ?, composition = ?, concentration = ?,
                physical_state = ?, color = ?, odor = ?, risks_warnings = ?, quantity = ?, unit = ?,
                location = ?, entry_date = ?, expiration_date = ?, responsible = ?, observations = ?,
                image_path = ?, qr_path = ?, qr_content = ?, external_links = ?, pdf_path = ?,
                substance_group = ?, stock_units = ?, container_content = ?, presentation_images = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?')->execute([
                $name, $opt['chemical_formula'], $opt['cas_number'], $opt['composition'], $opt['concentration'],
                $opt['physical_state'], $opt['color'], $opt['odor'], $opt['risks_warnings'],
                $quantity, $unit, $opt['location'], $opt['entry_date'], $opt['expiration_date'],
                $opt['responsible'], $opt['observations'], $opt['image_path'],
                $qrPath, $qrContent, $opt['external_links'], $opt['pdf_path'],
                $opt['substance_group'], $stockUnits, $opt['container_content'], $opt['presentation_images'], $id,
            ]);

            $updated = $pdo->prepare('SELECT * FROM substances WHERE id = ?');
            $updated->execute([$id]);
            return $updated->fetch(PDO::FETCH_ASSOC) ?: null;
        });
    }

    public static function deleteSubstance(PDO $pdo, int $id, string $actor): bool
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $actor): bool {
            $stmt = $pdo->prepare('SELECT id FROM substances WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                return false;
            }
            HistoryLogger::logDeletion($pdo, $actor, 'substances', $id);
            $pdo->prepare('DELETE FROM substances WHERE id = ?')->execute([$id]);
            return true;
        });
    }

    // ------------------------------------------------------------------
    // MATERIALES QUÍMICOS / OFICINA / SISTEMAS
    // ------------------------------------------------------------------

    public static function createChemicalMaterial(PDO $pdo, array $data, string $actor): array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($data, $actor): array {
            $name = trim((string) ($data['name'] ?? ''));
            $qtyRaw = $data['quantity'] ?? '1';
            $quantity = ($qtyRaw === '' || $qtyRaw === null) ? 1.0 : (float) $qtyRaw;
            $unit = trim((string) ($data['unit'] ?? 'piezas')) ?: 'piezas';

            $fields = ['category', 'capacity', 'location', 'status', 'responsible', 'observations', 'image_path', 'barcode', 'inventory_number', 'serial_number', 'no_sep', 'original_id', 'contents'];
            $opt = [];
            foreach ($fields as $f) {
                $opt[$f] = array_key_exists($f, $data) && $data[$f] !== null ? trim((string) $data[$f]) : null;
            }
            if (($opt['responsible'] === null || $opt['responsible'] === '') && $actor !== '') {
                $opt['responsible'] = $actor;
            }

            $pdo->prepare('INSERT INTO chemical_materials (
                name, category, capacity, quantity, unit, location, status, responsible, observations, image_path, barcode, inventory_number, serial_number, no_sep, original_id, contents
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
                $name, $opt['category'], $opt['capacity'], $quantity, $unit, $opt['location'],
                $opt['status'], $opt['responsible'], $opt['observations'], $opt['image_path'],
                $opt['barcode'], $opt['inventory_number'], $opt['serial_number'], $opt['no_sep'],
                $opt['original_id'], $opt['contents'],
            ]);

            $recordId = (int) $pdo->lastInsertId();
            $customQr = trim((string) ($data['qr_content'] ?? '')) ?: null;
            [$qrPath, $qrContent] = QrService::generateQr('chemical_materials', $recordId, $customQr);
            $pdo->prepare('UPDATE chemical_materials SET qr_path = ?, qr_content = ? WHERE id = ?')->execute([$qrPath, $qrContent, $recordId]);

            HistoryLogger::logCreation($pdo, $actor, 'chemical_materials', $recordId);

            $rowStmt = $pdo->prepare('SELECT * FROM chemical_materials WHERE id = ?');
            $rowStmt->execute([$recordId]);
            return $rowStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $recordId];
        });
    }

    public static function updateChemicalMaterial(PDO $pdo, int $id, array $data, string $actor): ?array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $data, $actor): ?array {
            $oldStmt = $pdo->prepare('SELECT * FROM chemical_materials WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$oldRow) {
                return null;
            }

            $name = trim((string) (array_key_exists('name', $data) && $data['name'] !== null ? $data['name'] : $oldRow['name']));
            $qtyRaw = array_key_exists('quantity', $data) && $data['quantity'] !== null ? $data['quantity'] : $oldRow['quantity'];
            $quantity = is_numeric($qtyRaw) ? (float) $qtyRaw : (float) ($oldRow['quantity'] ?? 1.0);
            $unit = trim((string) (array_key_exists('unit', $data) && $data['unit'] !== null ? $data['unit'] : ($oldRow['unit'] ?: 'piezas')));

            $fields = ['category', 'capacity', 'location', 'status', 'responsible', 'observations', 'image_path', 'barcode', 'inventory_number', 'serial_number', 'no_sep', 'original_id', 'contents'];
            $opt = [];
            foreach ($fields as $f) {
                if (array_key_exists($f, $data) && $data[$f] !== null) {
                    $opt[$f] = trim((string) $data[$f]);
                } else {
                    $opt[$f] = $oldRow[$f] ?? null;
                }
            }

            $newData = array_merge([
                'name' => $name,
                'quantity' => $quantity,
                'unit' => $unit,
            ], $opt);

            $newQrContent = trim((string) ($data['qr_content'] ?? '')) ?: "LAB-CHEMICAL_MATERIALS-{$id}";
            $qrPath = $oldRow['qr_path'];
            $qrContent = $oldRow['qr_content'];

            if ($newQrContent !== $oldRow['qr_content']) {
                [$qrPath, $qrContent] = QrService::generateQr('chemical_materials', $id, $newQrContent);
                $newData['qr_content'] = $qrContent;
            }

            HistoryLogger::logUpdates($pdo, $actor, 'chemical_materials', $id, $oldRow, $newData);

            $pdo->prepare('UPDATE chemical_materials SET
                name = ?, category = ?, capacity = ?, quantity = ?, unit = ?, location = ?, status = ?,
                responsible = ?, observations = ?, image_path = ?, barcode = ?, qr_path = ?, qr_content = ?,
                inventory_number = ?, serial_number = ?, no_sep = ?, original_id = ?, contents = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ?')->execute([
                $name, $opt['category'], $opt['capacity'], $quantity, $unit, $opt['location'], $opt['status'],
                $opt['responsible'], $opt['observations'], $opt['image_path'], $opt['barcode'], $qrPath, $qrContent,
                $opt['inventory_number'], $opt['serial_number'], $opt['no_sep'], $opt['original_id'], $opt['contents'],
                $id,
            ]);

            $updated = $pdo->prepare('SELECT * FROM chemical_materials WHERE id = ?');
            $updated->execute([$id]);
            return $updated->fetch(PDO::FETCH_ASSOC) ?: null;
        });
    }

    public static function deleteChemicalMaterial(PDO $pdo, int $id, string $actor): bool
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $actor): bool {
            $stmt = $pdo->prepare('SELECT id FROM chemical_materials WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                return false;
            }
            HistoryLogger::logDeletion($pdo, $actor, 'chemical_materials', $id);
            $pdo->prepare('DELETE FROM chemical_materials WHERE id = ?')->execute([$id]);
            return true;
        });
    }

    // ------------------------------------------------------------------
    // MATERIALES DIDÁCTICOS
    // ------------------------------------------------------------------

    public static function createDidacticMaterial(PDO $pdo, array $data, string $actor): array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($data, $actor): array {
            $name = trim((string) ($data['name'] ?? ''));
            $quantity = (int) ($data['quantity'] ?? 0);

            $fields = ['category', 'location', 'status', 'responsible', 'observations', 'image_path'];
            $opt = [];
            foreach ($fields as $f) {
                $opt[$f] = array_key_exists($f, $data) && $data[$f] !== null ? trim((string) $data[$f]) : null;
            }
            if (($opt['responsible'] === null || $opt['responsible'] === '') && $actor !== '') {
                $opt['responsible'] = $actor;
            }

            $pdo->prepare('INSERT INTO didactic_materials (
                name, category, quantity, location, status, responsible, observations, image_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([
                $name, $opt['category'], $quantity, $opt['location'],
                $opt['status'], $opt['responsible'], $opt['observations'], $opt['image_path'],
            ]);

            $recordId = (int) $pdo->lastInsertId();
            $customQr = trim((string) ($data['qr_content'] ?? '')) ?: null;
            [$qrPath, $qrContent] = QrService::generateQr('didactic_materials', $recordId, $customQr);
            $pdo->prepare('UPDATE didactic_materials SET qr_path = ?, qr_content = ? WHERE id = ?')->execute([$qrPath, $qrContent, $recordId]);

            HistoryLogger::logCreation($pdo, $actor, 'didactic_materials', $recordId);

            $rowStmt = $pdo->prepare('SELECT * FROM didactic_materials WHERE id = ?');
            $rowStmt->execute([$recordId]);
            return $rowStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $recordId];
        });
    }

    public static function updateDidacticMaterial(PDO $pdo, int $id, array $data, string $actor): ?array
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $data, $actor): ?array {
            $oldStmt = $pdo->prepare('SELECT * FROM didactic_materials WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$oldRow) {
                return null;
            }

            $name = (isset($data['name']) && trim((string) $data['name']) !== '')
                ? trim((string) $data['name'])
                : (string) $oldRow['name'];
            $quantity = (isset($data['quantity']) && is_numeric($data['quantity']))
                ? (int) $data['quantity']
                : (int) ($oldRow['quantity'] ?? 0);

            $fields = ['category', 'location', 'status', 'responsible', 'observations', 'image_path'];
            $opt = [];
            foreach ($fields as $f) {
                if (array_key_exists($f, $data) && $data[$f] !== null) {
                    $opt[$f] = trim((string) $data[$f]);
                } else {
                    $opt[$f] = $oldRow[$f] ?? null;
                }
            }

            $newData = array_merge(['name' => $name, 'quantity' => $quantity], $opt);
            $newQrContent = trim((string) ($data['qr_content'] ?? '')) ?: "LAB-DIDACTIC_MATERIALS-{$id}";
            $qrPath = $oldRow['qr_path'];
            $qrContent = $oldRow['qr_content'];

            if ($newQrContent !== $oldRow['qr_content']) {
                [$qrPath, $qrContent] = QrService::generateQr('didactic_materials', $id, $newQrContent);
                $newData['qr_content'] = $qrContent;
            }

            HistoryLogger::logUpdates($pdo, $actor, 'didactic_materials', $id, $oldRow, $newData);

            $pdo->prepare('UPDATE didactic_materials SET
                name = ?, category = ?, quantity = ?, location = ?, status = ?,
                responsible = ?, observations = ?, image_path = ?, qr_path = ?, qr_content = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ?')->execute([
                $name, $opt['category'], $quantity, $opt['location'], $opt['status'],
                $opt['responsible'], $opt['observations'], $opt['image_path'], $qrPath, $qrContent, $id,
            ]);

            $updated = $pdo->prepare('SELECT * FROM didactic_materials WHERE id = ?');
            $updated->execute([$id]);
            return $updated->fetch(PDO::FETCH_ASSOC) ?: null;
        });
    }

    public static function deleteDidacticMaterial(PDO $pdo, int $id, string $actor): bool
    {
        return self::transactional($pdo, function (PDO $pdo) use ($id, $actor): bool {
            $stmt = $pdo->prepare('SELECT id FROM didactic_materials WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                return false;
            }
            HistoryLogger::logDeletion($pdo, $actor, 'didactic_materials', $id);
            $pdo->prepare('DELETE FROM didactic_materials WHERE id = ?')->execute([$id]);
            return true;
        });
    }
}
