<?php
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/llave.php';
//require_once __DIR__ . '/token.php';

//// ============================================
//// 2. SEGUNDO: Verificar rol (solo administradores/directores)
//// ============================================
//if ($_SESSION['role'] !== 'director' && $_SESSION['role'] !== 'admin') {
//    header('Location: ' . BASE_URL . 'index.php?error=sin_permiso');
//    exit;
//}

// ============================================
// 3. TERCERO: Configuración general
// ============================================
require_once __DIR__ . '/config.php';

class PostgreSQLBackup
{
    private $host;
    private $port;
    private $database;
    private $username;
    private $password;
    private $backupDir;
    private $pdo;

    public function __construct($host, $port, $database, $username, $password, $backupDir = 'backups')
    {
        $this->host = $host;
        $this->port = $port;
        $this->database = $database;
        $this->username = $username;
        $this->password = $password;
        $this->backupDir = rtrim($backupDir, '/');

        // Crear directorio de backups si no existe
        if (!file_exists($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }

        // Conectar a la base de datos
        try {
            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->database}";
            $this->pdo = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new Exception('Error de conexión: ' . $e->getMessage());
        }
    }

    /**
     * Probar conexión a la base de datos
     */
    public function testConnection(): array
    {
        try {
            $this->pdo->query('SELECT 1');
            return ['success' => true, 'message' => 'Conexión exitosa a PostgreSQL'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Obtener lista de tablas
     */
    public function getTables(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT tablename 
                FROM pg_tables 
                WHERE schemaname = 'public' 
                ORDER BY tablename
            ");
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    private function orderTablesByDependencies(array $tables): array
    {
        // 1. Obtener dependencias de cada tabla
        $dependencies = [];
        foreach ($tables as $table) {
            $dependencies[$table] = $this->getTableDependencies($table);
        }

        // 2. Ordenar topológicamente (padres primero)
        $ordered = [];
        $processed = [];

        $processTable = function($table) use (&$dependencies, &$ordered, &$processed, &$processTable) {
            if (in_array($table, $processed)) {
                return;
            }

            // Procesar primero las dependencias (padres)
            foreach ($dependencies[$table] ?? [] as $dep) {
                if (in_array($dep, array_keys($dependencies))) {
                    $processTable($dep);
                }
            }

            if (!in_array($table, $ordered)) {
                $ordered[] = $table;
            }
            $processed[] = $table;
        };

        foreach ($tables as $table) {
            $processTable($table);
        }

        return $ordered;
    }

    /**
     * Obtener las dependencias (FK) de una tabla
     */
    private function getTableDependencies(string $table): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT ccu.table_name AS referenced_table
                FROM information_schema.table_constraints tc
                JOIN information_schema.constraint_column_usage ccu
                    ON ccu.constraint_name = tc.constraint_name
                WHERE tc.table_name = :table
                    AND tc.constraint_type = 'FOREIGN KEY'
            ");
            $stmt->execute([':table' => $table]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Crear backup usando pg_dump (comando del sistema)
     */
    public function backupDatabase($customName = null, array $tables = [], $onlyStructure = false): array
    {
        $filename = $customName ?: $this->database . '_' . date('Y-m-d_H-i-s');
        $filename .= '.sql';
        $filepath = $this->backupDir . '/' . $filename;

        try {
            $handle = fopen($filepath, 'w');
            if (!$handle) {
                throw new Exception('No se pudo crear el archivo de backup');
            }

            // 1. Cabecera
            fwrite($handle, "-- ============================================\n");
            fwrite($handle, "-- BACKUP GENERADO AUTOMÁTICAMENTE\n");
            fwrite($handle, "-- Fecha: " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "-- Base de datos: " . $this->database . "\n");
            fwrite($handle, "-- ============================================\n\n");
            fwrite($handle, "SET statement_timeout = 0;\n");
            fwrite($handle, "SET lock_timeout = 0;\n");
            fwrite($handle, "SET idle_in_transaction_session_timeout = 0;\n");
            fwrite($handle, "SET client_encoding = 'UTF8';\n");
            fwrite($handle, "SET standard_conforming_strings = on;\n");
            fwrite($handle, "SELECT pg_catalog.set_config('search_path', '', false);\n");
            fwrite($handle, "SET check_function_bodies = false;\n");
            fwrite($handle, "SET xmloption = content;\n");
            fwrite($handle, "SET client_min_messages = warning;\n\n");

            // 2. Obtener tablas y ORDENAR POR DEPENDENCIAS
            $allTables = $this->getTables();

            if (!empty($tables)) {
                $allTables = array_intersect($allTables, $tables);
            }

            // ✅ ORDENAR POR DEPENDENCIAS
            $allTables = $this->orderTablesByDependencies($allTables);

            // 3. Para cada tabla, obtener estructura y datos
            foreach ($allTables as $table) {
                $structure = $this->getTableStructure($table);
                fwrite($handle, $structure . "\n\n");

                if (!$onlyStructure) {
                    $data = $this->getTableData($table);
                    fwrite($handle, $data . "\n\n");
                }
            }

            fclose($handle);

            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'message' => 'Backup creado exitosamente'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al crear backup: ' . $e->getMessage()
            ];
        }
    }

    /**
    * Obtener estructura de una tabla
    */
    private function getTableStructure($table): string
    {
        $output = "-- --------------------------------------------------------\n";
        $output .= "-- Tabla: " . $table . "\n";
        $output .= "-- --------------------------------------------------------\n\n";

        // ============================================
        // 1. VERIFICAR SI LA TABLA TIENE COLUMNA 'id'
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT EXISTS (
                SELECT 1 
                FROM information_schema.columns 
                WHERE table_name = :table 
                AND column_name = 'id'
            )
        ");
        $stmt->execute([':table' => $table]);
        $hasIdColumn = $stmt->fetchColumn();

        // ============================================
        // 2. CREATE TABLE CON DEFAULT
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT 
                'CREATE TABLE ' || tablename || ' (' || 
                string_agg(
                    column_name || ' ' || data_type || 
                    CASE WHEN is_nullable = 'NO' THEN ' NOT NULL' ELSE '' END ||
                    CASE WHEN column_default IS NOT NULL AND column_default NOT LIKE 'nextval%' 
                         THEN ' DEFAULT ' || column_default ELSE '' END, 
                    ', ' ORDER BY ordinal_position
                ) || 
                ');' AS create_statement
            FROM (
                SELECT 
                    t.tablename,
                    a.attname AS column_name,
                    pg_catalog.format_type(a.atttypid, a.atttypmod) AS data_type,
                    CASE WHEN a.attnotnull THEN 'NO' ELSE 'YES' END AS is_nullable,
                    pg_get_expr(d.adbin, d.adrelid) AS column_default,
                    a.attnum AS ordinal_position
                FROM pg_tables t
                JOIN pg_class c ON t.tablename = c.relname
                JOIN pg_attribute a ON c.oid = a.attrelid
                LEFT JOIN pg_attrdef d ON a.attrelid = d.adrelid AND a.attnum = d.adnum
                WHERE t.schemaname = 'public'
                    AND t.tablename = :table
                    AND a.attnum > 0
                    AND NOT a.attisdropped
                ORDER BY a.attnum
            ) AS columns
            GROUP BY tablename
        ");
        $stmt->execute([':table' => $table]);
        $createStatement = $stmt->fetchColumn();

        if ($createStatement) {
            $output .= $createStatement . "\n\n";
        }

        // ============================================
        // 3. PRIMARY KEY
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT 
                'ALTER TABLE ONLY ' || tc.table_name || 
                ' ADD CONSTRAINT ' || tc.constraint_name || 
                ' PRIMARY KEY (' || 
                string_agg(kcu.column_name, ', ' ORDER BY kcu.ordinal_position) || 
                ');' AS pk_statement
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
            WHERE tc.table_name = :table
                AND tc.constraint_type = 'PRIMARY KEY'
            GROUP BY tc.table_name, tc.constraint_name
        ");
        $stmt->execute([':table' => $table]);
        $pkStatement = $stmt->fetchColumn();

        if ($pkStatement) {
            $output .= $pkStatement . "\n";
        }

        // ============================================
        // 4. UNIQUE CONSTRAINTS
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT 
                'ALTER TABLE ONLY ' || tc.table_name || 
                ' ADD CONSTRAINT ' || tc.constraint_name || 
                ' UNIQUE (' || 
                string_agg(kcu.column_name, ', ' ORDER BY kcu.ordinal_position) || 
                ');' AS unique_statement
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
            WHERE tc.table_name = :table
                AND tc.constraint_type = 'UNIQUE'
            GROUP BY tc.table_name, tc.constraint_name
        ");
        $stmt->execute([':table' => $table]);
        $uniqueStatements = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($uniqueStatements as $unique) {
            $output .= $unique . "\n";
        }

        // ============================================
        // 5. FOREIGN KEYS
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT 
                'ALTER TABLE ONLY ' || tc.table_name || 
                ' ADD CONSTRAINT ' || tc.constraint_name || 
                ' FOREIGN KEY (' || 
                string_agg(kcu.column_name, ', ' ORDER BY kcu.ordinal_position) || 
                ') REFERENCES ' || ccu.table_name || 
                '(' || string_agg(ccu.column_name, ', ') || 
                ');' AS fk_statement
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
            JOIN information_schema.constraint_column_usage ccu
                ON ccu.constraint_name = tc.constraint_name
            WHERE tc.table_name = :table
                AND tc.constraint_type = 'FOREIGN KEY'
            GROUP BY tc.table_name, tc.constraint_name, ccu.table_name
        ");
        $stmt->execute([':table' => $table]);
        $fkStatements = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($fkStatements as $fk) {
            $output .= $fk . "\n";
        }

        // ============================================
        // 6. ÍNDICES
        // ============================================
        $stmt = $this->pdo->prepare("
            SELECT 
                'CREATE INDEX IF NOT EXISTS ' || i.relname || 
                ' ON ' || t.relname || 
                ' USING ' || am.amname || 
                ' (' || string_agg(a.attname, ', ' ORDER BY a.attnum) || 
                ');' AS index_statement
            FROM pg_index idx
            JOIN pg_class i ON idx.indexrelid = i.oid
            JOIN pg_class t ON idx.indrelid = t.oid
            JOIN pg_am am ON i.relam = am.oid
            JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(idx.indkey)
            WHERE t.relname = :table
                AND t.relnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')
                AND NOT idx.indisprimary
                AND NOT idx.indisunique
                AND a.attnum > 0
                AND NOT a.attisdropped
            GROUP BY i.relname, t.relname, am.amname
        ");
        $stmt->execute([':table' => $table]);
        $indexStatements = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($indexStatements as $idx) {
            $output .= $idx . "\n";
        }

        // ============================================
        // 7. SECUENCIA (AL FINAL, DESPUÉS DE CREATE TABLE)
        // ============================================
        if ($hasIdColumn) {
            $stmt = $this->pdo->prepare("
                SELECT pg_get_serial_sequence(:table, 'id') as seq_name
            ");
            $stmt->execute([':table' => $table]);
            $seqName = $stmt->fetchColumn();

            if ($seqName) {
                $stmtLast = $this->pdo->query("SELECT last_value FROM " . $seqName);
                $lastValue = $stmtLast->fetchColumn();

                $output .= "\n-- Secuencia\n";
                $output .= "CREATE SEQUENCE IF NOT EXISTS " . $seqName . ";\n";
                $output .= "ALTER SEQUENCE " . $seqName . " OWNED BY " . $table . ".id;\n";
                $output .= "ALTER TABLE " . $table . " ALTER COLUMN id SET DEFAULT nextval('" . $seqName . "');\n";
                if ($lastValue !== false) {
                    $output .= "SELECT setval('" . $seqName . "', " . (int)$lastValue . ", true);\n";
                }
            }
        }

        $output .= "\n";
        return $output;
    }

    /**
    * Obtener datos de una tabla en formato INSERT
    */
    private function getTableData($table): string
    {
        $output = "-- Datos de la tabla: " . $table . "\n\n";

        $stmt = $this->pdo->query("SELECT * FROM " . $table);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            $output .= "-- No hay datos en la tabla\n\n";
            return $output;
        }

        $columns = array_keys($rows[0]);
        $columnList = implode(', ', array_map(function($col) {
            return '"' . $col . '"';
        }, $columns));

        foreach ($rows as $row) {
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } elseif (is_bool($value)) {
                    $values[] = $value ? 'true' : 'false';
                } elseif (is_int($value) || is_float($value)) {
                    $values[] = $value;
                } else {
                    // ✅ Escapar strings correctamente
                    $escaped = str_replace("'", "''", $value);
                    $values[] = "'" . $escaped . "'";
                }
            }

            $output .= "INSERT INTO " . $table . " (" . $columnList . ") VALUES (" . implode(', ', $values) . ");\n";
        }

        $output .= "\n";
        return $output;
    }
    
    /**
     * Restaurar backup usando solo PHP (sin psql)
     * Corregido: añade schema public automáticamente
     */
    public function restoreBackup($filename, $cleanFirst = false, $dropAndRecreate = false): array
    {
        $safeName = basename($filename);
        $filepath = $this->backupDir . '/' . $safeName;

        if (!file_exists($filepath)) {
            return ['success' => false, 'message' => 'El archivo de backup no existe'];
        }

        if ($cleanFirst) {
            $cleanResult = $this->cleanDatabase();
            if (!$cleanResult['success']) {
                return $cleanResult;
            }
        }

        if ($dropAndRecreate) {
            $recreateResult = $this->dropAndRecreateDatabase();
            if (!$recreateResult['success']) {
                return $recreateResult;
            }
        }

        try {
            $sql = file_get_contents($filepath);
            if ($sql === false) {
                throw new Exception('No se pudo leer el archivo de backup');
            }

            // Agregar schema public
            $sql = "SET search_path TO public;\n\n" . $sql;
            $sql = preg_replace('/CREATE TABLE (?!public\.)/i', 'CREATE TABLE public.', $sql);
            $sql = preg_replace('/INSERT INTO (?!public\.)/i', 'INSERT INTO public.', $sql);
            $sql = preg_replace('/ALTER TABLE (?!public\.)/i', 'ALTER TABLE public.', $sql);
            $sql = preg_replace('/TRUNCATE TABLE (?!public\.)/i', 'TRUNCATE TABLE public.', $sql);
            $sql = preg_replace('/DROP TABLE (?!public\.)/i', 'DROP TABLE public.', $sql);

            $queries = $this->splitSqlQueries($sql);

            $totalQueries = count($queries);
            $executedQueries = 0;
            $ignoredQueries = 0;

            $this->pdo->beginTransaction();

            try {
                foreach ($queries as $index => $query) {
                    $query = trim($query);
                    if (empty($query)) {
                        continue;
                    }

                    $savepoint = 'sp_' . $index . '_' . uniqid();
                    $this->pdo->exec("SAVEPOINT $savepoint");

                    try {
                        $this->pdo->exec($query);
                        $executedQueries++;
                        $this->pdo->exec("RELEASE SAVEPOINT $savepoint");
                        
                    } catch (PDOException $e) {
                        $errorMsg = $e->getMessage();
                        
                        $ignorablePatterns = [
                            'already exists', 'duplicate key', 'does not exist',
                            'duplicate table', 'duplicate object', 'duplicate constraint',
                            '42P07', '23505', '42710', '42P06', '25P02'
                        ];
                        
                        $shouldIgnore = false;
                        foreach ($ignorablePatterns as $pattern) {
                            if (stripos($errorMsg, $pattern) !== false) {
                                $shouldIgnore = true;
                                break;
                            }
                        }
                        
                        if (strpos($errorMsg, 'relation') !== false && strpos($errorMsg, 'already exists') !== false) {
                            $shouldIgnore = true;
                        }
                        
                        if ($shouldIgnore) {
                            try {
                                $this->pdo->exec("ROLLBACK TO SAVEPOINT $savepoint");
                                $ignoredQueries++;
                            } catch (PDOException $rollbackError) {
                                error_log('Error en rollback: ' . $rollbackError->getMessage());
                                $this->pdo->exec("RELEASE SAVEPOINT $savepoint");
                            }
                        } else {
                            try {
                                $this->pdo->exec("ROLLBACK TO SAVEPOINT $savepoint");
                            } catch (PDOException $rollbackError) {
                                error_log('Error en rollback: ' . $rollbackError->getMessage());
                            }
                            throw new Exception($errorMsg);
                        }
                    }
                }

                $this->pdo->commit();

                $message = "Restauración completada: $executedQueries ejecutadas";
                if ($ignoredQueries > 0) {
                    $message .= ", $ignoredQueries ignoradas";
                }
                $message .= " de $totalQueries consultas";

                return ['success' => true, 'message' => $message];

            } catch (Exception $e) {
                try {
                    $this->pdo->rollBack();
                } catch (Exception $e2) {
                    error_log('Error en rollback final: ' . $e2->getMessage());
                }
                throw $e;
            }

        } catch (Exception $e) {
            return [
                'success' => false, 
                'message' => 'Error al restaurar: ' . $e->getMessage()
            ];
        }
    }


    /**
     * Dividir un archivo SQL en consultas individuales
     * Maneja comentarios y delimitadores
     */
    private function splitSqlQueries($sql): array
    {
        $queries = [];
        $currentQuery = '';
        $inString = false;
        $stringChar = '';
        $inComment = false;
        $commentType = '';
        $i = 0;
        $length = strlen($sql);

        while ($i < $length) {
            $char = $sql[$i];
            $nextChar = ($i + 1 < $length) ? $sql[$i + 1] : '';

            if (!$inString && !$inComment) {
                if ($char == '-' && $nextChar == '-') {
                    $inComment = true;
                    $commentType = 'line';
                    $i += 2;
                    continue;
                }
                if ($char == '/' && $nextChar == '*') {
                    $inComment = true;
                    $commentType = 'block';
                    $i += 2;
                    continue;
                }
            }

            if ($inComment && $commentType == 'block' && $char == '*' && $nextChar == '/') {
                $inComment = false;
                $commentType = '';
                $i += 2;
                continue;
            }

            if ($inComment && $commentType == 'line' && $char == "\n") {
                $inComment = false;
                $commentType = '';
                $i++;
                continue;
            }

            if ($inComment) {
                $i++;
                continue;
            }

            if (!$inString && ($char == "'" || $char == '"')) {
                $inString = true;
                $stringChar = $char;
                $currentQuery .= $char;
                $i++;
                continue;
            }

            if ($inString) {
                $currentQuery .= $char;
                if ($char == '\\' && $i + 1 < $length) {
                    $currentQuery .= $sql[$i + 1];
                    $i += 2;
                    continue;
                }
                if ($char == $stringChar && $nextChar == $stringChar) {
                    $currentQuery .= $sql[$i + 1];
                    $i += 2;
                    continue;
                }
                if ($char == $stringChar && ($i + 1 >= $length || $sql[$i + 1] != $stringChar)) {
                    $inString = false;
                    $stringChar = '';
                }
                $i++;
                continue;
            }

            if ($char == ';') {
                $currentQuery .= $char;
                $trimmed = trim($currentQuery);
                if (!empty($trimmed)) {
                    $queries[] = $trimmed;
                }
                $currentQuery = '';
                $i++;
                continue;
            }

            $currentQuery .= $char;
            $i++;
        }

        $trimmed = trim($currentQuery);
        if (!empty($trimmed)) {
            $queries[] = $trimmed;
        }

        return $queries;
    }

    /**
     * Limpiar todas las tablas (truncate)
     */
    public function cleanDatabase(): array
    {
        try {
            $tables = $this->getTables();

            if (empty($tables)) {
                return ['success' => true, 'message' => 'No hay tablas para limpiar'];
            }

            $this->pdo->exec('SET session_replication_role = replica;');

            $truncated = [];
            foreach ($tables as $table) {
                $this->pdo->exec('TRUNCATE TABLE ' . $table . ' CASCADE;');
                $truncated[] = $table;
            }

            $this->pdo->exec('SET session_replication_role = DEFAULT;');

            return [
                'success' => true, 
                'message' => 'Base de datos limpiada. Tablas truncadas: ' . implode(', ', $truncated)
            ];
        } catch (PDOException $e) {
            try {
                $this->pdo->exec('SET session_replication_role = DEFAULT;');
            } catch (Exception $e2) {
                // Ignorar
            }
            return ['success' => false, 'message' => 'Error al limpiar: ' . $e->getMessage()];
        }
    }

    /**
     * Eliminar y recrear la base de datos
     */
    public function dropAndRecreateDatabase(): array
    {
        try {
            $this->pdo = null;

            $dsn = "pgsql:host={$this->host};port={$this->port};dbname=postgres";
            $pdo = new PDO($dsn, $this->username, $this->password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $pdo->exec("
                SELECT pg_terminate_backend(pg_stat_activity.pid)
                FROM pg_stat_activity
                WHERE pg_stat_activity.datname = '{$this->database}'
                AND pid <> pg_backend_pid();
            ");

            $pdo->exec("DROP DATABASE IF EXISTS {$this->database};");
            $pdo->exec("CREATE DATABASE {$this->database} OWNER {$this->username};");

            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->database}";
            $this->pdo = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            return [
                'success' => true, 
                'message' => 'Base de datos eliminada y recreada exitosamente'
            ];

        } catch (PDOException $e) {
            return [
                'success' => false, 
                'message' => 'Error al eliminar/recrear: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Restaurar tablas específicas desde un backup - CON SAVEPOINT
     */
    public function restoreSpecificTables($filename, array $tables): array
    {
        if (empty($tables)) {
            return ['success' => false, 'message' => 'No se seleccionaron tablas'];
        }

        $safeName = basename($filename);
        $filepath = $this->backupDir . '/' . $safeName;

        if (!file_exists($filepath)) {
            return ['success' => false, 'message' => 'El archivo de backup no existe'];
        }

        try {
            $sql = file_get_contents($filepath);
            if ($sql === false) {
                throw new Exception('No se pudo leer el archivo de backup');
            }

            // ============================================
            // 1. AGREGAR SCHEMA PUBLIC
            // ============================================
            $sql = "SET search_path TO public;\n\n" . $sql;

            // ============================================
            // 2. EXTRAER SOLO LAS TABLAS SELECCIONADAS
            // ============================================
            $lines = explode("\n", $sql);
            $filteredSql = '';
            $inTargetTable = false;
            $tableFound = false;

            foreach ($lines as $line) {
                // Verificar si la línea contiene una tabla objetivo
                $lineLower = strtolower($line);
                foreach ($tables as $table) {
                    $tableLower = strtolower($table);
                    if (strpos($lineLower, 'create table ' . $tableLower) !== false || 
                        strpos($lineLower, 'create table public.' . $tableLower) !== false ||
                        strpos($lineLower, 'insert into ' . $tableLower) !== false ||
                        strpos($lineLower, 'insert into public.' . $tableLower) !== false ||
                        strpos($lineLower, 'alter table ' . $tableLower) !== false ||
                        strpos($lineLower, 'alter table public.' . $tableLower) !== false) {
                        $inTargetTable = true;
                        $tableFound = true;
                        break;
                    }
                }

                if ($inTargetTable) {
                    $filteredSql .= $line . "\n";
                    // Si la línea termina en ; y no es un comentario, salir del modo "en tabla"
                    if (strpos($line, ';') !== false && strpos($line, '--') === false) {
                        $inTargetTable = false;
                    }
                }
            }

            if (empty(trim($filteredSql))) {
                return [
                    'success' => false, 
                    'message' => 'No se encontraron datos para las tablas seleccionadas en el backup'
                ];
            }

            // ============================================
            // 3. LIMPIAR TABLAS SELECCIONADAS
            // ============================================
            try {
                $this->pdo->exec('SET session_replication_role = replica;');

                foreach ($tables as $table) {
                    try {
                        $this->pdo->exec('TRUNCATE TABLE public.' . $table . ' CASCADE;');
                    } catch (PDOException $e) {
                        // Si la tabla no existe, ignorar
                        if (strpos($e->getMessage(), 'does not exist') !== false) {
                            continue;
                        }
                        throw $e;
                    }
                }

                $this->pdo->exec('SET session_replication_role = DEFAULT;');
            } catch (PDOException $e) {
                return ['success' => false, 'message' => 'Error al limpiar tablas: ' . $e->getMessage()];
            }

            // ============================================
            // 4. EJECUTAR CONSULTAS CON SAVEPOINT
            // ============================================
            $queries = $this->splitSqlQueries($filteredSql);
            $totalQueries = count($queries);
            $executedQueries = 0;
            $ignoredQueries = 0;
            $errors = [];

            // Iniciar transacción
            $this->pdo->beginTransaction();

            try {
                foreach ($queries as $index => $query) {
                    $query = trim($query);
                    if (empty($query)) {
                        continue;
                    }

                    // ============================================
                    // CREAR SAVEPOINT PARA CADA CONSULTA
                    // ============================================
                    $savepoint = 'sp_' . $index . '_' . uniqid();
                    $this->pdo->exec("SAVEPOINT $savepoint");

                    try {
                        $this->pdo->exec($query);
                        $executedQueries++;
                        $this->pdo->exec("RELEASE SAVEPOINT $savepoint");

                    } catch (PDOException $e) {
                        $errorMsg = $e->getMessage();

                        // ============================================
                        // VERIFICAR SI EL ERROR ES IGNORABLE
                        // ============================================
                        $ignorablePatterns = [
                            'already exists',           // Tabla ya existe
                            'duplicate key',            // Clave duplicada
                            'does not exist',           // Dependencia no existe
                            'duplicate table',          // Tabla duplicada
                            'duplicate object',         // Objeto duplicado
                            'duplicate constraint',     // Constraint duplicado
                            '42P07',                    // duplicate table
                            '23505',                    // duplicate key
                            '42710',                    // duplicate object
                            '42P06',                    // duplicate schema
                            '25P02',                    // transaction aborted
                        ];

                        $shouldIgnore = false;
                        foreach ($ignorablePatterns as $pattern) {
                            if (stripos($errorMsg, $pattern) !== false) {
                                $shouldIgnore = true;
                                break;
                            }
                        }

                        if ($shouldIgnore) {
                            // ============================================
                            // REVERTIR SOLO ESTA CONSULTA
                            // ============================================
                            try {
                                $this->pdo->exec("ROLLBACK TO SAVEPOINT $savepoint");
                                $ignoredQueries++;
                            } catch (PDOException $rollbackError) {
                                // Si el rollback falla, la transacción está corrupta
                                $errors[] = 'Error en rollback: ' . $rollbackError->getMessage();
                            }
                        } else {
                            // ============================================
                            // ERROR NO IGNORABLE - REVERTIR TODO
                            // ============================================
                            $this->pdo->exec("ROLLBACK TO SAVEPOINT $savepoint");
                            throw new Exception($errorMsg);
                        }
                    }
                }

                // ============================================
                // CONFIRMAR TRANSACCIÓN
                // ============================================
                $this->pdo->commit();

                $message = "Tablas restauradas exitosamente: $executedQueries consultas ejecutadas";
                if ($ignoredQueries > 0) {
                    $message .= ", $ignoredQueries ignoradas (ya existían)";
                }

                return [
                    'success' => true, 
                    'message' => $message
                ];

            } catch (Exception $e) {
                // Revertir todo en caso de error grave
                try {
                    $this->pdo->rollBack();
                } catch (Exception $e2) {
                    // Si el rollback falla, no podemos hacer más
                    error_log('Error en rollback: ' . $e2->getMessage());
                }
                throw $e;
            }

        } catch (Exception $e) {
            return [
                'success' => false, 
                'message' => 'Error al restaurar tablas específicas: ' . $e->getMessage()
            ];
        }
    }
    

    /**
     * Listar backups disponibles
     */
    public function listBackups(): array
    {
        $backups = [];
        $files = glob($this->backupDir . '/*.sql');

        if ($files !== false) {
            foreach ($files as $file) {
                $backups[] = [
                    'name' => basename($file),
                    'size' => $this->formatBytes(filesize($file)),
                    'date' => date('Y-m-d H:i:s', filemtime($file)),
                    'timestamp' => filemtime($file)
                ];
            }
        }

        usort($backups, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return $backups;
    }

    /**
     * Descargar backup
     */
    public function downloadBackup($filename): bool
    {
        $safeName = basename($filename);
        $filepath = $this->backupDir . '/' . $safeName;

        if (file_exists($filepath)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            header('Content-Length: ' . filesize($filepath));
            readfile($filepath);
            return true;
        }

        return false;
    }

    /**
     * Eliminar backup
     */
    public function deleteBackup($filename): bool
    {
        $safeName = basename($filename);
        $filepath = $this->backupDir . '/' . $safeName;

        if (file_exists($filepath)) {
            return unlink($filepath);
        }

        return false;
    }

    /**
     * Formatear bytes
     */
    private function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

// ============================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================
$host = 'localhost';
$port = '5433';
$database = 'secure_system';
$username = 'postgres';
$password = 'ocarina1234';

$backup = new PostgreSQLBackup($host, $port, $database, $username, $password, 'backups');

$message = '';
$messageType = 'info';

// ============================================
// PROCESAR ACCIONES DEL FORMULARIO
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'test_connection') {
            $r = $backup->testConnection();
            $message = $r['message'];
            $messageType = $r['success'] ? 'success' : 'danger';
        }

        if ($action === 'create_backup') {
            $selectedTables = $_POST['tables'] ?? [];
            if (!is_array($selectedTables)) {
                $selectedTables = [];
            }
            $onlyStructure = isset($_POST['only_structure']);

            $r = $backup->backupDatabase(
                $_POST['custom_name'] ?? null,
                $selectedTables,
                $onlyStructure
            );
            $message = $r['message'];
            $messageType = $r['success'] ? 'success' : 'danger';
        }

        if ($action === 'restore_backup' && !empty($_POST['backup_file'])) {
            $cleanFirst = isset($_POST['clean_first']);
            $dropRecreate = isset($_POST['drop_recreate']);
            
            $r = $backup->restoreBackup(
                $_POST['backup_file'],
                $cleanFirst,
                $dropRecreate
            );
            $message = $r['message'];
            $messageType = $r['success'] ? 'success' : 'danger';
        }

        if ($action === 'restore_specific_tables' && !empty($_POST['backup_file'])) {
            $selectedTables = $_POST['restore_tables'] ?? [];
            if (!is_array($selectedTables) || empty($selectedTables)) {
                $message = 'Selecciona al menos una tabla para restaurar';
                $messageType = 'warning';
            } else {
                $r = $backup->restoreSpecificTables($_POST['backup_file'], $selectedTables);
                $message = $r['message'];
                $messageType = $r['success'] ? 'success' : 'danger';
            }
        }

        if ($action === 'clean_database') {
            if (!isset($_POST['confirm_clean'])) {
                $message = 'Debes confirmar la limpieza de la base de datos';
                $messageType = 'warning';
            } else {
                $r = $backup->cleanDatabase();
                $message = $r['message'];
                $messageType = $r['success'] ? 'success' : 'danger';
            }
        }

        if ($action === 'delete_backup' && !empty($_POST['backup_file'])) {
            $ok = $backup->deleteBackup($_POST['backup_file']);
            $message = $ok ? 'Backup eliminado correctamente' : 'No se pudo eliminar';
            $messageType = $ok ? 'success' : 'danger';
        }

        if ($action === 'download_backup' && !empty($_POST['backup_file'])) {
            $backup->downloadBackup($_POST['backup_file']);
            exit;
        }
    }
}

$tables = $backup->getTables();
$backups = $backup->listBackups();
$conn = $backup->testConnection();

// ============================================
// INCLUIR VISTAS
// ============================================
require_once __DIR__ . '/vistas/parte_superior.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Backup y Restauración</h1>
        <span class="badge badge-warning">Solo Administradores</span>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show shadow-sm">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Tarjeta: Estado de conexión -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-<?php echo $conn['success'] ? 'success' : 'danger'; ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-<?php echo $conn['success'] ? 'success' : 'danger'; ?> text-uppercase mb-1">
                        Conexión
                    </div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?php echo $conn['success'] ? '✅ Conectado' : '❌ Sin conexión'; ?>
                    </div>
                    <div class="mt-3">
                        <div class="small text-gray-600">Host: <?php echo htmlspecialchars($host); ?></div>
                        <div class="small text-gray-600">BD: <?php echo htmlspecialchars($database); ?></div>
                        <div class="small text-gray-600">Puerto: <?php echo htmlspecialchars($port); ?></div>
                    </div>
                    <div class="mt-3">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="action" value="test_connection">
                            <button type="submit" class="btn btn-primary btn-user btn-block">
                                <i class="fas fa-sync-alt mr-2"></i> Probar conexión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjeta: Tablas -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Tablas</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($tables); ?></div>
                    <div class="mt-3 text-gray-600 small">
                        <?php echo !empty($tables) ? htmlspecialchars(implode(', ', array_slice($tables, 0, 5))) : 'Sin tablas'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjeta: Backups -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Backups</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($backups); ?></div>
                    <div class="mt-3 text-gray-600">Archivos disponibles para restaurar</div>
                </div>
            </div>
        </div>

        <!-- Backup: Crear -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-database mr-2"></i> Crear backup
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="create_backup">
                        
                        <div class="form-group">
                            <input type="text" class="form-control" name="custom_name" 
                                   placeholder="Nombre opcional del archivo (ej: backup_semanal)">
                            <small class="text-muted">Si se deja vacío, se usará la fecha y hora</small>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="only_structure" name="only_structure">
                                <label class="custom-control-label" for="only_structure">
                                    Solo estructura (sin datos)
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Seleccionar tablas (opcional)</label>
                            <div class="border rounded p-3" style="max-height: 220px; overflow-y: auto;">
                                <?php if (!empty($tables)): ?>
                                    <?php foreach ($tables as $table): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="tables[]" value="<?php echo htmlspecialchars($table); ?>" 
                                                   id="tbl_<?php echo htmlspecialchars($table); ?>">
                                            <label class="form-check-label" for="tbl_<?php echo htmlspecialchars($table); ?>">
                                                <?php echo htmlspecialchars($table); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-gray-600">No hay tablas para seleccionar.</div>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">Deja vacío para backup completo</small>
                        </div>

                        <button type="submit" class="btn btn-success btn-user btn-block">
                            <i class="fas fa-cloud-upload-alt mr-2"></i> Generar backup
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Backup: Restaurar -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-undo-alt mr-2"></i> Restaurar backup
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="restore_backup">
                        
                        <div class="form-group">
                            <label>Seleccionar archivo</label>
                            <select name="backup_file" class="form-control" required>
                                <option value="">Selecciona un backup</option>
                                <?php foreach ($backups as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b['name']); ?>">
                                        <?php echo htmlspecialchars($b['name']); ?> (<?php echo $b['size']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="clean_first" name="clean_first">
                                <label class="custom-control-label text-danger" for="clean_first">
                                    ⚠️ Limpiar BD antes de restaurar (TRUNCATE)
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="drop_recreate" name="drop_recreate">
                                <label class="custom-control-label text-danger" for="drop_recreate">
                                    ⚠️ Eliminar y recrear BD (DROP/CREATE)
                                </label>
                            </div>
                            <small class="text-danger">¡Esto eliminará TODOS los datos!</small>
                        </div>

                        <button type="submit" class="btn btn-warning btn-user btn-block">
                            <i class="fas fa-undo-alt mr-2"></i> Restaurar backup
                        </button>
                    </form>
                </div>
            </div>

            <!-- Restaurar tablas específicas -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-table mr-2"></i> Restaurar tablas específicas
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="restore_specific_tables">
                        
                        <div class="form-group">
                            <label>Seleccionar archivo</label>
                            <select name="backup_file" class="form-control" required>
                                <option value="">Selecciona un backup</option>
                                <?php foreach ($backups as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b['name']); ?>">
                                        <?php echo htmlspecialchars($b['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Seleccionar tablas a restaurar</label>
                            <div class="border rounded p-3" style="max-height: 150px; overflow-y: auto;">
                                <?php if (!empty($tables)): ?>
                                    <?php foreach ($tables as $table): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="restore_tables[]" value="<?php echo htmlspecialchars($table); ?>" 
                                                   id="rtbl_<?php echo htmlspecialchars($table); ?>">
                                            <label class="form-check-label" for="rtbl_<?php echo htmlspecialchars($table); ?>">
                                                <?php echo htmlspecialchars($table); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-gray-600">No hay tablas disponibles.</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-info btn-user btn-block">
                            <i class="fas fa-table mr-2"></i> Restaurar tablas seleccionadas
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Limpiar BD -->
        <div class="col-12 mb-4">
            <div class="card shadow mb-4 border-left-danger">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-danger">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Zona de riesgo - Limpieza de BD
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post" onsubmit="return confirm('¿Estás seguro de limpiar TODA la base de datos? Esta acción no se puede deshacer.');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="clean_database">
                        
                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="confirm_clean" name="confirm_clean" required>
                                <label class="custom-control-label text-danger font-weight-bold" for="confirm_clean">
                                    Confirmo que quiero ELIMINAR TODOS LOS DATOS de la base de datos
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger btn-user btn-block">
                            <i class="fas fa-trash-alt mr-2"></i> Limpiar toda la base de datos
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista de backups -->
        <div class="col-12 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list mr-2"></i> Backups disponibles
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($backups)): ?>
                        <div class="text-gray-600 text-center py-4">
                            <i class="fas fa-database fa-3x mb-3 d-block text-muted"></i>
                            No hay backups creados.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="backupsTable">
                                <thead>
                                    <tr>
                                        <th>Archivo</th>
                                        <th>Fecha</th>
                                        <th>Tamaño</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $b): ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-file-archive text-primary mr-2"></i>
                                                <?php echo htmlspecialchars($b['name']); ?>
                                            </td>
                                            <td><?php echo $b['date']; ?></td>
                                            <td><?php echo $b['size']; ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <form method="post" class="d-inline mr-1">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="action" value="download_backup">
                                                        <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($b['name']); ?>">
                                                        <button type="submit" class="btn btn-success" title="Descargar">
                                                            <i class="fas fa-download"></i>
                                                        </button>
                                                    </form>
                                                    <form method="post" class="d-inline" 
                                                          onsubmit="return confirm('¿Eliminar este backup?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="action" value="delete_backup">
                                                        <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($b['name']); ?>">
                                                        <button type="submit" class="btn btn-danger" title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/vistas/parte_inferior.php';
require_once __DIR__ . '/session_watch.php';
?>