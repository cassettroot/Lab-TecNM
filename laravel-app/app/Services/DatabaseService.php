<?php

namespace App\Services;

use Illuminate\Http\Request;
use PDO;
use RuntimeException;

class DatabaseService
{
    public const SECRET_CIPHER_KEY = 'itma2-super-secret-key-laboratorio';

    public const INVENTORY_DB_MAP = [
        'inventario' => 'inventario.db',
        'oficina' => 'oficina.db',
        'sistemas' => 'sistemas.db',
    ];

    private static bool $initialized = false;

    /** @var array<string, PDO> */
    private static array $connections = [];

    public static function getCipherKey(): string
    {
        $configured = (string) config('app.cipher_key', self::SECRET_CIPHER_KEY);
        return $configured !== '' ? $configured : self::SECRET_CIPHER_KEY;
    }

    public static function getBaseDir(): string
    {
        $rootDir = dirname(__DIR__, 3);
        $defaultDir = $rootDir . DIRECTORY_SEPARATOR . 'database';
        $fallback = (is_dir($defaultDir) || !is_file($rootDir . DIRECTORY_SEPARATOR . 'inventario.db')) ? $defaultDir : $rootDir;
        $dir = (string) config('app.data_dir', $fallback);
        if (!preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\/)/', $dir)) {
            $resolved = realpath(base_path($dir));
            if ($resolved !== false) {
                return $resolved;
            }
        }
        return $dir;
    }

    public static function getStaticDir(): string
    {
        $dir = (string) config('app.static_dir', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'static');
        if (!preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\/)/', $dir)) {
            $resolved = realpath(base_path($dir));
            if ($resolved !== false) {
                return $resolved;
            }
        }
        return $dir;
    }

    public static function getMainDbPath(): string
    {
        return self::getBaseDir() . DIRECTORY_SEPARATOR . 'inventario.db';
    }

    public static function getCurrentInventoryId(?Request $request = null): string
    {
        $req = $request ?? Request::current();
        $invId = $req->header('x-inventory-id')
            ?? $req->query('inventory_id')
            ?? $req->query('inventory')
            ?? 'inventario';
        $invId = strtolower(trim((string) $invId));
        return array_key_exists($invId, self::INVENTORY_DB_MAP) ? $invId : 'inventario';
    }

    public static function getDbPath(?string $inventoryId = null): string
    {
        $invId = $inventoryId ?? self::getCurrentInventoryId();
        $file = self::INVENTORY_DB_MAP[$invId] ?? 'inventario.db';
        return self::getBaseDir() . DIRECTORY_SEPARATOR . $file;
    }

    public static function getConnection(?string $inventoryId = null): PDO
    {
        return self::openSqlite(self::getDbPath($inventoryId));
    }

    public static function getUsersConnection(): PDO
    {
        return self::openSqlite(self::getMainDbPath());
    }

    public static function openSqlite(string $path, bool $usePool = true): PDO
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $real = realpath($path);
        $poolKey = strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real !== false ? $real : $path));
        if ($usePool && isset(self::$connections[$poolKey])) {
            return self::$connections[$poolKey];
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 30,
        ]);
        try {
            $pdo->exec('PRAGMA busy_timeout = 5000; PRAGMA synchronous = NORMAL; PRAGMA foreign_keys = ON; PRAGMA temp_store = MEMORY;');
        } catch (\Throwable) {
        }

        if ($usePool) {
            $resolvedAfter = realpath($path);
            $finalKey = strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resolvedAfter !== false ? $resolvedAfter : $path));
            self::$connections[$finalKey] = $pdo;
            self::$connections[$poolKey] = $pdo;
        }
        return $pdo;
    }

    public static function closeAllConnections(): void
    {
        foreach (self::$connections as $pdo) {
            try {
                $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE);');
            } catch (\Throwable) {
            }
        }
        self::$connections = [];
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
    }

    public static function encryptUsername(string $username): string
    {
        if ($username === '') {
            return '';
        }
        $keyHash = hash('sha256', self::getCipherKey(), true);
        $keyLen = strlen($keyHash);
        $out = '';
        $len = strlen($username);
        for ($i = 0; $i < $len; $i++) {
            $out .= chr(ord($username[$i]) ^ ord($keyHash[$i % $keyLen]));
        }
        return base64_encode($out);
    }

    public static function decryptUsername(?string $encrypted): string
    {
        if ($encrypted === null || $encrypted === '') {
            return '';
        }
        $decoded = base64_decode($encrypted, true);
        if ($decoded === false) {
            return $encrypted;
        }
        $keyHash = hash('sha256', self::getCipherKey(), true);
        $keyLen = strlen($keyHash);
        $out = '';
        $len = strlen($decoded);
        for ($i = 0; $i < $len; $i++) {
            $out .= chr(ord($decoded[$i]) ^ ord($keyHash[$i % $keyLen]));
        }
        if (!mb_check_encoding($out, 'UTF-8')) {
            return $encrypted;
        }
        return $out;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function checkPassword(string $password, string $storedHash): bool
    {
        if ($storedHash === '') {
            return false;
        }

        // 1. Formato estándar PHP bcrypt / argon2
        if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$2a$') || str_starts_with($storedHash, '$2b$') || str_starts_with($storedHash, '$argon2')) {
            return password_verify($password, $storedHash);
        }

        $parts = explode('$', $storedHash, 3);
        if (count($parts) !== 3) {
            return false;
        }
        [$methodInfo, $salt, $hashHex] = $parts;

        // 2. Formato Werkzeug PBKDF2: pbkdf2:sha256[:iterations]$salt$hex
        if (str_starts_with($methodInfo, 'pbkdf2:')) {
            $methodParts = explode(':', $methodInfo);
            $algo = $methodParts[1] ?? 'sha256';
            $iterations = isset($methodParts[2]) ? (int) $methodParts[2] : 600000;
            $derived = hash_pbkdf2($algo, $password, $salt, $iterations, 0, false);
            return hash_equals(strtolower($hashHex), strtolower($derived));
        }

        // 3. Formato Werkzeug Scrypt: scrypt:N:r:p$salt$hex
        if (str_starts_with($methodInfo, 'scrypt:')) {
            $scryptParts = explode(':', $methodInfo);
            $n = (int) ($scryptParts[1] ?? 32768);
            $r = (int) ($scryptParts[2] ?? 8);
            $p = (int) ($scryptParts[3] ?? 1);
            $dkLen = (int) (strlen($hashHex) / 2);
            if ($dkLen <= 0) {
                $dkLen = 64;
            }
            return self::verifyWerkzeugScrypt($password, $salt, $hashHex, $n, $r, $p, $dkLen);
        }

        return false;
    }

    private static function verifyWerkzeugScrypt(string $password, string $salt, string $hashHex, int $n, int $r, int $p, int $dkLen): bool
    {
        $payload = json_encode([
            'password' => $password,
            'salt' => $salt,
            'n' => $n,
            'r' => $r,
            'p' => $p,
            'dkLen' => $dkLen,
        ]);

        $script = 'let d="";process.stdin.on("data",c=>d+=c);process.stdin.on("end",()=>{try{const q=JSON.parse(d);const c=require("crypto");const k=c.scryptSync(q.password,q.salt,q.dkLen,{N:q.n,r:q.r,p:q.p,maxmem:128*1024*1024});process.stdout.write(k.toString("hex"));}catch(e){process.exit(1);}});';

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = @proc_open('node -e ' . escapeshellarg($script), $descriptors, $pipes);
        if (!is_resource($proc)) {
            return false;
        }
        fwrite($pipes[0], (string) $payload);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        if ($code !== 0 || !is_string($out) || $out === '') {
            return false;
        }
        return hash_equals(strtolower($hashHex), strtolower(trim($out)));
    }

    public static function getUserByUsername(string $username): ?array
    {
        $pdo = self::getUsersConnection();
        $enc = self::encryptUsername($username);
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$enc]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getMasterAppToken(): string
    {
        $tokenFile = self::getBaseDir() . DIRECTORY_SEPARATOR . '.app_token';
        if (is_file($tokenFile)) {
            return trim((string) file_get_contents($tokenFile));
        }
        $token = bin2hex(random_bytes(16));
        @file_put_contents($tokenFile, $token);
        return $token;
    }

    public static function getLanIp(): string
    {
        if (function_exists('socket_create')) {
            $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
            if ($sock !== false) {
                if (@socket_connect($sock, '8.8.8.8', 80)) {
                    @socket_getsockname($sock, $addr);
                    @socket_close($sock);
                    if (!empty($addr) && $addr !== '127.0.0.1') {
                        return $addr;
                    }
                } else {
                    @socket_close($sock);
                }
            }
        }
        $hostName = gethostname();
        if ($hostName !== false) {
            $ips = @gethostbynamel($hostName);
            if (is_array($ips)) {
                foreach ($ips as $ip) {
                    if ($ip !== '' && !str_starts_with($ip, '127.')) {
                        return $ip;
                    }
                }
            }
        }
        return '127.0.0.1';
    }

    public static function initDb(bool $force = false): void
    {
        if (self::$initialized && !$force) {
            return;
        }

        $baseDir = self::getBaseDir();
        $stampFile = storage_path('framework/cache/db_schema_v2.stamp');
        if (!$force && is_file($stampFile)) {
            $allDbsPresent = true;
            foreach (self::INVENTORY_DB_MAP as $dbFile) {
                if (!is_file($baseDir . DIRECTORY_SEPARATOR . $dbFile)) {
                    $allDbsPresent = false;
                    break;
                }
            }
            if ($allDbsPresent) {
                self::$initialized = true;
                return;
            }
        }

        self::$initialized = true;

        foreach (self::INVENTORY_DB_MAP as $dbFile) {
            try {
                $dbFullPath = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
                $invPdo = self::openSqlite($dbFullPath);
                self::ensureIndexes($invPdo);
            } catch (\Throwable) {
            }
        }

        $pdo = self::openSqlite(self::getMainDbPath());

        $pdo->exec('CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT DEFAULT "responsable",
            active INTEGER DEFAULT 1,
            email TEXT,
            allowed_inventories TEXT,
            assigned_labs TEXT DEFAULT "all",
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS substances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            chemical_formula TEXT,
            cas_number TEXT,
            composition TEXT,
            concentration TEXT,
            physical_state TEXT,
            color TEXT,
            odor TEXT,
            risks_warnings TEXT,
            quantity REAL NOT NULL DEFAULT 0.0,
            unit TEXT NOT NULL,
            location TEXT,
            entry_date TEXT,
            expiration_date TEXT,
            responsible TEXT,
            observations TEXT,
            image_path TEXT,
            qr_path TEXT,
            qr_content TEXT,
            external_links TEXT,
            pdf_path TEXT,
            substance_group TEXT,
            stock_units INTEGER DEFAULT 1,
            container_content TEXT,
            presentation_images TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS chemical_materials (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category TEXT,
            quantity REAL NOT NULL DEFAULT 0.0,
            unit TEXT NOT NULL DEFAULT "piezas",
            location TEXT,
            status TEXT,
            responsible TEXT,
            observations TEXT,
            image_path TEXT,
            qr_path TEXT,
            qr_content TEXT,
            barcode TEXT,
            inventory_number TEXT,
            serial_number TEXT,
            no_sep TEXT,
            original_id TEXT,
            capacity TEXT,
            contents TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS didactic_materials (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category TEXT,
            quantity INTEGER NOT NULL DEFAULT 0,
            location TEXT,
            status TEXT,
            responsible TEXT,
            observations TEXT,
            image_path TEXT,
            qr_path TEXT,
            qr_content TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS change_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            timestamp TEXT DEFAULT CURRENT_TIMESTAMP,
            user_responsible TEXT NOT NULL,
            action TEXT NOT NULL,
            table_name TEXT NOT NULL,
            record_id INTEGER NOT NULL,
            field_name TEXT,
            old_value TEXT,
            new_value TEXT
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS loans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            item_type TEXT NOT NULL DEFAULT "substance",
            item_id INTEGER DEFAULT 0,
            item_name TEXT NOT NULL,
            items_json TEXT,
            borrower_name TEXT NOT NULL,
            borrower_user_id INTEGER,
            borrower_type TEXT DEFAULT "Docente",
            quantity_borrowed REAL NOT NULL DEFAULT 1.0,
            loan_date TEXT NOT NULL,
            return_date TEXT,
            return_photo_path TEXT,
            return_notes TEXT,
            status TEXT NOT NULL DEFAULT "Prestado",
            verification_status TEXT NOT NULL DEFAULT "Prestado",
            approved_by TEXT NOT NULL,
            verified_by_admin TEXT,
            verified_at TEXT,
            notes TEXT,
            rejection_reason TEXT,
            rejection_date TEXT,
            control_mayor_notes TEXT,
            control_mayor_photo TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS control_mayor_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            loan_id INTEGER NOT NULL,
            item_name TEXT NOT NULL,
            borrower_name TEXT NOT NULL,
            registered_by_admin TEXT NOT NULL,
            notes TEXT NOT NULL,
            photo_path TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS change_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            requester_username TEXT NOT NULL,
            type TEXT NOT NULL,
            action TEXT NOT NULL,
            target_id TEXT,
            target_name TEXT,
            data TEXT,
            status TEXT DEFAULT "PENDIENTE",
            feedback TEXT,
            approved_by TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS equipos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre TEXT NOT NULL,
            caracteristicas_bien TEXT,
            no_inventario TEXT,
            marca TEXT,
            modelo TEXT,
            serie TEXT,
            valor TEXT,
            original_id TEXT,
            image_path TEXT,
            no_sep TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS device_approvals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            device_token TEXT UNIQUE NOT NULL,
            alias TEXT,
            status TEXT DEFAULT "PENDING",
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');

        $alters = [
            'device_approvals' => [
                'updated_at' => 'TEXT DEFAULT CURRENT_TIMESTAMP',
            ],
            'users' => [
                'role' => 'TEXT DEFAULT "responsable"',
                'active' => 'INTEGER DEFAULT 1',
                'email' => 'TEXT',
                'assigned_labs' => 'TEXT DEFAULT "all"',
            ],
            'change_requests' => [
                'approved_by' => 'TEXT',
            ],
            'loans' => [
                'rejection_reason' => 'TEXT',
                'rejection_date' => 'TEXT',
                'control_mayor_notes' => 'TEXT',
                'control_mayor_photo' => 'TEXT',
                'return_notes' => 'TEXT',
            ],
        ];
        foreach ($alters as $table => $cols) {
            $existingCols = self::tableColumns($pdo, $table);
            foreach ($cols as $col => $definition) {
                if (!in_array($col, $existingCols, true)) {
                    try {
                        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$definition}");
                    } catch (\Throwable) {
                    }
                }
            }
        }

        // Usuario administrador por defecto si está vacío
        $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount === 0) {
            $encUser = self::encryptUsername('admin_lab_2026');
            $hashPw = self::hashPassword('PasswordLabKeep2026!');
            $stmt = $pdo->prepare('INSERT INTO users (username, password, role, active, assigned_labs) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$encUser, $hashPw, 'admin', 1, 'all']);
        }

        // Tablas de consulta
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_ghs (id TEXT PRIMARY KEY, title TEXT NOT NULL, meaning TEXT NOT NULL, examples TEXT NOT NULL, recommendations TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_lab_materials (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, desc TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_ppe (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, purpose TEXT NOT NULL, when_use TEXT NOT NULL, limits TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_safety_signs (id INTEGER PRIMARY KEY AUTOINCREMENT, label TEXT NOT NULL, desc TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_first_aid (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, steps TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_glossary (id INTEGER PRIMARY KEY AUTOINCREMENT, term TEXT NOT NULL, def TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_compatibility (id INTEGER PRIMARY KEY AUTOINCREMENT, group1 TEXT NOT NULL, group2 TEXT NOT NULL, risk TEXT NOT NULL, severity TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_nfpa (quad TEXT NOT NULL, level TEXT NOT NULL, label TEXT, desc TEXT NOT NULL, PRIMARY KEY (quad, level))');

        self::seedConsultaDefaults($pdo);
        self::ensureIndexes($pdo);

        $stampDir = dirname($stampFile);
        if (!is_dir($stampDir)) {
            @mkdir($stampDir, 0775, true);
        }
        @file_put_contents($stampFile, (string) time());
    }

    public static function ensureIndexes(PDO $pdo): void
    {
        $indexes = [
            'CREATE INDEX IF NOT EXISTS idx_substances_name ON substances(name)',
            'CREATE INDEX IF NOT EXISTS idx_substances_cas ON substances(cas_number)',
            'CREATE INDEX IF NOT EXISTS idx_substances_qr ON substances(qr_content)',
            'CREATE INDEX IF NOT EXISTS idx_substances_location ON substances(location)',
            'CREATE INDEX IF NOT EXISTS idx_chem_name ON chemical_materials(name)',
            'CREATE INDEX IF NOT EXISTS idx_chem_barcode ON chemical_materials(barcode)',
            'CREATE INDEX IF NOT EXISTS idx_chem_qr ON chemical_materials(qr_content)',
            'CREATE INDEX IF NOT EXISTS idx_chem_inv_num ON chemical_materials(inventory_number)',
            'CREATE INDEX IF NOT EXISTS idx_did_name ON didactic_materials(name)',
            'CREATE INDEX IF NOT EXISTS idx_did_qr ON didactic_materials(qr_content)',
            'CREATE INDEX IF NOT EXISTS idx_equipos_nombre ON equipos(nombre)',
            'CREATE INDEX IF NOT EXISTS idx_equipos_qr ON equipos(qr_content)',
            'CREATE INDEX IF NOT EXISTS idx_equipos_no_inv ON equipos(no_inventario)',
            'CREATE INDEX IF NOT EXISTS idx_loans_status ON loans(status)',
            'CREATE INDEX IF NOT EXISTS idx_loans_date ON loans(loan_date)',
            'CREATE INDEX IF NOT EXISTS idx_history_ts ON change_history(timestamp)',
            'CREATE INDEX IF NOT EXISTS idx_history_table ON change_history(table_name, record_id)',
            'CREATE INDEX IF NOT EXISTS idx_requests_status ON change_requests(status)',
        ];

        foreach ($indexes as $sql) {
            try {
                $pdo->exec($sql);
            } catch (\Throwable) {
            }
        }
    }

    public static function optimizeAllDatabases(): array
    {
        $results = [];
        $baseDir = self::getBaseDir();
        foreach (self::INVENTORY_DB_MAP as $invId => $dbFile) {
            $path = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
            if (!is_file($path)) {
                $results[$invId] = ['exists' => false];
                continue;
            }
            $pdo = self::openSqlite($path);
            self::ensureIndexes($pdo);
            try {
                $pdo->exec('PRAGMA journal_mode = DELETE;');
                $pdo->exec('PRAGMA optimize;');
                $pdo->exec('VACUUM;');
            } catch (\Throwable) {
            }
            $results[$invId] = [
                'exists' => true,
                'size_bytes' => (int) filesize($path),
            ];
        }
        return $results;
    }

    /**
     * Elimina documentos PDF, fotos y QR huérfanos en static/uploads,
     * limpia archivos auxiliares *-wal/*-shm/*.temp/*.bak y caché de vistas compiladas.
     */
    public static function cleanupOrphanUploads(): array
    {
        $baseDir = self::getBaseDir();
        $staticDir = self::getStaticDir();
        $uploadsDir = $staticDir . DIRECTORY_SEPARATOR . 'uploads';

        $referenced = [];
        $tablesToScan = [
            'substances',
            'chemical_materials',
            'didactic_materials',
            'equipos',
            'loans',
            'control_mayor_records',
            'change_requests',
            'consulta_ghs',
            'consulta_lab_materials',
            'consulta_ppe',
            'consulta_safety_signs',
            'consulta_first_aid',
            'consulta_glossary',
        ];

        foreach (self::INVENTORY_DB_MAP as $invId => $dbFile) {
            $dbPath = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
            if (!is_file($dbPath)) {
                continue;
            }
            $pdo = self::openSqlite($dbPath);
            try {
                $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE);');
                $pdo->exec('PRAGMA journal_mode = DELETE;');
            } catch (\Throwable) {
            }

            foreach ($tablesToScan as $table) {
                try {
                    $stmt = $pdo->query("SELECT * FROM {$table}");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        foreach ($row as $val) {
                            if (!is_string($val) || $val === '') {
                                continue;
                            }
                            if (preg_match_all('#(?:uploads[/\\\\]+)?(?:documents|photos|qrs)[/\\\\]+([^"\'\s,\]\\\\/]+)#i', $val, $matches)) {
                                foreach ($matches[1] as $fname) {
                                    $referenced[strtolower(trim($fname))] = true;
                                }
                            }
                        }
                    }
                } catch (\Throwable) {
                }
            }
        }

        $stats = [
            'uploads' => [],
            'sqlite_aux_deleted' => [],
            'views_cleared' => 0,
        ];

        foreach (['documents', 'photos', 'qrs'] as $folder) {
            $dir = $uploadsDir . DIRECTORY_SEPARATOR . $folder;
            $deleted = 0;
            $kept = 0;
            $freedBytes = 0;

            if (is_dir($dir)) {
                foreach (scandir($dir) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $fullPath = $dir . DIRECTORY_SEPARATOR . $item;
                    if (!is_file($fullPath)) {
                        continue;
                    }
                    if (!isset($referenced[strtolower($item)])) {
                        $size = (int) @filesize($fullPath);
                        if (@unlink($fullPath)) {
                            $deleted++;
                            $freedBytes += $size;
                        } else {
                            $kept++;
                        }
                    } else {
                        $kept++;
                    }
                }
            }

            $stats['uploads'][$folder] = [
                'kept' => $kept,
                'deleted' => $deleted,
                'freed_bytes' => $freedBytes,
            ];
        }

        self::closeAllConnections();

        foreach (['*.db-wal', '*.db-shm', '*.db.temp', '*.db.bak'] as $pattern) {
            foreach (glob($baseDir . DIRECTORY_SEPARATOR . $pattern) ?: [] as $auxFile) {
                if (is_file($auxFile) && @unlink($auxFile)) {
                    $stats['sqlite_aux_deleted'][] = basename($auxFile);
                }
            }
        }

        $viewsDir = storage_path('framework/views');
        if (is_dir($viewsDir)) {
            foreach (glob($viewsDir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $vFile) {
                if (@unlink($vFile)) {
                    $stats['views_cleared']++;
                }
            }
        }

        $stampFile = storage_path('framework/cache/db_schema_v2.stamp');
        if (is_file($stampFile)) {
            @unlink($stampFile);
        }

        return $stats;
    }

    public static function getHealthReport(): array
    {
        $requiredExtensions = ['pdo_sqlite', 'sqlite3', 'mbstring', 'openssl', 'fileinfo', 'zip', 'gd'];
        $extensions = [];
        $allExtensionsLoaded = true;
        foreach ($requiredExtensions as $ext) {
            $loaded = extension_loaded($ext);
            $extensions[$ext] = $loaded;
            if (!$loaded) {
                $allExtensionsLoaded = false;
            }
        }

        $baseDir = self::getBaseDir();
        $databases = [];
        $allDbsOk = true;

        foreach (self::INVENTORY_DB_MAP as $invId => $dbFile) {
            $path = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
            if (!is_file($path)) {
                $databases[$invId] = ['file' => $dbFile, 'exists' => false, 'status' => 'missing'];
                $allDbsOk = false;
                continue;
            }

            try {
                $pdo = self::openSqlite($path);
                $journalMode = (string) $pdo->query('PRAGMA journal_mode')->fetchColumn();
                $counts = [];
                foreach (['substances', 'chemical_materials', 'didactic_materials', 'equipos', 'loans'] as $tbl) {
                    try {
                        $counts[$tbl] = (int) $pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
                    } catch (\Throwable) {
                    }
                }
                if ($invId === 'inventario') {
                    try {
                        $counts['users'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                    } catch (\Throwable) {
                    }
                }

                $databases[$invId] = [
                    'file' => $dbFile,
                    'exists' => true,
                    'writable' => is_writable($path),
                    'size_bytes' => (int) filesize($path),
                    'journal_mode' => strtolower($journalMode),
                    'counts' => $counts,
                    'status' => 'ok',
                ];
            } catch (\Throwable $e) {
                $allDbsOk = false;
                $databases[$invId] = [
                    'file' => $dbFile,
                    'exists' => true,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
            }
        }

        $backupCfg = BackupService::getConfig();
        $backupDir = (string) ($backupCfg['directory'] ?? '');
        $diskFree = @disk_free_space($baseDir);
        $diskTotal = @disk_total_space($baseDir);

        return [
            'status' => ($allExtensionsLoaded && $allDbsOk) ? 'ok' : 'degraded',
            'app' => [
                'name' => (string) config('app.name', 'LabKeep ITMA II'),
                'env' => (string) config('app.env', 'local'),
                'php_version' => PHP_VERSION,
                'timezone' => date_default_timezone_get(),
                'timestamp' => date('c'),
            ],
            'extensions' => $extensions,
            'databases' => $databases,
            'storage' => [
                'disk_free_bytes' => $diskFree !== false ? (int) $diskFree : null,
                'disk_total_bytes' => $diskTotal !== false ? (int) $diskTotal : null,
                'backup_enabled' => (bool) ($backupCfg['enabled'] ?? false),
                'backup_dir_exists' => $backupDir !== '' && is_dir($backupDir),
                'backup_count' => count(BackupService::listBackups()),
            ],
        ];
    }

    private static function seedConsultaDefaults(PDO $pdo): void
    {
        if ((int) $pdo->query('SELECT COUNT(*) FROM consulta_ghs')->fetchColumn() === 0) {
            $items = [
                ['toxic', 'Toxicidad aguda', 'Puede causar intoxicaciones graves o incluso la muerte con pequeñas cantidades.', json_encode(['Cianuros', 'Metanol', 'Arsénico']), json_encode(['Usar guantes', 'Evitar inhalación', 'Trabajar bajo campana']), ''],
                ['flammable', 'Inflamable', 'Puede incendiarse fácilmente en contacto con fuentes de ignición.', json_encode(['Etanol', 'Acetona', 'Hexano']), json_encode(['Alejar de fuentes de calor', 'No fumar', 'Mantener cerrado']), ''],
                ['oxidizer', 'Comburente / Oxidante', 'Puede provocar o agravar incendios y explosiones en presencia de materiales combustibles.', json_encode(['Peróxido de hidrógeno', 'Nitrato de potasio', 'Ácido nítrico concentrado']), json_encode(['Alejar de materiales combustibles', 'Almacenar en lugar fresco', 'No mezclar con reductores']), ''],
                ['corrosive', 'Corrosivo', 'Puede destruir tejidos vivos y materiales al contacto.', json_encode(['Ácido sulfúrico', 'Hidróxido de sodio', 'Hipoclorito de sodio']), json_encode(['Usar guantes y gafas', 'Mantener en envases adecuados', 'Trabajar con ventilación']), ''],
                ['acute', 'Peligro para la salud / Irritante', 'Puede causar irritación en piel, ojos o vías respiratorias, o efectos nocivos por ingestión.', json_encode(['Cloroformo', 'Amoníaco diluido', 'Formaldehído']), json_encode(['Evitar contacto con piel y ojos', 'Usar mascarilla', 'Lavar manos después de usar']), ''],
                ['health', 'Peligro grave para la salud', 'Puede causar daños permanentes a la salud, cáncer, mutagenicidad o toxicidad reproductiva.', json_encode(['Benceno', 'Cromo hexavalente', 'Amianto']), json_encode(['Usar EPP completo', 'Trabajar en campana extractora', 'Capacitación obligatoria']), ''],
                ['gas', 'Gas a presión', 'Puede explotar con el calor si está comprimido, o causar quemaduras por frío extremo.', json_encode(['Oxígeno comprimido', 'Nitrógeno líquido', 'Gas propano']), json_encode(['Mantener en posición vertical', 'Alejar de fuentes de calor', 'No perforar ni incinerar']), ''],
                ['explosive', 'Explosivo', 'Puede explotar por impacto, fricción, chispa o calor.', json_encode(['Ácido pícrico', 'Nitroglicerina', 'Peróxidos orgánicos']), json_encode(['Evitar golpes y fricción', 'Almacenar en lugar seguro', 'No exponer al calor']), ''],
                ['environmental', 'Peligro para el medio ambiente', 'Puede causar daños graves a ecosistemas acuáticos o terrestres.', json_encode(['Plaguicidas', 'Mercurio', 'Hidrocarburos clorados']), json_encode(['No verter al drenaje', 'Desechar como residuo peligroso', 'Contener derrames']), ''],
            ];
            $stmt = $pdo->prepare('INSERT INTO consulta_ghs (id, title, meaning, examples, recommendations, image_path) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($items as $it) {
                $stmt->execute($it);
            }
        }
    }

    public static function tableColumns(PDO $pdo, string $table): array
    {
        $stmt = $pdo->query("PRAGMA table_info({$table})");
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 1) ?: [];
    }
}
