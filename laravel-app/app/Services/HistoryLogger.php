<?php

namespace App\Services;

use PDO;

class HistoryLogger
{
    private const IGNORED_FIELDS = ['id', 'created_at', 'updated_at', 'qr_path', 'qr_content'];

    public static function logCreation(PDO $pdo, string $userResponsible, string $tableName, int $recordId): void
    {
        $stmt = $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, timestamp) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userResponsible, 'CREACION', $tableName, $recordId, date('Y-m-d H:i:s')]);
    }

    public static function logDeletion(PDO $pdo, string $userResponsible, string $tableName, int $recordId): void
    {
        $stmt = $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, timestamp) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userResponsible, 'ELIMINACION', $tableName, $recordId, date('Y-m-d H:i:s')]);
    }

    public static function logUpdates(PDO $pdo, string $userResponsible, string $tableName, int $recordId, array $oldRow, array $newData): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            'INSERT INTO change_history (user_responsible, action, table_name, record_id, field_name, old_value, new_value, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($newData as $key => $newVal) {
            if (in_array($key, self::IGNORED_FIELDS, true)) {
                continue;
            }
            $oldVal = array_key_exists($key, $oldRow) ? $oldRow[$key] : null;
            $oldStr = $oldVal !== null ? (string) $oldVal : '';
            $newStr = $newVal !== null ? (string) $newVal : '';
            if ($oldStr !== $newStr) {
                $stmt->execute([$userResponsible, 'EDICION', $tableName, $recordId, $key, $oldStr, $newStr, $timestamp]);
            }
        }
    }
}
