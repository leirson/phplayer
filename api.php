<?php
/**
 * REST API Principal - Subsonic PHP Web Player
 */
header("Access-Control-Allow-Origin: *", true);
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS", true);
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Range, X-Username", true);
header("Access-Control-Expose-Headers: Content-Range, Content-Length, Accept-Ranges", true);
header("Access-Control-Allow-Private-Network: true", true);

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(204);
    exit(0);
}

// Iniciar buffer de saída para evitar que qualquer whitespace, aviso de extensão ou erro PHP corrompa as respostas JSON
if (!ob_get_level()) {
    @ob_start();
}

// Habilitar relato de erros para poder tratá-los no callback global e transparente
@error_reporting(E_ALL);
@ini_set('display_errors', 0); // Não imprimir avisos crus para evitar corromper o JSON
@set_time_limit(0);
@ini_set('max_execution_time', 0);
@ini_set('memory_limit', '512M');

if (!function_exists('exitWithJsonError')) {
    function exitWithJsonError($msg, $statusCode = 200) {
        // Limpar qualquer saída anterior que possa ter vazado para o buffer
        while (ob_get_level()) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        // Mantemos 200 por padrão para evitar que servidores Nginx/Apache/cPanel descartem o corpo JSON em favor de tela de erro genérica HTML vazia
        if ($statusCode !== 200 && $statusCode !== 500) {
            http_response_code($statusCode);
        }
        $payload = ['error' => $msg, 'success' => false];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $clean_msg = preg_replace('/[^\x20-\x7E\s]/', '?', $msg);
            $json = '{"error":"' . addslashes($clean_msg) . '","success":false}';
        }
        exit($json);
    }
}

// Polyfills de funções do PHP 8 para compatibilidade com servidores locais de PHP antigos (PHP 7.4 ou anterior)
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return $needle !== '' && strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return (string)$needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        return $needle !== '' && substr($haystack, -strlen($needle)) === $needle;
    }
}

set_exception_handler(function ($exception) {
    $msg = 'Exceção não tratada no servidor PHP: ' . $exception->getMessage() . ' (' . basename($exception->getFile()) . ':' . $exception->getLine() . ')';
    @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . $msg . "
", FILE_APPEND);
    exitWithJsonError($msg);
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    // Não interromper a execução para avisos, notices ou deprecações
    if (in_array($severity, [E_NOTICE, E_USER_NOTICE, E_DEPRECATED, E_USER_DEPRECATED, E_WARNING, E_USER_WARNING])) {
        @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . "Aviso PHP ($severity): $message (" . basename($file) . ":$line)\n", FILE_APPEND);
        return false;
    }
    $msg = 'Erro de execução no PHP: ' . $message . ' (' . basename($file) . ':' . $line . ')';
    @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . $msg . "\n", FILE_APPEND);
    exitWithJsonError($msg);
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $msg = 'ERRO FATAL PHP: ' . $error['message'] . ' (' . basename($error['file']) . ':' . $error['line'] . ')';
        @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . $msg . "
", FILE_APPEND);
        exitWithJsonError($msg);
    }
});

require_once 'config.php';
if (!defined('UPLOAD_DIR')) define('UPLOAD_DIR', __DIR__ . '/uploads/');
if (!defined('IMAGES_DIR')) define('IMAGES_DIR', __DIR__ . '/images/');

foreach ([UPLOAD_DIR, IMAGES_DIR] as $dirPathCheck) {
    if (!file_exists($dirPathCheck)) {
        @mkdir($dirPathCheck, 0755, true);
    }
}
header('Content-Type: application/json; charset=utf-8');

try {
    // Garantir a estrutura das tabelas do banco de dados (Auto-Migration completa)
    try {
        if (isset($pdo) && $pdo instanceof PDO) {
            // Criar tabelas se não existirem
            $pdo->exec("CREATE TABLE IF NOT EXISTS users (
              id int(11) NOT NULL AUTO_INCREMENT,
              username varchar(50) NOT NULL UNIQUE,
              password varchar(255) NOT NULL,
              role varchar(20) DEFAULT 'ouvinte',
              theme varchar(30) DEFAULT 'default',
              created_at datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            try { @$pdo->exec("ALTER TABLE users ADD COLUMN sidebarBg varchar(100) DEFAULT ''"); } catch(Exception $e) {}
            try { @$pdo->exec("ALTER TABLE users ADD COLUMN footerBg varchar(100) DEFAULT ''"); } catch(Exception $e) {}
            try { @$pdo->exec("ALTER TABLE users ADD COLUMN topBg varchar(100) DEFAULT ''"); } catch(Exception $e) {}
            try { @$pdo->exec("ALTER TABLE users ADD COLUMN can_download tinyint(1) DEFAULT 1"); } catch(Exception $e) {}
            try { @$pdo->exec("ALTER TABLE users ADD COLUMN can_share tinyint(1) DEFAULT 1"); } catch(Exception $e) {}
                try { @$pdo->exec("ALTER TABLE users ADD COLUMN dashboardLimit int(11) DEFAULT 50"); } catch(Exception $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS songs (
              id int(11) NOT NULL AUTO_INCREMENT,
              title varchar(255) NOT NULL,
              artist varchar(255) DEFAULT 'Artista Desconhecido',
              album varchar(255) DEFAULT 'Álbum Desconhecido',
              genre varchar(100) DEFAULT 'Desconhecido',
              file_name varchar(255) NOT NULL,
              file_size bigint(20) NOT NULL,
              duration int(11) DEFAULT 180,
              cover_url varchar(500) DEFAULT NULL,
              created_at datetime DEFAULT CURRENT_TIMESTAMP,
              play_count int(11) DEFAULT 0,
              last_played datetime DEFAULT NULL,
              album_year varchar(10) DEFAULT NULL,
              album_type varchar(50) DEFAULT 'album',
              track_number int(11) DEFAULT NULL,
              PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS playlists (
              id int(11) NOT NULL AUTO_INCREMENT,
              name varchar(100) NOT NULL,
              username varchar(50) NOT NULL,
              created_at datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS playlist_songs (
              playlist_id int(11) NOT NULL,
              song_id int(11) NOT NULL,
              position int(11) NOT NULL,
              PRIMARY KEY (playlist_id,song_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS favorites (
              username varchar(50) NOT NULL,
              song_id int(11) NOT NULL,
              PRIMARY KEY (username,song_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS play_logs (
              id int(11) NOT NULL AUTO_INCREMENT,
              username varchar(50) NOT NULL,
              song_id int(11) NOT NULL,
              played_at datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
              setting_key varchar(100) NOT NULL,
              setting_value text DEFAULT NULL,
              PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
              artist varchar(255) NOT NULL,
              artist_photo varchar(1000) DEFAULT NULL,
              bio text DEFAULT NULL,
              PRIMARY KEY (artist)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS radios (
              id varchar(50) NOT NULL,
              name varchar(255) NOT NULL,
              url varchar(500) NOT NULL,
              resolved_url varchar(500) DEFAULT NULL,
              created_at datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS shares (
                share_hash VARCHAR(100) PRIMARY KEY,
                target_type VARCHAR(50),
                target_id VARCHAR(500),
                target_name VARCHAR(255),
                created_by VARCHAR(50) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            // Garantir colunas em shares caso a tabela já existisse de versões anteriores
            try {
                $shareCols = $pdo->query("SHOW COLUMNS FROM `shares`");
                $existingCols = $shareCols ? $shareCols->fetchAll(PDO::FETCH_COLUMN) : [];
                if (!empty($existingCols)) {
                    if (!in_array('created_by', $existingCols)) {
                        $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL");
                    }
                    if (!in_array('expires_at', $existingCols)) {
                        $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL");
                    }
                    if (!in_array('target_name', $existingCols)) {
                        $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL");
                    }
                }
            } catch (Throwable $th) {
                try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL"); } catch (Throwable $e) {}
                try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL"); } catch (Throwable $e) {}
                try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
            }

            // Garantir coluna theme
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN theme VARCHAR(30) DEFAULT 'default'");
            } catch (Exception $theme_ex) {
                // Ignora se já existir
            }

            // Garantir colunas de estatísticas e metadados adicionais em TODAS as tabelas de músicas
            try {
                if (function_exists('get_songs_tables')) {
                    $songColsToEnsure = [
                        "play_count INT DEFAULT 0",
                        "last_played DATETIME DEFAULT NULL",
                        "album_year VARCHAR(10) DEFAULT NULL",
                        "album_type VARCHAR(50) DEFAULT 'album'",
                        "track_number INT DEFAULT NULL"
                    ];
                    foreach (get_songs_tables($pdo) as $st) {
                        foreach ($songColsToEnsure as $colDef) {
                            try { $pdo->exec("ALTER TABLE `" . $st . "` ADD COLUMN " . $colDef); } catch (Exception $ex) {}
                        }
                    }
                }
            } catch (Exception $col_ex) {}

            // Inserir usuários padrão se tabela users estiver vazia
            $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            if ($userCount == 0) {
                $pdo->exec("INSERT INTO users (id, username, password, role) VALUES
                (1, 'admin', '\$2y\$10\$m.1eNSRiMtmn.9RvSqJL/.sRfFdcFlgv36RrpGkNfzR5F7LaA1C42', 'admin'),
                (2, 'ouvinte', '\$2y\$10\$X10Q4Ac4vmEgRpyWM2ok1./0gKGk6d3QXpeHE4c0YcD1rZ/VxGEKe', 'ouvinte')
                ON DUPLICATE KEY UPDATE username = username;");
            }
        }
    } catch (Exception $e) {
        @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . "Erro Auto-Migration: " . $e->getMessage() . "
", FILE_APPEND);
    }

    // Helpers centralizados para log individual de cada pasta de mídia (Músicas, Vídeos/Shows e Clipes)
    if (!function_exists('phplayer_get_media_log_meta')) {
        function phplayer_get_media_log_meta($type = 'music') {
            $norm = strtolower(trim((string)$type));
            if ($norm === 'videos' || $norm === 'shows') {
                return [
                    'key' => 'shows',
                    'label' => 'Vídeos / Shows',
                    'file_name' => 'shows_scan.log',
                    'file' => __DIR__ . '/shows_scan.log',
                    'header' => '=== INICIALIZANDO VARREDURA DA PASTA DE VÍDEOS / SHOWS ==='
                ];
            }
            if ($norm === 'clipes' || $norm === 'clips') {
                return [
                    'key' => 'clips',
                    'label' => 'Clipes',
                    'file_name' => 'clips_scan.log',
                    'file' => __DIR__ . '/clips_scan.log',
                    'header' => '=== INICIALIZANDO VARREDURA DA PASTA DE CLIPES ==='
                ];
            }
            return [
                'key' => 'music',
                'label' => 'Músicas (music)',
                'file_name' => 'music_scan.log',
                'file' => __DIR__ . '/music_scan.log',
                'header' => '=== INICIALIZANDO VARREDURA COMPLETA ==='
            ];
        }
    }

    if (!function_exists('phplayer_write_media_log')) {
        function phplayer_write_media_log($type, $message, $clear = false, $headerTitle = null) {
            $meta = phplayer_get_media_log_meta($type);
            $logFile = $meta['file'];
            $ts = date('[Y-m-d H:i:s] ');
            if ($clear) {
                $hdr = ($headerTitle !== null && $headerTitle !== '') ? $headerTitle : $meta['header'];
                $initial = $ts . $hdr . "\n";
                if ($message !== '') {
                    $initial .= $ts . $message . "\n";
                }
                @file_put_contents($logFile, $initial);
            } else {
                @file_put_contents($logFile, $ts . $message . "\n", FILE_APPEND);
            }
        }
    }

    // Helper para log de sincronização de musicas (mantém compatibilidade com chamadas legadas)
    if (!function_exists('write_scan_log')) {
        function write_scan_log($message, $clear = false) {
            phplayer_write_media_log('music', $message, $clear);
        }
    }

    // Helper para buscar tabelas de musicas particionadas (songs, songs_1, songs_2, etc)
    if (!function_exists('get_songs_tables')) {
        function get_songs_tables($pdo) {
            try {
                $stmt = $pdo->query("SHOW TABLES");
                $tables = [];
                if ($stmt) {
                    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                        $tblName = $row[0];
                        if ($tblName === 'songs' || preg_match('/^songs_([0-9]+)$/', $tblName)) {
                            $tables[] = $tblName;
                        }
                    }
                }
                if (empty($tables)) {
                    $tables[] = 'songs';
                }
                usort($tables, function($a, $b) {
                    if ($a === 'songs') return -1;
                    if ($b === 'songs') return 1;
                    $numA = intval(substr($a, 6));
                    $numB = intval(substr($b, 6));
                    return $numA <=> $numB;
                });
                return $tables;
            } catch (Exception $e) {
                return ['songs'];
            }
        }
    }

    if (!function_exists('get_song_table_by_id')) {
        function get_song_table_by_id($pdo, $id) {
            $tables = get_songs_tables($pdo);
            foreach ($tables as $t) {
                try {
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM `" . $t . "` WHERE id = ?");
                    $chk->execute([$id]);
                    if (intval($chk->fetchColumn()) > 0) {
                        return $t;
                    }
                } catch (Exception $e) {}
            }
            return 'songs';
        }
    }

    if (!function_exists('get_songs_count')) {
        function get_songs_count($pdo, $where = null, $params = []) {
            $tables = get_songs_tables($pdo);
            $total = 0;
            foreach ($tables as $t) {
                try {
                    $sql = "SELECT COUNT(*) FROM `" . $t . "`";
                    if ($where) {
                        $sql .= " WHERE " . $where;
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $total += intval($stmt->fetchColumn());
                } catch (Exception $e) {}
            }
            return $total;
        }
    }

    if (!function_exists('get_insert_song_table')) {
        function get_insert_song_table($pdo) {
            $tables = get_songs_tables($pdo);
            $activeTable = end($tables);
            if (!$activeTable) {
                $activeTable = 'songs';
            }
            
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM `" . $activeTable . "`");
                $count = intval($stmt->fetchColumn());
            } catch (Exception $e) {
                $count = 0;
            }
            
            if ($count >= 1000) {
                if ($activeTable === 'songs') {
                    $nextIndex = 1;
                } else {
                    preg_match('/^songs_([0-9]+)$/', $activeTable, $matches);
                    $nextIndex = intval($matches[1] ?? 0) + 1;
                }
                $newTable = "songs_" . $nextIndex;
                
                // Calcula o próximo AUTO_INCREMENT global
                $maxId = 0;
                foreach ($tables as $t) {
                    try {
                        $mVal = intval($pdo->query("SELECT COALESCE(MAX(id), 0) FROM `" . $t . "`")->fetchColumn());
                        if ($mVal > $maxId) {
                            $maxId = $mVal;
                        }
                    } catch (Exception $e) {}
                }
                $nextAutoInc = $maxId + 1;
                
                try {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS `" . $newTable . "` (
                      `id` int(11) NOT NULL AUTO_INCREMENT,
                      `title` varchar(255) NOT NULL,
                      `artist` varchar(255) DEFAULT 'Artista Desconhecido',
                      `album` varchar(255) DEFAULT 'Álbum Desconhecido',
                      `genre` varchar(100) DEFAULT 'Desconhecido',
                      `file_name` varchar(255) NOT NULL,
                      `file_size` bigint(20) NOT NULL,
                      `duration` int(11) DEFAULT 180,
                      `cover_url` varchar(500) DEFAULT NULL,
                      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                      `play_count` INT DEFAULT 0,
                      `last_played` DATETIME DEFAULT NULL,
                      `album_year` VARCHAR(10) DEFAULT NULL,
                      `album_type` VARCHAR(50) DEFAULT 'album',
                      `track_number` INT DEFAULT NULL,
                      PRIMARY KEY (id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=" . $nextAutoInc . ";");
                    
                    return $newTable;
                } catch (Exception $e) {
                    @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . "Erro ao criar tabela particionada " . $newTable . ": " . $e->getMessage() . "
", FILE_APPEND);
                }
            }
            
            return $activeTable;
        }
    }

    // --- Helpers de detecção e remoção de músicas duplicadas no banco ---
    if (!function_exists('phplayer_dedup_ascii')) {
        function phplayer_dedup_ascii($str) {
            $s = trim((string)$str);
            if ($s === '') return '';
            if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
                if (function_exists('mb_convert_encoding')) {
                    $conv = @mb_convert_encoding($s, 'UTF-8', 'Windows-1252,ISO-8859-1');
                    if (is_string($conv) && $conv !== '') $s = $conv;
                }
            }
            if (class_exists('Normalizer')) {
                $n = @Normalizer::normalize($s, Normalizer::FORM_C);
                if (is_string($n) && $n !== '') $s = $n;
            }
            static $map = [
                'Á'=>'a','À'=>'a','Â'=>'a','Ã'=>'a','Ä'=>'a','Å'=>'a','á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a',
                'Ç'=>'c','ç'=>'c',
                'É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
                'Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
                'Ñ'=>'n','ñ'=>'n',
                'Ó'=>'o','Ò'=>'o','Ô'=>'o','Õ'=>'o','Ö'=>'o','Ø'=>'o','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ø'=>'o',
                'Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
                'Ý'=>'y','Ÿ'=>'y','ý'=>'y','ÿ'=>'y',
                'Æ'=>'ae','æ'=>'ae','Œ'=>'oe','œ'=>'oe','ß'=>'ss'
            ];
            $s = strtr($s, $map);
            $s = strtolower($s);
            return $s;
        }
    }

    if (!function_exists('phplayer_dedup_norm_path')) {
        function phplayer_dedup_norm_path($path) {
            $s = trim((string)$path);
            if ($s === '') return '';
            if (strpos($s, '%') !== false) {
                $dec = rawurldecode($s);
                if ($dec !== '') $s = $dec;
            }
            $s = str_replace('\\', '/', $s);
            $s = preg_replace('#/+#', '/', $s);
            while (strpos($s, './') === 0) {
                $s = substr($s, 2);
            }
            $s = ltrim($s, '/');
            if (stripos($s, 'music/') === 0) {
                $s = substr($s, 6);
            }
            return phplayer_dedup_ascii($s);
        }
    }

    if (!function_exists('phplayer_dedup_norm_artist')) {
        function phplayer_dedup_norm_artist($artist, $fileName = '') {
            $raw = trim((string)$artist);
            if ($raw === '' || (function_exists('phplayer_is_unknown_artist') && phplayer_is_unknown_artist($raw))) {
                if ($fileName !== '' && function_exists('phplayer_extract_artist_from_path')) {
                    $fromPath = phplayer_extract_artist_from_path($fileName, true);
                    if ($fromPath !== '') {
                        $raw = $fromPath;
                    }
                }
            }
            $s = phplayer_dedup_ascii($raw);
            $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
            return trim(preg_replace('/\s+/', ' ', (string)$s));
        }
    }

    if (!function_exists('phplayer_dedup_norm_album')) {
        function phplayer_dedup_norm_album($album) {
            $s = phplayer_dedup_ascii($album);
            // Remover prefixos/sufixos de ano do álbum (ex.: "1986 - Dois", "[1986] Dois", "Dois (1986)")
            $s = preg_replace('/^\s*[\(\[]?\s*(?:19|20)\d{2}\s*[\)\]]?\s*[-_.\s]+/', '', $s);
            $s = preg_replace('/\s*[-_.\s]*[\(\[]\s*(?:19|20)\d{2}\s*[\)\]]\s*$/', '', $s);
            $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
            return trim(preg_replace('/\s+/', ' ', (string)$s));
        }
    }

    if (!function_exists('phplayer_dedup_is_generic_album')) {
        function phplayer_dedup_is_generic_album($albumNorm) {
            static $generics = [
                '', 'single', 'singles', 'album desconhecido', 'unknown album',
                'unknown', 'desconhecido', 'sem album', 'local scan', 'upload', 'uploads', 'music'
            ];
            return in_array((string)$albumNorm, $generics, true);
        }
    }

    if (!function_exists('phplayer_dedup_norm_title')) {
        function phplayer_dedup_norm_title($title) {
            $s = phplayer_dedup_ascii($title);
            // Remover extensão de áudio caso tenha ficado no título
            $s = preg_replace('/\.(mp3|wav|ogg|aac|m4a|flac|wma)$/i', '', $s);
            // Remover prefixos de número de faixa / CD (ex.: "01 - ", "01. ", "1-01 - ", "CD1 - 01 - ", "(01) ", "01 ")
            $s = preg_replace('/^\s*(?:cd\s*\d+\s*[-_.\s]+)?(?:\d{1,2}\s*[-_]\s*)?\d{1,3}\s*[-_.)\]]+\s*/', '', $s);
            $s = preg_replace('/^\s*\(\d{1,3}\)\s*/', '', $s);
            $s = preg_replace('/^\s*\d{2,3}\s+(?=[a-z])/', '', $s);
            // Remover sufixos de cópia no final (ex.: "(1)", "- copia", "- copy")
            $s = preg_replace('/\s*(?:\(\s*\d+\s*\)|-\s*copia(?:\s*\d+)?|-\s*copy(?:\s*\d+)?)$/', '', $s);
            $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
            return trim(preg_replace('/\s+/', ' ', (string)$s));
        }
    }

    if (!function_exists('phplayer_deduplicate_songs_db')) {
        function phplayer_deduplicate_songs_db($pdo, $musicDir, $isSelectiveScan = false, $selectivePrefix = '') {
            $duplicatesRemovedCount = 0;
            $tables = get_songs_tables($pdo);
            $musicDirClean = rtrim((string)$musicDir, "/\\") . '/';

            $selPrefNorm = $isSelectiveScan && $selectivePrefix !== '' ? phplayer_dedup_norm_path($selectivePrefix) : '';
            $selArtistNorm = '';
            if ($selPrefNorm !== '') {
                $selArtistNorm = phplayer_dedup_norm_artist($selectivePrefix);
            }

            $scoreRow = function($row) use ($musicDirClean) {
                $score = 0;
                $fName = (string)($row['file_name'] ?? '');
                if ($fName !== '' && (strpos($fName, 'http') === 0 || file_exists($musicDirClean . $fName))) {
                    $score += 1000;
                }
                $albNorm = phplayer_dedup_norm_album($row['album'] ?? '');
                if (!phplayer_dedup_is_generic_album($albNorm)) {
                    $score += 250;
                }
                $cover = trim((string)($row['cover_url'] ?? ''));
                if ($cover !== '' && stripos($cover, 'unsplash.com') === false) {
                    $score += 200;
                }
                $genre = trim((string)($row['genre'] ?? ''));
                if ($genre !== '' && !in_array($genre, ['Local Scan', 'Upload', 'Desconhecido', 'Unknown', 'Single'], true)) {
                    $score += 100;
                }
                if (!empty($row['album_year'])) {
                    $score += 50;
                }
                if (!empty($row['track_number'])) {
                    $score += 30;
                }
                $plays = intval($row['play_count'] ?? 0);
                if ($plays > 0) {
                    $score += min(500, $plays * 5);
                }
                return $score;
            };

            $allDedupSongs = [];
            foreach ($tables as $t) {
                $stmtDedup = $pdo->query("SELECT * FROM `" . $t . "`");
                if ($stmtDedup) {
                    while ($r = $stmtDedup->fetch(PDO::FETCH_ASSOC)) {
                        $fName = (string)($r['file_name'] ?? '');
                        $isPod = (isset($r['genre']) && stripos((string)$r['genre'], 'podcast') !== false)
                            || stripos($fName, 'podcast/') === 0
                            || stripos($fName, '/podcast/') !== false;
                        if ($isPod) {
                            continue;
                        }
                        $r['_table'] = $t;
                        $r['_norm_path'] = phplayer_dedup_norm_path($fName);
                        $r['_norm_artist'] = phplayer_dedup_norm_artist($r['artist'] ?? '', $fName);
                        $r['_norm_album'] = phplayer_dedup_norm_album($r['album'] ?? '');
                        $normTitle = phplayer_dedup_norm_title($r['title'] ?? '');
                        if ($r['_norm_artist'] !== '' && strlen($r['_norm_artist']) >= 2 && strpos($normTitle, $r['_norm_artist'] . ' ') === 0) {
                            $strippedTitle = trim(substr($normTitle, strlen($r['_norm_artist']) + 1));
                            if (strlen($strippedTitle) >= 2) {
                                $normTitle = $strippedTitle;
                            }
                        }
                        $r['_norm_title'] = $normTitle;
                        $r['_file_exists'] = ($fName !== '' && (strpos($fName, 'http') === 0 || file_exists($musicDirClean . $fName)));

                        if ($isSelectiveScan && $selPrefNorm !== '') {
                            $inPathScope = ($r['_norm_path'] === $selPrefNorm || strpos($r['_norm_path'], $selPrefNorm . '/') === 0);
                            $inArtistScope = ($selArtistNorm !== '' && $r['_norm_artist'] !== '' && $r['_norm_artist'] === $selArtistNorm);
                            if (!$inPathScope && !$inArtistScope) {
                                continue;
                            }
                        }

                        $allDedupSongs[] = $r;
                    }
                }
            }

            $deletedDupIds = [];
            $mergeAndRemoveDuplicate = function(&$keeper, $dup, $reason) use ($pdo, &$duplicatesRemovedCount, &$deletedDupIds) {
                $keepId = intval($keeper['id']);
                $dupId = intval($dup['id']);
                $keepTable = $keeper['_table'];
                $dupTable = $dup['_table'];
                if ($keepId === $dupId && $keepTable === $dupTable) {
                    return;
                }
                if (!empty($deletedDupIds[$dupTable . ':' . $dupId])) {
                    return;
                }

                $updCols = [];
                $updVals = [];
                if (array_key_exists('play_count', $keeper) && array_key_exists('play_count', $dup)) {
                    $mergedPlays = intval($keeper['play_count'] ?? 0) + intval($dup['play_count'] ?? 0);
                    if ($mergedPlays !== intval($keeper['play_count'] ?? 0)) {
                        $updCols[] = "play_count = ?";
                        $updVals[] = $mergedPlays;
                        $keeper['play_count'] = $mergedPlays;
                    }
                }
                if (array_key_exists('last_played', $keeper) && !empty($dup['last_played'])) {
                    $kTime = !empty($keeper['last_played']) ? strtotime((string)$keeper['last_played']) : 0;
                    $dTime = strtotime((string)$dup['last_played']);
                    if ($dTime > $kTime) {
                        $updCols[] = "last_played = ?";
                        $updVals[] = $dup['last_played'];
                        $keeper['last_played'] = $dup['last_played'];
                    }
                }
                $kCover = trim((string)($keeper['cover_url'] ?? ''));
                $dCover = trim((string)($dup['cover_url'] ?? ''));
                if (($kCover === '' || stripos($kCover, 'unsplash.com') !== false) && $dCover !== '' && stripos($dCover, 'unsplash.com') === false) {
                    $updCols[] = "cover_url = ?";
                    $updVals[] = $dCover;
                    $keeper['cover_url'] = $dCover;
                }
                if (array_key_exists('album_year', $keeper) && empty($keeper['album_year']) && !empty($dup['album_year'])) {
                    $updCols[] = "album_year = ?";
                    $updVals[] = $dup['album_year'];
                    $keeper['album_year'] = $dup['album_year'];
                }
                if (array_key_exists('track_number', $keeper) && empty($keeper['track_number']) && !empty($dup['track_number'])) {
                    $updCols[] = "track_number = ?";
                    $updVals[] = $dup['track_number'];
                    $keeper['track_number'] = $dup['track_number'];
                }
                $kGenre = trim((string)($keeper['genre'] ?? ''));
                $dGenre = trim((string)($dup['genre'] ?? ''));
                if (($kGenre === '' || in_array($kGenre, ['Local Scan', 'Upload', 'Desconhecido', 'Unknown'], true)) && $dGenre !== '' && !in_array($dGenre, ['Local Scan', 'Upload', 'Desconhecido', 'Unknown'], true)) {
                    $updCols[] = "genre = ?";
                    $updVals[] = $dGenre;
                    $keeper['genre'] = $dGenre;
                }
                if (!empty($updCols)) {
                    try {
                        $updVals[] = $keepId;
                        $pdo->prepare("UPDATE `" . $keepTable . "` SET " . implode(", ", $updCols) . " WHERE id = ?")->execute($updVals);
                    } catch (Throwable $eUpdKeep) {}
                }

                if ($dupId !== $keepId) {
                    try {
                        $pdo->prepare("INSERT IGNORE INTO favorites (username, song_id) SELECT username, ? FROM favorites WHERE song_id = ?")->execute([$keepId, $dupId]);
                        $pdo->prepare("DELETE FROM favorites WHERE song_id = ?")->execute([$dupId]);
                    } catch (Throwable $eFavMig) {}
                    try {
                        $pdo->prepare("INSERT IGNORE INTO playlist_songs (playlist_id, song_id, position) SELECT playlist_id, ?, position FROM playlist_songs WHERE song_id = ?")->execute([$keepId, $dupId]);
                        $pdo->prepare("DELETE FROM playlist_songs WHERE song_id = ?")->execute([$dupId]);
                    } catch (Throwable $ePlMig) {}
                    try {
                        $pdo->prepare("UPDATE play_logs SET song_id = ? WHERE song_id = ?")->execute([$keepId, $dupId]);
                    } catch (Throwable $eLogMig) {}
                    try {
                        $pdo->prepare("UPDATE shares SET target_id = ? WHERE target_type = 'track' AND target_id = ?")->execute([(string)$keepId, (string)$dupId]);
                    } catch (Throwable $eShMig) {}
                }

                $pdo->prepare("DELETE FROM `" . $dupTable . "` WHERE id = ?")->execute([$dupId]);
                $deletedDupIds[$dupTable . ':' . $dupId] = true;
                $duplicatesRemovedCount++;
                write_scan_log("Duplicidade removida ($reason): '{$dup['artist']} - {$dup['title']}' (Álbum: '{$dup['album']}', Arquivo: '{$dup['file_name']}', Tabela '$dupTable', ID: $dupId) -> Mantido ID: $keepId (Tabela '$keepTable').");
            };

            $sortIndices = function(&$indices) use ($allDedupSongs, $scoreRow) {
                usort($indices, function($a, $b) use ($allDedupSongs, $scoreRow) {
                    $sa = $scoreRow($allDedupSongs[$a]);
                    $sb = $scoreRow($allDedupSongs[$b]);
                    if ($sb !== $sa) return $sb - $sa;
                    return intval($allDedupSongs[$a]['id']) - intval($allDedupSongs[$b]['id']);
                });
            };

            // Pass A: Mesmo caminho de arquivo normalizado (mesma tabela ou entre tabelas particionadas)
            $byNormFile = [];
            foreach ($allDedupSongs as $idx => $s) {
                if ($s['_norm_path'] === '') continue;
                $byNormFile[$s['_norm_path']][] = $idx;
            }
            foreach ($byNormFile as $indices) {
                if (count($indices) <= 1) continue;
                $sortIndices($indices);
                $keepIdx = array_shift($indices);
                foreach ($indices as $dupIdx) {
                    $mergeAndRemoveDuplicate($allDedupSongs[$keepIdx], $allDedupSongs[$dupIdx], 'caminho repetido no banco');
                }
            }

            // Pass B: Mesma pasta física + mesmo título normalizado (ex.: "01 - Musica.mp3" e "Musica.mp3" na mesma pasta)
            $byFolderTitle = [];
            foreach ($allDedupSongs as $idx => $s) {
                if (!empty($deletedDupIds[$s['_table'] . ':' . intval($s['id'])])) continue;
                $fName = (string)($s['file_name'] ?? '');
                if (strpos($fName, 'http') === 0 || $s['_norm_path'] === '' || $s['_norm_title'] === '') continue;
                $dirNorm = dirname($s['_norm_path']);
                if ($dirNorm === '.' || $dirNorm === '') continue;
                $byFolderTitle[$dirNorm . '||' . $s['_norm_title']][] = $idx;
            }
            foreach ($byFolderTitle as $indices) {
                if (count($indices) <= 1) continue;
                $sortIndices($indices);
                $keepIdx = array_shift($indices);
                foreach ($indices as $dupIdx) {
                    $mergeAndRemoveDuplicate($allDedupSongs[$keepIdx], $allDedupSongs[$dupIdx], 'mesma pasta e título');
                }
            }

            // Pass C: Mesmo Artista normalizado + mesmo Álbum normalizado + mesmo Título normalizado
            $byArtistAlbumTitle = [];
            foreach ($allDedupSongs as $idx => $s) {
                if (!empty($deletedDupIds[$s['_table'] . ':' . intval($s['id'])])) continue;
                $fName = (string)($s['file_name'] ?? '');
                if (strpos($fName, 'http') === 0) continue;
                if ($s['_norm_artist'] === '' || $s['_norm_title'] === '') continue;
                $key = $s['_norm_artist'] . '||' . $s['_norm_album'] . '||' . $s['_norm_title'];
                $byArtistAlbumTitle[$key][] = $idx;
            }
            foreach ($byArtistAlbumTitle as $indices) {
                if (count($indices) <= 1) continue;
                $sortIndices($indices);
                $keepIdx = array_shift($indices);
                foreach ($indices as $dupIdx) {
                    $mergeAndRemoveDuplicate($allDedupSongs[$keepIdx], $allDedupSongs[$dupIdx], 'mesmo artista/álbum/título');
                }
            }

            // Pass D: Mesmo Artista normalizado + mesmo Título normalizado (ex.: duplicada em "Single"/sem álbum ou mesma gravação em pastas/álbuns diferentes)
            $byArtistTitle = [];
            foreach ($allDedupSongs as $idx => $s) {
                if (!empty($deletedDupIds[$s['_table'] . ':' . intval($s['id'])])) continue;
                $fName = (string)($s['file_name'] ?? '');
                if (strpos($fName, 'http') === 0) continue;
                if ($s['_norm_artist'] === '' || $s['_norm_title'] === '') continue;
                $byArtistTitle[$s['_norm_artist'] . '||' . $s['_norm_title']][] = $idx;
            }
            foreach ($byArtistTitle as $indices) {
                if (count($indices) <= 1) continue;
                $sortIndices($indices);
                $keepIdx = array_shift($indices);
                $keeper = &$allDedupSongs[$keepIdx];
                $kSize = intval($keeper['file_size'] ?? 0);
                $kDur = intval($keeper['duration'] ?? 0);
                $kGeneric = phplayer_dedup_is_generic_album($keeper['_norm_album']);

                foreach ($indices as $dupIdx) {
                    $dup = $allDedupSongs[$dupIdx];
                    $dSize = intval($dup['file_size'] ?? 0);
                    $dDur = intval($dup['duration'] ?? 0);
                    $dGeneric = phplayer_dedup_is_generic_album($dup['_norm_album']);

                    $sameSize = ($kSize > 0 && $dSize > 0 && abs($kSize - $dSize) <= max(4096, (int)(min($kSize, $dSize) * 0.03)));
                    $sameDur = ($kDur > 0 && $dDur > 0 && !in_array($kDur, [180, 210], true) && !in_array($dDur, [180, 210], true) && abs($kDur - $dDur) <= 2);
                    $missingFile = empty($dup['_file_exists']);

                    if ($kGeneric || $dGeneric || $sameSize || $sameDur || $missingFile) {
                        $reason = $dGeneric || $kGeneric
                            ? 'mesmo artista e título (álbum genérico/duplicado)'
                            : ($sameSize ? 'mesmo artista, título e tamanho de arquivo' : ($sameDur ? 'mesmo artista, título e duração' : 'mesmo artista e título (arquivo ausente)'));
                        $mergeAndRemoveDuplicate($keeper, $dup, $reason);
                    }
                }
                unset($keeper);
            }

            return $duplicatesRemovedCount;
        }
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $route = isset($_GET['route']) ? $_GET['route'] : '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!is_array($input)) {
        $input = [];
    }

    $current_username = '';
    if (!empty($_SERVER['HTTP_X_USERNAME'])) {
        $current_username = trim($_SERVER['HTTP_X_USERNAME']);
    } elseif (!empty($_POST['username'])) {
        $current_username = trim($_POST['username']);
    } elseif (!empty($_POST['admin_username'])) {
        $current_username = trim($_POST['admin_username']);
    } elseif (!empty($_GET['admin_username'])) {
        $current_username = trim($_GET['admin_username']);
    } elseif (!empty($_GET['username'])) {
        $current_username = trim($_GET['username']);
    } elseif (!empty($input['username'])) {
        $current_username = trim($input['username']);
    } elseif (!empty($input['admin_username'])) {
        $current_username = trim($input['admin_username']);
    } elseif (function_exists('getallheaders')) {
        $allHeaders = getallheaders();
        foreach ($allHeaders as $hKey => $hVal) {
            if (strtolower($hKey) === 'x-username' && !empty($hVal)) {
                $current_username = trim($hVal);
                break;
            }
        }
    }
    if (empty($current_username) && function_exists('apache_request_headers')) {
        $apacheHeaders = apache_request_headers();
        foreach ($apacheHeaders as $hKey => $hVal) {
            if (strtolower($hKey) === 'x-username' && !empty($hVal)) {
                $current_username = trim($hVal);
                break;
            }
        }
    }

    // Helpers para detecção de artista não identificado e extração pela pasta (/music/ARTISTA/ALBUM)
    if (!function_exists('phplayer_is_unknown_artist')) {
        function phplayer_is_unknown_artist($artist) {
            $val = trim((string)$artist);
            if ($val === '') return true;
            // Rejeitar strings compostas apenas de pontuação, símbolos ou caracteres de controle
            $alnum = preg_replace('/[^\p{L}\p{N}]+/u', '', $val);
            if ($alnum === '') return true;

            $norm = mb_strtolower($val, 'UTF-8');
            $norm = preg_replace('/\s+/u', ' ', $norm);
            $unknownList = [
                'artista desconhecido',
                'unknown artist',
                'unknown',
                'desconhecido',
                'desconhecida',
                'sem artista',
                'no artist',
                'artist',
                'artista',
                'none',
                'n/a',
                'na',
                'null',
                'undefined',
                'untitled',
                'sem título',
                'sem titulo',
                'track',
                'faixa',
                'audio',
                'música',
                'musica'
            ];
            return in_array($norm, $unknownList, true);
        }
    }

    if (!function_exists('phplayer_extract_artist_from_path')) {
        function phplayer_extract_artist_from_path($filePath, $includesFilename = true) {
            $norm = str_replace('\\', '/', trim((string)$filePath));
            if ($norm === '' || preg_match('#^https?://#i', $norm)) {
                return '';
            }
            // Se contiver o segmento /music/ (ex: /music/ARTISTA/ALBUM/faixa.mp3 ou C:/.../music/ARTISTA/ALBUM/faixa.mp3)
            if (preg_match('#(?:^|/)music/(.+)$#i', $norm, $m)) {
                $norm = $m[1];
            }
            $norm = ltrim($norm, '/');
            $rawParts = explode('/', $norm);
            $parts = [];
            foreach ($rawParts as $seg) {
                $seg = trim($seg);
                if ($seg !== '' && $seg !== '.' && $seg !== '..') {
                    $parts[] = $seg;
                }
            }
            $minParts = $includesFilename ? 2 : 1;
            if (count($parts) < $minParts) {
                return '';
            }
            $folderArtist = trim($parts[0]);
            $lower = mb_strtolower($folderArtist, 'UTF-8');
            $ignoredTopFolders = ['podcast', 'podcasts', 'music', 'uploads', 'images', 'videos', 'movies', 'series', 'temp', 'tmp'];
            if (in_array($lower, $ignoredTopFolders, true)) {
                return '';
            }
            if (phplayer_is_unknown_artist($folderArtist)) {
                return '';
            }
            return $folderArtist;
        }
    }

    if (!function_exists('phplayer_has_multiple_artists')) {
        function phplayer_has_multiple_artists($artist) {
            $val = trim((string)$artist);
            if ($val === '') return false;

            $norm = mb_strtolower($val, 'UTF-8');
            $norm = preg_replace('/\s+/u', ' ', $norm);

            $multiGenericList = [
                'varios artistas',
                'vários artistas',
                'various artists',
                'various',
                'va',
                'v.a.',
                'v.a',
                'coletanea',
                'coletânea',
                'diversos',
                'diversos artistas',
                'multiplos artistas',
                'múltiplos artistas'
            ];
            if (in_array($norm, $multiGenericList, true)) {
                return true;
            }

            // Separadores explícitos de múltiplos artistas em tags ID3 (";", ",", "|", "•", "·", " + ")
            if (preg_match('/[;,|•·]/u', $val)) {
                return true;
            }
            if (preg_match('/\s+\+\s+/u', $val)) {
                return true;
            }

            // Barra "/" (padrão ID3v2.3 TPE1), preservando exceções conhecidas como "AC/DC"
            if (strpos($val, '/') !== false) {
                $compact = preg_replace('/\s+/u', '', $norm);
                if ($compact !== 'ac/dc' && $compact !== 'r&b/soul') {
                    return true;
                }
            }

            // Participações, parcerias e colaborações (feat., ft., part., with, vs., x, &, e)
            if (preg_match('/(?:\s|^)(?:feat\.?|ft\.?|featuring|part\.?|participa[cç][aã]o|with|vs\.?|versus|×)(?:\s|$)/iu', $val)) {
                return true;
            }
            if (preg_match('/\s+[x&]\s+/iu', $val)) {
                return true;
            }
            if (preg_match('/\s+e\s+/iu', $val)) {
                return true;
            }
            if (strpos($val, '&') !== false && preg_match('/^.{2,}&.{2,}$/u', $val)) {
                return true;
            }

            return false;
        }
    }

    if (!function_exists('phplayer_resolve_artist_name')) {
        function phplayer_resolve_artist_name($detectedArtist, $filePath, $fallback = 'Artista Desconhecido', $includesFilename = true) {
            $clean = trim((string)$detectedArtist);
            $fromFolder = phplayer_extract_artist_from_path($filePath, $includesFilename);

            if (phplayer_is_unknown_artist($clean)) {
                return $fromFolder !== '' ? $fromFolder : $fallback;
            }
            if (phplayer_has_multiple_artists($clean) && $fromFolder !== '') {
                return $fromFolder;
            }
            return $clean;
        }
    }

    if (!function_exists('phplayer_fix_unknown_artists_from_folders')) {
        function phplayer_fix_unknown_artists_from_folders($pdo) {
            $fixedCount = 0;
            if (!$pdo) return 0;
            try {
                $tables = get_songs_tables($pdo);
                foreach ($tables as $t) {
                    $stmt = $pdo->query("SELECT id, artist, file_name, genre FROM `" . $t . "` WHERE file_name IS NOT NULL AND file_name <> ''");
                    if (!$stmt) continue;
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!$rows) continue;

                    // Mapear artistas distintos por pasta física para identificar pastas com múltiplos artistas
                    $dirArtists = [];
                    foreach ($rows as $row) {
                        $genre = mb_strtolower(trim((string)($row['genre'] ?? '')), 'UTF-8');
                        if ($genre === 'podcast' || $genre === 'podcasts') continue;
                        $normFile = ltrim(str_replace('\\', '/', trim((string)($row['file_name'] ?? ''))), '/');
                        $dirKey = dirname($normFile);
                        $artNorm = mb_strtolower(trim((string)($row['artist'] ?? '')), 'UTF-8');
                        if ($dirKey !== '' && $dirKey !== '.' && $artNorm !== '' && !phplayer_is_unknown_artist($artNorm)) {
                            $dirArtists[$dirKey][$artNorm] = true;
                        }
                    }

                    $upd = $pdo->prepare("UPDATE `" . $t . "` SET artist = ? WHERE id = ?");
                    foreach ($rows as $row) {
                        $genre = mb_strtolower(trim((string)($row['genre'] ?? '')), 'UTF-8');
                        if ($genre === 'podcast' || $genre === 'podcasts') continue;
                        $curArtist = trim((string)($row['artist'] ?? ''));
                        $rawFile = (string)($row['file_name'] ?? '');
                        $folderArtist = phplayer_extract_artist_from_path($rawFile, true);
                        if ($folderArtist === '') continue;

                        $normFile = ltrim(str_replace('\\', '/', trim($rawFile)), '/');
                        $dirKey = dirname($normFile);
                        $isMultiInDir = ($dirKey !== '' && $dirKey !== '.' && isset($dirArtists[$dirKey]) && count($dirArtists[$dirKey]) > 1);

                        if (phplayer_is_unknown_artist($curArtist) || phplayer_has_multiple_artists($curArtist) || $isMultiInDir) {
                            if ($curArtist !== $folderArtist) {
                                $upd->execute([$folderArtist, $row['id']]);
                                $fixedCount++;
                            }
                        }
                    }
                }
            } catch (Throwable $e) {}
            return $fixedCount;
        }
    }

    // Helpers centralizados de diretórios de mídia configuráveis (music, videos/shows, clipes)
    if (!function_exists('phplayer_normalize_dir_string')) {
        function phplayer_normalize_dir_string($path) {
            $p = str_replace('\\', '/', trim((string)$path));
            $p = preg_replace('#/+#', '/', $p);
            // Preservar raiz '/' ou 'C:/'
            if (strlen($p) > 1 && !preg_match('/^[a-zA-Z]:\/$/', $p)) {
                $p = rtrim($p, '/');
            }
            return $p;
        }
    }

    if (!function_exists('phplayer_dir_is_accessible')) {
        function phplayer_dir_is_accessible($dir) {
            if (!is_string($dir) || $dir === '' || !@is_dir($dir)) {
                return false;
            }
            if (@is_readable($dir)) {
                return true;
            }
            // Em montagens SMB/CIFS/NFS/Docker/ACL no Linux, is_readable() pode retornar falso mesmo quando opendir() funciona
            $dh = @opendir($dir);
            if ($dh !== false) {
                @closedir($dh);
                return true;
            }
            return false;
        }
    }

    if (!function_exists('phplayer_file_is_accessible')) {
        function phplayer_file_is_accessible($file) {
            if (!is_string($file) || $file === '' || !@is_file($file)) {
                return false;
            }
            if (@is_readable($file)) {
                return true;
            }
            $fh = @fopen($file, 'rb');
            if ($fh !== false) {
                @fclose($fh);
                return true;
            }
            return false;
        }
    }

    if (!function_exists('phplayer_is_system_ignored_dir')) {
        function phplayer_is_system_ignored_dir($name) {
            if ($name === '' || $name === '.' || $name === '..') {
                return true;
            }
            $lower = strtolower($name);
            static $ignored = [
                '@eadir', '#recycle', '@recycle', '$recycle.bin',
                'system volume information', 'lost+found', '.trash', '.trashes',
                '.spotlight-v100', '.fseventsd', '__macosx'
            ];
            return in_array($lower, $ignored, true);
        }
    }

    if (!function_exists('phplayer_list_dir_entries')) {
        function phplayer_list_dir_entries($dir) {
            $entries = [];
            if (!is_string($dir) || $dir === '') {
                return $entries;
            }
            $dh = @opendir($dir);
            if ($dh === false) {
                return $entries;
            }
            while (($entry = readdir($dh)) !== false) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $entries[] = $entry;
            }
            @closedir($dh);
            natcasesort($entries);
            return array_values($entries);
        }
    }

    if (!function_exists('phplayer_path_is_within')) {
        function phplayer_path_is_within($targetPath, $rootPath) {
            $t = phplayer_normalize_dir_string($targetPath);
            $r = phplayer_normalize_dir_string($rootPath);
            if ($t === '' || $r === '') return false;
            $rPrefix = rtrim($r, '/') . '/';
            if (DIRECTORY_SEPARATOR === '\\') {
                return (strcasecmp($t, $r) === 0 || stripos($t, $rPrefix) === 0);
            }
            return ($t === $r || strpos($t, $rPrefix) === 0);
        }
    }

    if (!function_exists('phplayer_is_safe_symlink_target')) {
        function phplayer_is_safe_symlink_target($realTarget) {
            if (!is_string($realTarget) || $realTarget === '') {
                return false;
            }
            $norm = phplayer_normalize_dir_string($realTarget);
            // Bloquear alvos sensíveis do sistema operacional
            $blockedRoots = ['/etc', '/proc', '/sys', '/dev', '/root', '/boot', '/var/run', '/run'];
            foreach ($blockedRoots as $bRoot) {
                if ($norm === $bRoot || strpos($norm, $bRoot . '/') === 0) {
                    return false;
                }
            }
            // Bloquear arquivos críticos da própria aplicação caso symlink aponte para fora da mídia
            $base = strtolower(basename($norm));
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if (in_array($ext, ['php', 'phtml', 'phar', 'env', 'ini', 'sql', 'key', 'pem'], true)) {
                return false;
            }
            if (in_array($base, ['.env', '.htaccess', '.htpasswd', 'config.php', 'api.php', 'index.php', 'mobile.php'], true)) {
                return false;
            }
            return true;
        }
    }

    if (!function_exists('phplayer_resolve_child_entry')) {
        function phplayer_resolve_child_entry($parentDir, $seg) {
            if (!is_string($parentDir) || $parentDir === '' || !is_string($seg)) {
                return false;
            }
            if ($seg === '' || $seg === '.' || $seg === '..' || strpos($seg, '/') !== false || strpos($seg, '\\') !== false || strpos($seg, "\0") !== false) {
                return false;
            }
            $base = rtrim($parentDir, '/\\');
            if ($base === '' && substr($parentDir, 0, 1) === '/') {
                $base = '';
            }
            $direct = $base . DIRECTORY_SEPARATOR . $seg;
            if (@file_exists($direct) || @is_link($direct)) {
                return ['path' => $direct, 'name' => $seg];
            }
            // Fallback case-insensitive / normalização Unicode para entradas reais do diretório
            $entries = phplayer_list_dir_entries($parentDir);
            foreach ($entries as $e) {
                if ($e === $seg || strcasecmp($e, $seg) === 0) {
                    return ['path' => $base . DIRECTORY_SEPARATOR . $e, 'name' => $e];
                }
                if (function_exists('mb_strtolower') && mb_strtolower($e, 'UTF-8') === mb_strtolower($seg, 'UTF-8')) {
                    return ['path' => $base . DIRECTORY_SEPARATOR . $e, 'name' => $e];
                }
            }
            return false;
        }
    }

    if (!function_exists('phplayer_walk_directory')) {
        function phplayer_walk_directory($dirPath, $callback, $relPrefix = '', &$visited = [], $skipHidden = true, $depth = 0, $maxDepth = 16) {
            if ($depth > $maxDepth || !phplayer_dir_is_accessible($dirPath)) {
                return;
            }
            $canon = @realpath($dirPath);
            $visitKey = ($canon !== false) ? $canon : phplayer_normalize_dir_string($dirPath);
            if (isset($visited[$visitKey])) {
                return;
            }
            $visited[$visitKey] = true;

            $entries = phplayer_list_dir_entries($dirPath);
            $base = rtrim($dirPath, '/\\');
            if ($base === '' && substr($dirPath, 0, 1) === '/') {
                $base = '';
            }

            foreach ($entries as $entry) {
                if ($skipHidden && strpos($entry, '.') === 0) {
                    continue;
                }
                if (phplayer_is_system_ignored_dir($entry)) {
                    continue;
                }
                $fullPath = $base . DIRECTORY_SEPARATOR . $entry;
                $relPath = ($relPrefix !== '') ? ($relPrefix . '/' . $entry) : $entry;

                if (@is_dir($fullPath)) {
                    if (phplayer_dir_is_accessible($fullPath)) {
                        $callback($fullPath, $relPath, $entry, true);
                        phplayer_walk_directory($fullPath, $callback, $relPath, $visited, $skipHidden, $depth + 1, $maxDepth);
                    }
                } elseif (@is_file($fullPath)) {
                    $callback($fullPath, $relPath, $entry, false);
                }
            }
        }
    }

    if (!function_exists('phplayer_find_case_insensitive_subdir')) {
        function phplayer_find_case_insensitive_subdir($baseDir, $relPath) {
            $segs = array_values(array_filter(explode('/', str_replace('\\', '/', $relPath)), function($s) {
                return $s !== '' && $s !== '.';
            }));
            $cur = rtrim($baseDir, '/\\');
            foreach ($segs as $seg) {
                if ($seg === '..') return false;
                $child = phplayer_resolve_child_entry($cur, $seg);
                if ($child === false || !@is_dir($child['path'])) {
                    return false;
                }
                $cur = $child['path'];
            }
            return @is_dir($cur) ? $cur : false;
        }
    }

    if (!function_exists('phplayer_resolve_dir_path')) {
        function phplayer_resolve_dir_path($configuredDir, $createIfMissing = false) {
            $rawDir = (string)$configuredDir;
            $dir = trim($rawDir);
            if ($dir === '' || strpos($rawDir, "\0") !== false) {
                return false;
            }
            // Bloquear path traversal explícito '..' em caminhos configurados
            $dirSlash = str_replace('\\', '/', $dir);
            foreach (explode('/', $dirSlash) as $seg) {
                if ($seg === '..') {
                    return false;
                }
            }

            $isAbs = (
                strpos($dirSlash, '/') === 0 ||
                strpos($dir, '\\\\') === 0 ||
                preg_match('/^[a-zA-Z]:([\/\\\\]|$)/', $dir) === 1
            );

            $appRootReal = @realpath(__DIR__) ?: __DIR__;
            $candidates = [];
            if ($isAbs) {
                $normAbs = (DIRECTORY_SEPARATOR === '\\') ? str_replace('/', '\\', $dir) : $dirSlash;
                if (preg_match('/^[a-zA-Z]:$/', $normAbs)) {
                    $normAbs .= DIRECTORY_SEPARATOR;
                }
                $candidates[] = $normAbs;
                if ($rawDir !== $dir) {
                    $candidates[] = (DIRECTORY_SEPARATOR === '\\') ? str_replace('/', '\\', $rawDir) : str_replace('\\', '/', $rawDir);
                }
            } else {
                $relClean = ltrim(preg_replace('#^\./+#', '', $dirSlash), '/');
                $relNative = str_replace('/', DIRECTORY_SEPARATOR, $relClean);
                $candidates[] = __DIR__ . DIRECTORY_SEPARATOR . $relNative;
                if ($appRootReal !== __DIR__) {
                    $candidates[] = $appRootReal . DIRECTORY_SEPARATOR . $relNative;
                }
                // Fallback case-insensitive dentro da pasta do PHPlayer (útil em Linux quando a pasta é 'Videos' vs 'videos')
                $ciMatch = phplayer_find_case_insensitive_subdir($appRootReal, $relClean);
                if ($ciMatch !== false) {
                    $candidates[] = $ciMatch;
                }
                // Fallback caso o usuário tenha digitado um caminho absoluto sem a barra inicial (ex: mnt/shows)
                if (DIRECTORY_SEPARATOR === '/' && strpos($relClean, '/') !== false) {
                    $candidates[] = '/' . $relClean;
                }
            }

            foreach ($candidates as $cand) {
                $real = @realpath($cand);
                if ($real !== false && phplayer_dir_is_accessible($real)) {
                    return $real;
                }
                // Fallback para montagens FUSE/SMB/Docker/ACL ou diretórios pai chmod 711 onde realpath() ou is_readable() falha mas opendir() funciona
                if (phplayer_dir_is_accessible($cand)) {
                    return (strlen($cand) > 1 && !preg_match('/^[a-zA-Z]:[\/\\\\]$/', $cand)) ? rtrim($cand, '/\\') : $cand;
                }
            }

            if ($createIfMissing && !empty($candidates[0])) {
                $targetCreate = $candidates[0];
                if (!file_exists($targetCreate)) {
                    @mkdir($targetCreate, 0755, true);
                }
                $real = @realpath($targetCreate);
                if ($real !== false && phplayer_dir_is_accessible($real)) {
                    return $real;
                }
                if (phplayer_dir_is_accessible($targetCreate)) {
                    return (strlen($targetCreate) > 1 && !preg_match('/^[a-zA-Z]:[\/\\\\]$/', $targetCreate)) ? rtrim($targetCreate, '/\\') : $targetCreate;
                }
            }

            return false;
        }
    }

    if (!function_exists('phplayer_get_media_dirs_config')) {
        function phplayer_get_media_dirs_config($pdo) {
            $cfg = [
                'music_dir' => 'music',
                'videos_dir' => 'shows',
                'clips_dir' => 'clipes',
                'shows_enabled' => false,
                'clips_enabled' => false,
                'ffmpeg_path' => ''
            ];
            try {
                if ($pdo) {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                        setting_key VARCHAR(100) PRIMARY KEY,
                        setting_value TEXT DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('music_dir', 'videos_shows_dir', 'videos_clips_dir', 'videos_shows_enabled', 'videos_clips_enabled', 'ffmpeg_path')");
                    $stmt->execute();
                    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                    if (!empty($rows['music_dir']) && trim((string)$rows['music_dir']) !== '') {
                        $cfg['music_dir'] = trim((string)$rows['music_dir']);
                    }
                    if (!empty($rows['videos_shows_dir']) && trim((string)$rows['videos_shows_dir']) !== '') {
                        $cfg['videos_dir'] = trim((string)$rows['videos_shows_dir']);
                    }
                    if (!empty($rows['videos_clips_dir']) && trim((string)$rows['videos_clips_dir']) !== '') {
                        $cfg['clips_dir'] = trim((string)$rows['videos_clips_dir']);
                    }
                    if (isset($rows['videos_shows_enabled'])) {
                        $cfg['shows_enabled'] = ($rows['videos_shows_enabled'] === '1' || strtolower((string)$rows['videos_shows_enabled']) === 'true');
                    }
                    if (isset($rows['videos_clips_enabled'])) {
                        $cfg['clips_enabled'] = ($rows['videos_clips_enabled'] === '1' || strtolower((string)$rows['videos_clips_enabled']) === 'true');
                    }
                    if (!empty($rows['ffmpeg_path']) && trim((string)$rows['ffmpeg_path']) !== '') {
                        $cfg['ffmpeg_path'] = trim((string)$rows['ffmpeg_path']);
                    }
                }
            } catch (Throwable $e) {}

            $createDefaultMusic = (strtolower($cfg['music_dir']) === 'music');
            $musicReal = phplayer_resolve_dir_path($cfg['music_dir'], $createDefaultMusic);
            $videosReal = phplayer_resolve_dir_path($cfg['videos_dir'], false);
            $clipsReal = phplayer_resolve_dir_path($cfg['clips_dir'], false);

            return [
                'music_dir' => $cfg['music_dir'],
                'videos_dir' => $cfg['videos_dir'],
                'clips_dir' => $cfg['clips_dir'],
                'shows_enabled' => $cfg['shows_enabled'],
                'clips_enabled' => $cfg['clips_enabled'],
                'ffmpeg_path' => $cfg['ffmpeg_path'],
                'music_real' => $musicReal ?: '',
                'videos_real' => $videosReal ?: '',
                'clips_real' => $clipsReal ?: '',
                'music_exists' => ($musicReal !== false),
                'videos_exists' => ($videosReal !== false),
                'clips_exists' => ($clipsReal !== false)
            ];
        }
    }

    if (!function_exists('phplayer_get_music_dir')) {
        function phplayer_get_music_dir($pdo) {
            $cfg = phplayer_get_media_dirs_config($pdo);
            if (!empty($cfg['music_real'])) {
                return $cfg['music_real'];
            }
            $fallback = __DIR__ . DIRECTORY_SEPARATOR . 'music';
            if (!file_exists($fallback)) {
                @mkdir($fallback, 0755, true);
            }
            return realpath($fallback) ?: $fallback;
        }
    }

    if (!function_exists('phplayer_allowed_video_extensions')) {
        function phplayer_allowed_video_extensions() {
            return ['mp4', 'mkv', 'webm', 'mov', 'm4v', 'avi', 'ogv', 'flv', 'wmv', 'ts', 'm2ts', 'mts', 'vob', 'mpeg', 'mpg', '3gp', 'divx', 'rmvb', 'asf', 'f4v', 'm2v'];
        }
    }

    if (!function_exists('phplayer_php_func_enabled')) {
        function phplayer_php_func_enabled($fnName) {
            if (!function_exists($fnName)) {
                return false;
            }
            $disabled = (string)@ini_get('disable_functions');
            if ($disabled !== '') {
                $list = array_map('trim', explode(',', strtolower($disabled)));
                if (in_array(strtolower($fnName), $list, true)) {
                    return false;
                }
            }
            return true;
        }
    }

    if (!function_exists('phplayer_can_exec_process')) {
        function phplayer_can_exec_process() {
            return phplayer_php_func_enabled('proc_open') || phplayer_php_func_enabled('popen');
        }
    }

    if (!function_exists('phplayer_build_shell_cmd')) {
        function phplayer_build_shell_cmd(array $args) {
            $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
            $escaped = array_map(function($a) use ($isWin) {
                $s = (string)$a;
                if ($isWin) {
                    // Evita corrupção de aspas no cmd.exe do Windows
                    return '"' . str_replace('"', '\\"', $s) . '"';
                }
                return escapeshellarg($s);
            }, $args);
            $cmd = implode(' ', $escaped);
            if ($isWin) {
                return '"' . $cmd . '"';
            }
            return $cmd;
        }
    }

    if (!function_exists('phplayer_exec_capture')) {
        function phplayer_exec_capture(array $args, $maxBytes = 262144) {
            if (empty($args)) {
                return ['ok' => false, 'code' => -1, 'stdout' => '', 'stderr' => ''];
            }
            if (phplayer_php_func_enabled('proc_open')) {
                $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                // PHP 7.4+ aceita array em proc_open (ignora cmd.exe e /bin/sh — funciona perfeitamente no Windows e Linux com espaços/acentos)
                $targetCmd = (PHP_VERSION_ID >= 70400) ? $args : phplayer_build_shell_cmd($args);
                $proc = @proc_open($targetCmd, $desc, $pipes, null, null, ['bypass_shell' => true]);
                if (is_resource($proc)) {
                    @fclose($pipes[0]);
                    $stdout = (string)@stream_get_contents($pipes[1], $maxBytes);
                    $stderr = (string)@stream_get_contents($pipes[2], $maxBytes);
                    @fclose($pipes[1]);
                    @fclose($pipes[2]);
                    $code = @proc_close($proc);
                    return ['ok' => true, 'code' => (int)$code, 'stdout' => $stdout, 'stderr' => $stderr];
                }
            }
            if (phplayer_php_func_enabled('popen')) {
                $cmd = phplayer_build_shell_cmd($args) . ' 2>&1';
                $fp = @popen($cmd, 'r');
                if (is_resource($fp)) {
                    $out = '';
                    while (!feof($fp) && strlen($out) < $maxBytes) {
                        $chunk = @fread($fp, 8192);
                        if ($chunk === false || $chunk === '') break;
                        $out .= $chunk;
                    }
                    $code = @pclose($fp);
                    return ['ok' => true, 'code' => (int)$code, 'stdout' => $out, 'stderr' => $out];
                }
            }
            if (phplayer_php_func_enabled('exec')) {
                $cmd = phplayer_build_shell_cmd($args) . ' 2>&1';
                $lines = [];
                $code = -1;
                @exec($cmd, $lines, $code);
                $out = implode("\n", $lines);
                return ['ok' => true, 'code' => (int)$code, 'stdout' => $out, 'stderr' => $out];
            }
            return ['ok' => false, 'code' => -1, 'stdout' => '', 'stderr' => ''];
        }
    }

    if (!function_exists('phplayer_find_media_binary')) {
        function phplayer_find_media_binary($binName, $customFfmpegPath = '') {
            static $cache = [];
            $binName = ($binName === 'ffprobe') ? 'ffprobe' : 'ffmpeg';
            $customClean = trim((string)$customFfmpegPath);
            $cacheKey = $binName . '|' . $customClean;
            if (array_key_exists($cacheKey, $cache)) {
                return $cache[$cacheKey];
            }
            if (!phplayer_can_exec_process() && !phplayer_php_func_enabled('exec')) {
                $cache[$cacheKey] = '';
                return '';
            }
            $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
            $extWin = $isWin ? '.exe' : '';
            $candidates = [];

            // 1) Caminho personalizado configurado nas Configurações
            if ($customClean !== '' && strpos($customClean, "\0") === false) {
                $cPath = rtrim($customClean, '/\\');
                if (preg_match('/(ffmpeg|ffprobe)(\.exe)?$/i', $cPath)) {
                    if ($binName === 'ffmpeg') {
                        $candidates[] = $cPath;
                    } else {
                        $candidates[] = preg_replace('/ffmpeg(\.exe)?$/i', 'ffprobe$1', $cPath);
                    }
                } else {
                    $candidates[] = $cPath . DIRECTORY_SEPARATOR . $binName . $extWin;
                }
            }

            // 2) Variável de ambiente opcional
            $envFfmpeg = trim((string)(getenv('PHPLAYER_FFMPEG_PATH') ?: getenv('FFMPEG_PATH') ?: ''));
            if ($envFfmpeg !== '') {
                $ePath = rtrim($envFfmpeg, '/\\');
                if (preg_match('/(ffmpeg|ffprobe)(\.exe)?$/i', $ePath)) {
                    $candidates[] = ($binName === 'ffmpeg') ? $ePath : preg_replace('/ffmpeg(\.exe)?$/i', 'ffprobe$1', $ePath);
                } else {
                    $candidates[] = $ePath . DIRECTORY_SEPARATOR . $binName . $extWin;
                }
            }

            // 3) Caminhos padrão (Linux, Docker, NAS Synology/QNAP, macOS, Windows/XAMPP/Laragon/Winget/Scoop/Choco)
            if ($isWin) {
                $userProfile = (string)(getenv('USERPROFILE') ?: '');
                $localAppData = (string)(getenv('LOCALAPPDATA') ?: '');
                $candidates = array_merge($candidates, [
                    $binName . '.exe',
                    $binName,
                    __DIR__ . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $binName . '.exe',
                    __DIR__ . DIRECTORY_SEPARATOR . $binName . '.exe',
                    'C:\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\ffmpeg\\' . $binName . '.exe',
                    'D:\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\Program Files\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\Program Files (x86)\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\ProgramData\\chocolatey\\bin\\' . $binName . '.exe',
                    'C:\\laragon\\bin\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\laragon\\bin\\ffmpeg\\' . $binName . '.exe',
                    'C:\\xampp\\ffmpeg\\bin\\' . $binName . '.exe',
                    'C:\\tools\\ffmpeg\\bin\\' . $binName . '.exe'
                ]);
                if ($localAppData !== '') {
                    $candidates[] = $localAppData . '\\Microsoft\\WinGet\\Links\\' . $binName . '.exe';
                }
                if ($userProfile !== '') {
                    $candidates[] = $userProfile . '\\scoop\\shims\\' . $binName . '.exe';
                }
                // Tentar 'where ffmpeg'
                $whereRes = phplayer_exec_capture(['where', $binName], 2048);
                if (!empty($whereRes['ok']) && $whereRes['code'] === 0 && trim($whereRes['stdout']) !== '') {
                    foreach (preg_split('/\r?\n/', trim($whereRes['stdout'])) as $wLine) {
                        $wLine = trim($wLine);
                        if ($wLine !== '') $candidates[] = $wLine;
                    }
                }
            } else {
                $candidates = array_merge($candidates, [
                    $binName,
                    '/usr/bin/' . $binName,
                    '/usr/local/bin/' . $binName,
                    '/bin/' . $binName,
                    '/snap/bin/' . $binName,
                    '/opt/homebrew/bin/' . $binName,
                    '/opt/bin/' . $binName,
                    '/opt/ffmpeg/bin/' . $binName,
                    '/usr/lib/jellyfin-ffmpeg/' . $binName,
                    '/var/packages/ffmpeg/target/bin/' . $binName,
                    '/var/packages/ffmpeg6/target/bin/' . $binName,
                    '/var/packages/ffmpeg7/target/bin/' . $binName,
                    '/volume1/@appstore/ffmpeg/bin/' . $binName,
                    '/volume1/@appstore/ffmpeg6/bin/' . $binName,
                    '/volume1/@appstore/ffmpeg7/bin/' . $binName,
                    '/volume1/@appstore/VideoStation/bin/' . $binName,
                    '/usr/syno/bin/' . $binName,
                    __DIR__ . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $binName,
                    __DIR__ . DIRECTORY_SEPARATOR . $binName
                ]);
                $whichRes = phplayer_exec_capture(['which', $binName], 1024);
                if (!empty($whichRes['ok']) && $whichRes['code'] === 0 && trim($whichRes['stdout']) !== '') {
                    $wLine = trim(strtok(trim($whichRes['stdout']), "\r\n"));
                    if ($wLine !== '') array_unshift($candidates, $wLine);
                }
            }

            $hasOpenBasedir = trim((string)@ini_get('open_basedir')) !== '';
            $seen = [];
            foreach ($candidates as $cand) {
                $cand = trim((string)$cand);
                if ($cand === '' || isset($seen[$cand])) continue;
                $seen[$cand] = true;
                $isAbsolute = (strpos($cand, '/') === 0 || preg_match('/^[A-Za-z]:[\\\\\/]/', $cand));
                // Se open_basedir estiver ativo, is_file() pode falhar falsamente em /usr/bin/ffmpeg mesmo podendo executá-lo
                if ($isAbsolute && !$hasOpenBasedir && !@is_file($cand)) {
                    continue;
                }
                $res = phplayer_exec_capture([$cand, '-version'], 1024);
                if (!empty($res['ok']) && $res['code'] === 0) {
                    $combined = $res['stdout'] . "\n" . $res['stderr'];
                    if (stripos($combined, $binName) !== false || stripos($combined, 'version') !== false) {
                        $cache[$cacheKey] = $cand;
                        return $cand;
                    }
                }
            }
            $cache[$cacheKey] = '';
            return '';
        }
    }

    if (!function_exists('phplayer_get_ffmpeg_diagnostics')) {
        function phplayer_get_ffmpeg_diagnostics($customFfmpegPath = '') {
            $hasProcOpen = phplayer_php_func_enabled('proc_open');
            $hasPopen = phplayer_php_func_enabled('popen');
            $hasExec = phplayer_php_func_enabled('exec');
            $execMethod = $hasProcOpen ? 'proc_open' : ($hasPopen ? 'popen' : ($hasExec ? 'exec' : 'none'));
            $ffmpegBin = phplayer_find_media_binary('ffmpeg', $customFfmpegPath);
            $ffprobeBin = phplayer_find_media_binary('ffprobe', $customFfmpegPath);
            $version = '';
            if ($ffmpegBin !== '') {
                $vRes = phplayer_exec_capture([$ffmpegBin, '-version'], 512);
                if (!empty($vRes['ok'])) {
                    $firstLine = trim(strtok($vRes['stdout'] ?: $vRes['stderr'], "\r\n"));
                    $version = substr($firstLine, 0, 120);
                }
            }
            $reason = '';
            if (!$hasProcOpen && !$hasPopen) {
                $reason = 'As funções PHP proc_open e popen estão desabilitadas no php.ini (disable_functions). Habilite proc_open ou popen para converter áudio AC-3.';
            } elseif ($ffmpegBin === '') {
                $reason = 'FFmpeg não encontrado no servidor PHP. Instale o FFmpeg no servidor ou informe o caminho do executável em Configurações → Sincronização e Mídia.';
            }
            return [
                'ffmpeg_available' => ($ffmpegBin !== '' && ($hasProcOpen || $hasPopen)),
                'ffprobe_available' => ($ffprobeBin !== ''),
                'ffmpeg_path' => $ffmpegBin,
                'ffprobe_path' => $ffprobeBin,
                'ffmpeg_version' => $version,
                'exec_method' => $execMethod,
                'ffmpeg_reason' => $reason
            ];
        }
    }

    if (!function_exists('phplayer_is_strict_ac3_codec')) {
        function phplayer_is_strict_ac3_codec($codec) {
            $c = strtolower(trim((string)$codec));
            if ($c === '') return false;
            return in_array($c, ['ac3', 'ac-3', 'a52', 'eac3', 'e-ac-3', 'ec-3'], true);
        }
    }

    if (!function_exists('phplayer_is_ac3_like_codec')) {
        function phplayer_is_ac3_like_codec($codec) {
            $c = strtolower(trim((string)$codec));
            if ($c === '') return false;
            if (phplayer_is_strict_ac3_codec($c)) return true;
            $ac3Like = [
                'dts', 'dca', 'truehd', 'mlp',
                'pcm_dvd', 'pcm_bluray', 'pcm_s16be', 'pcm_s24le', 'pcm_s16le',
                'wmav2', 'wmapro', 'mp2'
            ];
            return in_array($c, $ac3Like, true);
        }
    }

    if (!function_exists('phplayer_quick_detect_ac3_binary')) {
        function phplayer_quick_detect_ac3_binary($filePath) {
            $res = ['has_ac3' => false, 'codec_hint' => '', 'video_codec_hint' => ''];
            $fp = @fopen($filePath, 'rb');
            if (!$fp) return $res;
            $size = (float)@filesize($filePath);
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            // 1) MP4 / M4V / MOV: navegar pelos boxes de topo até localizar o átomo 'moov' (mesmo em arquivos > 4GB)
            if (in_array($ext, ['mp4', 'm4v', 'mov', '3gp'], true)) {
                $offset = 0;
                $maxBoxes = 64;
                while ($maxBoxes-- > 0 && @fseek($fp, $offset) === 0) {
                    $hdr = @fread($fp, 8);
                    if (!is_string($hdr) || strlen($hdr) < 8) break;
                    $u = unpack('Nsize/a4type', $hdr);
                    $boxSize = (int)$u['size'];
                    $boxType = (string)$u['type'];
                    $hdrLen = 8;
                    if ($boxSize === 1) {
                        $extHdr = @fread($fp, 8);
                        if (!is_string($extHdr) || strlen($extHdr) < 8) break;
                        $u64 = unpack('Nhi/Nlo', $extHdr);
                        $boxSize = ($u64['hi'] * 4294967296) + $u64['lo'];
                        $hdrLen = 16;
                    } elseif ($boxSize === 0) {
                        $boxSize = max(0, $size - $offset);
                    }
                    if ($boxType === 'moov') {
                        $readLen = (int)min(4194304, max(0, $boxSize - $hdrLen));
                        $moov = ($readLen > 0) ? (string)@fread($fp, $readLen) : '';
                        @fclose($fp);
                        if (strpos($moov, 'avc1') !== false || strpos($moov, 'avc3') !== false) {
                            $res['video_codec_hint'] = 'h264';
                        } elseif (strpos($moov, 'hvc1') !== false || strpos($moov, 'hev1') !== false) {
                            $res['video_codec_hint'] = 'hevc';
                        }
                        if (strpos($moov, 'ec-3') !== false || strpos($moov, 'dec3') !== false) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'eac3';
                        } elseif (strpos($moov, 'ac-3') !== false || strpos($moov, 'dac3') !== false) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'ac3';
                        } elseif (strpos($moov, 'dtsc') !== false || strpos($moov, 'dtsh') !== false || strpos($moov, 'dtsl') !== false || strpos($moov, 'dtse') !== false) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'dts';
                        } elseif (strpos($moov, 'mlpa') !== false) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'truehd';
                        }
                        return $res;
                    }
                    if ($boxSize < 8) break;
                    $offset += $boxSize;
                }
                @rewind($fp);
            }

            // 2) Leitura ampliada (1MB início + 512KB fim) para MKV, AVI, VOB, TS, MPG
            $head = (string)@fread($fp, 1048576);
            $tail = '';
            if ($size > 1048576) {
                @fseek($fp, (int)max(0, $size - 524288));
                $tail = (string)@fread($fp, 524288);
            }
            @fclose($fp);
            $buf = $head . $tail;
            if ($buf === '') return $res;

            if (strpos($buf, 'V_MPEG4/ISO/AVC') !== false || strpos($buf, 'avc1') !== false) {
                $res['video_codec_hint'] = 'h264';
            } elseif (strpos($buf, 'V_MPEGH/ISO/HEVC') !== false || strpos($buf, 'hev1') !== false || strpos($buf, 'hvc1') !== false) {
                $res['video_codec_hint'] = 'hevc';
            } elseif (strpos($buf, 'V_MPEG2') !== false) {
                $res['video_codec_hint'] = 'mpeg2video';
            }

            if (strpos($buf, 'A_EAC3') !== false || strpos($buf, 'ec-3') !== false || strpos($buf, 'dec3') !== false) {
                $res['has_ac3'] = true; $res['codec_hint'] = 'eac3'; return $res;
            }
            if (strpos($buf, 'A_AC3') !== false || strpos($buf, 'ac-3') !== false || strpos($buf, 'dac3') !== false) {
                $res['has_ac3'] = true; $res['codec_hint'] = 'ac3'; return $res;
            }
            if (strpos($buf, 'A_DTS') !== false || strpos($buf, 'dtsc') !== false || strpos($buf, 'dtsh') !== false || strpos($buf, 'dtsl') !== false) {
                $res['has_ac3'] = true; $res['codec_hint'] = 'dts'; return $res;
            }
            if (strpos($buf, 'A_TRUEHD') !== false || strpos($buf, 'mlpa') !== false) {
                $res['has_ac3'] = true; $res['codec_hint'] = 'truehd'; return $res;
            }

            // AVI / DivX: localizar chunk strf após auds com WAVE_FORMAT_AC3 (0x2000 = \x00\x20) ou DTS (0x2001 = \x01\x20)
            if (in_array($ext, ['avi', 'divx'], true)) {
                $audsPos = strpos($head, 'auds');
                if ($audsPos !== false) {
                    $strfPos = strpos($head, 'strf', $audsPos);
                    if ($strfPos !== false && $strfPos + 10 <= strlen($head)) {
                        $fmtTag = unpack('vtag', substr($head, $strfPos + 8, 2))['tag'];
                        if ($fmtTag === 0x2000) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'ac3'; return $res;
                        } elseif ($fmtTag === 0x2001) {
                            $res['has_ac3'] = true; $res['codec_hint'] = 'dts'; return $res;
                        }
                    }
                }
            }

            // MPEG-PS / VOB / TS / M2TS: AC-3 private stream 1 (0x000001BD) + syncword 0x0B77
            if (in_array($ext, ['vob', 'mpg', 'mpeg', 'm2v', 'ts', 'm2ts', 'mts'], true)) {
                if (strpos($head, "\x0B\x77") !== false && (strpos($head, "\x00\x00\x01\xBD") !== false || in_array($ext, ['vob', 'ts', 'm2ts', 'mts'], true))) {
                    $res['has_ac3'] = true; $res['codec_hint'] = 'ac3'; return $res;
                }
            }
            return $res;
        }
    }

    if (!function_exists('phplayer_probe_video_media')) {
        function phplayer_probe_video_media($filePath, $customFfmpegPath = '') {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $diag = phplayer_get_ffmpeg_diagnostics($customFfmpegPath);
            $ffmpegBin = $diag['ffmpeg_path'];
            $ffprobeBin = $diag['ffprobe_path'];

            $duration = 0.0;
            $videoCodec = '';
            $audioTracks = [];
            $embeddedChapters = [];
            $probed = false;

            if ($ffprobeBin !== '') {
                $res = phplayer_exec_capture([$ffprobeBin, '-v', 'quiet', '-print_format', 'json', '-show_format', '-show_streams', '-show_chapters', $filePath], 524288);
                if (!empty($res['ok']) && $res['stdout'] !== '') {
                    $data = json_decode($res['stdout'], true);
                    if (is_array($data)) {
                        $probed = true;
                        if (isset($data['format']['duration'])) {
                            $duration = max(0.0, (float)$data['format']['duration']);
                        }
                        if (isset($data['chapters']) && is_array($data['chapters'])) {
                            $chNum = 1;
                            foreach ($data['chapters'] as $chRow) {
                                if (!is_array($chRow)) continue;
                                $startT = isset($chRow['start_time']) ? max(0.0, round((float)$chRow['start_time'], 2)) : 0.0;
                                $chTags = is_array($chRow['tags'] ?? null) ? $chRow['tags'] : [];
                                $chTitle = trim((string)($chTags['title'] ?? $chTags['TITLE'] ?? ''));
                                if ($chTitle === '') {
                                    $chTitle = 'Capítulo ' . str_pad((string)$chNum, 2, '0', STR_PAD_LEFT);
                                }
                                $embeddedChapters[] = [
                                    'title' => mb_substr($chTitle, 0, 160, 'UTF-8'),
                                    'time_seconds' => $startT
                                ];
                                $chNum++;
                                if (count($embeddedChapters) >= 300) break;
                            }
                        }
                        $aIdx = 0;
                        foreach (($data['streams'] ?? []) as $st) {
                            $cType = strtolower((string)($st['codec_type'] ?? ''));
                            $cName = strtolower((string)($st['codec_name'] ?? ''));
                            $disp = is_array($st['disposition'] ?? null) ? $st['disposition'] : [];
                            if ($cType === 'video' && $videoCodec === '' && empty($disp['attached_pic']) && !in_array($cName, ['mjpeg', 'png', 'bmp'], true)) {
                                $videoCodec = $cName;
                            } elseif ($cType === 'audio') {
                                $tags = is_array($st['tags'] ?? null) ? $st['tags'] : [];
                                $lang = (string)($tags['language'] ?? $tags['LANGUAGE'] ?? '');
                                $title = (string)($tags['title'] ?? $tags['TITLE'] ?? '');
                                $channels = (int)($st['channels'] ?? 0);
                                $layout = (string)($st['channel_layout'] ?? '');
                                $isStrictAc3 = phplayer_is_strict_ac3_codec($cName);
                                $isAc3Like = phplayer_is_ac3_like_codec($cName);
                                $browserSafeAudio = in_array($cName, ['aac', 'mp3', 'opus', 'vorbis', 'flac'], true);
                                $audioTracks[] = [
                                    'audio_index' => $aIdx,
                                    'stream_index' => (int)($st['index'] ?? $aIdx),
                                    'codec' => $cName,
                                    'codec_long' => (string)($st['codec_long_name'] ?? strtoupper($cName)),
                                    'channels' => $channels,
                                    'channel_layout' => $layout,
                                    'sample_rate' => (int)($st['sample_rate'] ?? 0),
                                    'language' => $lang,
                                    'title' => $title,
                                    'is_ac3' => $isStrictAc3,
                                    'is_strict_ac3' => $isStrictAc3,
                                    'needs_transcode' => ($isAc3Like || !$browserSafeAudio)
                                ];
                                $aIdx++;
                            }
                        }
                    }
                }
            }

            if (!$probed && $ffmpegBin !== '') {
                $res = phplayer_exec_capture([$ffmpegBin, '-hide_banner', '-i', $filePath], 131072);
                $err = (string)($res['stderr'] ?: $res['stdout']);
                if ($err !== '') {
                    $probed = true;
                    if (preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/i', $err, $dm)) {
                        $duration = ((int)$dm[1] * 3600) + ((int)$dm[2] * 60) + (float)$dm[3];
                    }
                    if (preg_match_all('/Stream\s+#\d+:\d+[^:]*:\s*Video:\s*([a-zA-Z0-9_\-]+)([^\r\n]*)/i', $err, $vms, PREG_SET_ORDER)) {
                        foreach ($vms as $vm) {
                            $vc = strtolower($vm[1]);
                            if (!in_array($vc, ['mjpeg', 'png', 'bmp'], true) && stripos($vm[2], 'attached pic') === false) {
                                $videoCodec = $vc;
                                break;
                            }
                        }
                    }
                    if (preg_match_all('/Stream\s+#\d+:(\d+)(?:\[[^\]]+\])?(?:\(([^)]+)\))?[^:]*:\s*Audio:\s*([a-zA-Z0-9_\-]+)([^\r\n]*)/i', $err, $am, PREG_SET_ORDER)) {
                        $aIdx = 0;
                        foreach ($am as $row) {
                            $cName = strtolower($row[3]);
                            $metaLine = (string)($row[4] ?? '');
                            $channels = (stripos($metaLine, '5.1') !== false) ? 6 : ((stripos($metaLine, '7.1') !== false) ? 8 : ((stripos($metaLine, 'mono') !== false) ? 1 : 2));
                            $layout = (stripos($metaLine, '5.1') !== false) ? '5.1' : ((stripos($metaLine, '7.1') !== false) ? '7.1' : ((stripos($metaLine, 'mono') !== false) ? 'mono' : 'stereo'));
                            $isStrictAc3 = phplayer_is_strict_ac3_codec($cName);
                            $isAc3Like = phplayer_is_ac3_like_codec($cName);
                            $browserSafeAudio = in_array($cName, ['aac', 'mp3', 'opus', 'vorbis', 'flac'], true);
                            $audioTracks[] = [
                                'audio_index' => $aIdx,
                                'stream_index' => (int)$row[1],
                                'codec' => $cName,
                                'codec_long' => strtoupper($cName),
                                'channels' => $channels,
                                'channel_layout' => $layout,
                                'sample_rate' => 0,
                                'language' => (string)($row[2] ?? ''),
                                'title' => '',
                                'is_ac3' => $isStrictAc3,
                                'is_strict_ac3' => $isStrictAc3,
                                'needs_transcode' => ($isAc3Like || !$browserSafeAudio)
                            ];
                            $aIdx++;
                        }
                    }
                }
            }

            $hasStrictAc3 = false;
            $defaultAudioIsAc3 = false;
            $defaultAudioNeedsTranscode = false;
            foreach ($audioTracks as $idx => $tr) {
                if (!empty($tr['is_strict_ac3'])) {
                    $hasStrictAc3 = true;
                }
                if ($idx === 0) {
                    if (!empty($tr['is_strict_ac3'])) {
                        $defaultAudioIsAc3 = true;
                    }
                    if (!empty($tr['needs_transcode'])) {
                        $defaultAudioNeedsTranscode = true;
                    }
                }
            }

            if (!$probed || empty($audioTracks)) {
                $quick = phplayer_quick_detect_ac3_binary($filePath);
                if ($videoCodec === '' && !empty($quick['video_codec_hint'])) {
                    $videoCodec = $quick['video_codec_hint'];
                }
                if (!empty($quick['has_ac3'])) {
                    $quickCodec = strtolower((string)($quick['codec_hint'] ?? ''));
                    $quickIsStrictAc3 = phplayer_is_strict_ac3_codec($quickCodec);
                    if ($quickIsStrictAc3) {
                        $hasStrictAc3 = true;
                        $defaultAudioIsAc3 = true;
                    }
                    $defaultAudioNeedsTranscode = true;
                    if (empty($audioTracks)) {
                        $audioTracks[] = [
                            'audio_index' => 0,
                            'stream_index' => 1,
                            'codec' => $quickCodec ?: 'ac3',
                            'codec_long' => strtoupper($quickCodec ?: 'AC3'),
                            'channels' => 0,
                            'channel_layout' => '',
                            'sample_rate' => 0,
                            'language' => '',
                            'title' => 'Detectado no cabeçalho',
                            'is_ac3' => $quickIsStrictAc3,
                            'is_strict_ac3' => $quickIsStrictAc3,
                            'needs_transcode' => true
                        ];
                    }
                }
            }

            $nonNativeContainers = ['vob', 'avi', 'divx', 'wmv', 'asf', 'flv', 'f4v', 'mpeg', 'mpg', 'm2v', 'ts', 'm2ts', 'mts', 'rmvb'];
            $containerNeedsRemux = in_array($ext, $nonNativeContainers, true);
            $copySafeVideoCodecs = ['h264', 'avc1', 'avc'];
            $needsVideoTranscode = ($videoCodec !== '')
                ? !in_array($videoCodec, $copySafeVideoCodecs, true)
                : in_array($ext, ['vob', 'avi', 'divx', 'wmv', 'asf', 'mpeg', 'mpg', 'm2v', 'rmvb'], true);

            return [
                'ext' => $ext,
                'duration' => round($duration, 2),
                'video_codec' => $videoCodec,
                'audio_tracks' => $audioTracks,
                'embedded_chapters' => $embeddedChapters,
                'has_ac3' => $hasStrictAc3,
                'has_strict_ac3' => $hasStrictAc3,
                'default_audio_is_ac3' => $defaultAudioIsAc3,
                'default_audio_needs_transcode' => $defaultAudioNeedsTranscode,
                'needs_video_transcode' => $needsVideoTranscode,
                'container_needs_remux' => $containerNeedsRemux,
                'ffmpeg_available' => $diag['ffmpeg_available'],
                'ffprobe_available' => $diag['ffprobe_available'],
                'ffmpeg_path' => $diag['ffmpeg_path'],
                'ffmpeg_version' => $diag['ffmpeg_version'],
                'exec_method' => $diag['exec_method'],
                'ffmpeg_reason' => $diag['ffmpeg_reason']
            ];
        }
    }

    if (!function_exists('phplayer_run_ffmpeg_stream_attempt')) {
        function phplayer_run_ffmpeg_stream_attempt(array $args, $transcodeLabel) {
            $firstChunk = '';
            $stderrBuf = '';

            if (phplayer_php_func_enabled('proc_open')) {
                $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                $targetCmd = (PHP_VERSION_ID >= 70400) ? $args : phplayer_build_shell_cmd($args);
                $proc = @proc_open($targetCmd, $desc, $pipes, null, null, ['bypass_shell' => true]);
                if (!is_resource($proc)) {
                    return false;
                }
                @fclose($pipes[0]);
                @stream_set_blocking($pipes[2], false);

                // Ler o primeiro bloco ANTES de enviar cabeçalhos HTTP (permite fallback automático caso -c:v copy falhe)
                while (!feof($pipes[1]) && $firstChunk === '') {
                    $c = @fread($pipes[1], 16384);
                    if ($c !== false && $c !== '') {
                        $firstChunk = $c;
                        break;
                    }
                    $errPart = @fread($pipes[2], 4096);
                    if ($errPart !== false && $errPart !== '') $stderrBuf .= $errPart;
                    $st = @proc_get_status($proc);
                    if (!$st || empty($st['running'])) {
                        $rest = @stream_get_contents($pipes[1], 16384);
                        if (is_string($rest) && $rest !== '') $firstChunk = $rest;
                        break;
                    }
                    usleep(10000);
                }

                if ($firstChunk === '') {
                    $stderrBuf .= (string)@stream_get_contents($pipes[2], 8192);
                    @fclose($pipes[1]);
                    @fclose($pipes[2]);
                    $st = @proc_get_status($proc);
                    if ($st && !empty($st['running'])) @proc_terminate($proc);
                    @proc_close($proc);
                    if (trim($stderrBuf) !== '') {
                        @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'ffmpeg_video.log', date('[Y-m-d H:i:s] ') . "[{$transcodeLabel}] " . trim($stderrBuf) . "\n", FILE_APPEND);
                    }
                    return false;
                }

                if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
                while (ob_get_level()) { @ob_end_clean(); }
                @ini_set('zlib.output_compression', 'Off');
                @set_time_limit(0);
                @ignore_user_abort(false);

                header('Content-Type: video/mp4');
                header('Accept-Ranges: none');
                header('Content-Encoding: identity');
                header('Cache-Control: no-store, no-cache, must-revalidate');
                header('X-Accel-Buffering: no');
                header('X-PHPlayer-Transcode: ' . $transcodeLabel);
                http_response_code(200);

                echo $firstChunk;
                @flush();

                try {
                    while (!feof($pipes[1]) && !connection_aborted()) {
                        $chunk = @fread($pipes[1], 65536);
                        if ($chunk === false || $chunk === '') {
                            $status = @proc_get_status($proc);
                            if (!$status || empty($status['running'])) {
                                break;
                            }
                            usleep(10000);
                            continue;
                        }
                        echo $chunk;
                        @flush();
                    }
                } finally {
                    @fclose($pipes[1]);
                    @fclose($pipes[2]);
                    $st = @proc_get_status($proc);
                    if ($st && !empty($st['running'])) {
                        @proc_terminate($proc);
                    }
                    @proc_close($proc);
                }
                return true;
            }

            // Fallback via popen() quando proc_open está desabilitado no php.ini
            if (phplayer_php_func_enabled('popen')) {
                $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
                $cmd = phplayer_build_shell_cmd($args) . ($isWin ? ' 2>NUL' : ' 2>/dev/null');
                $fp = @popen($cmd, 'rb');
                if (!is_resource($fp)) {
                    return false;
                }
                $firstChunk = (string)@fread($fp, 16384);
                if ($firstChunk === '') {
                    @pclose($fp);
                    return false;
                }

                if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
                while (ob_get_level()) { @ob_end_clean(); }
                @ini_set('zlib.output_compression', 'Off');
                @set_time_limit(0);
                @ignore_user_abort(false);

                header('Content-Type: video/mp4');
                header('Accept-Ranges: none');
                header('Content-Encoding: identity');
                header('Cache-Control: no-store, no-cache, must-revalidate');
                header('X-Accel-Buffering: no');
                header('X-PHPlayer-Transcode: ' . $transcodeLabel . '-popen');
                http_response_code(200);

                echo $firstChunk;
                @flush();
                try {
                    while (!feof($fp) && !connection_aborted()) {
                        $chunk = @fread($fp, 65536);
                        if ($chunk === false || $chunk === '') break;
                        echo $chunk;
                        @flush();
                    }
                } finally {
                    @pclose($fp);
                }
                return true;
            }

            return false;
        }
    }

    if (!function_exists('phplayer_stream_video_ffmpeg')) {
        function phplayer_stream_video_ffmpeg($filePath, $ffmpegBin, $audioTrackIdx = 0, $startSec = 0.0, $transcodeVideo = false) {
            $audioTrackIdx = max(0, min(15, (int)$audioTrackIdx));
            $startSec = max(0.0, (float)$startSec);

            $buildArgs = function($reencodeVideo, $videoMapSpec) use ($ffmpegBin, $filePath, $audioTrackIdx, $startSec) {
                $args = [$ffmpegBin, '-hide_banner', '-loglevel', 'error', '-fflags', '+genpts'];
                if ($startSec > 0.05) {
                    $args[] = '-ss';
                    $args[] = sprintf('%.3F', $startSec);
                }
                $args[] = '-i';
                $args[] = $filePath;
                $args[] = '-map';
                $args[] = $videoMapSpec;
                $args[] = '-map';
                $args[] = '0:a:' . $audioTrackIdx . '?';
                if ($reencodeVideo) {
                    $args[] = '-c:v'; $args[] = 'libx264';
                    $args[] = '-preset'; $args[] = 'ultrafast';
                    $args[] = '-crf'; $args[] = '23';
                    $args[] = '-pix_fmt'; $args[] = 'yuv420p';
                } else {
                    $args[] = '-c:v'; $args[] = 'copy';
                }
                // Converte AC-3 / E-AC-3 / DTS / TrueHD para AAC estéreo 48kHz 256kbps com sincronização de PTS
                $args[] = '-strict'; $args[] = '-2';
                $args[] = '-c:a'; $args[] = 'aac';
                $args[] = '-b:a'; $args[] = '256k';
                $args[] = '-ac'; $args[] = '2';
                $args[] = '-ar'; $args[] = '48000';
                $args[] = '-af'; $args[] = 'aresample=async=1:first_pts=0';
                $args[] = '-avoid_negative_ts'; $args[] = 'make_zero';
                $args[] = '-movflags'; $args[] = 'frag_keyframe+empty_moov+default_base_moof';
                $args[] = '-f'; $args[] = 'mp4';
                $args[] = 'pipe:1';
                return $args;
            };

            // Tentativa 1: cópia de vídeo sem perda (-c:v copy) + áudio AC-3 -> AAC (ignora capas embutidas com 0:V:0)
            if (!$transcodeVideo) {
                if (phplayer_run_ffmpeg_stream_attempt($buildArgs(false, '0:V:0'), 'ac3-to-aac')) {
                    return true;
                }
                // Fallback para FFmpeg antigo que não suporta seletor maiúsculo 0:V:0
                if (phplayer_run_ffmpeg_stream_attempt($buildArgs(false, '0:v:0'), 'ac3-to-aac-v0')) {
                    return true;
                }
            }

            // Tentativa 2 (ou modo full): recodificação rápida H.264 + AAC para contêineres/codecs incompatíveis com -c:v copy
            if (phplayer_run_ffmpeg_stream_attempt($buildArgs(true, '0:V:0'), 'full-h264-aac')) {
                return true;
            }
            return phplayer_run_ffmpeg_stream_attempt($buildArgs(true, '0:v:0'), 'full-h264-aac-v0');
        }
    }

    if (!function_exists('phplayer_extract_video_frame_ffmpeg')) {
        function phplayer_extract_video_frame_ffmpeg($videoPath, $destPath, $customFfmpegPath = '') {
            if (!is_string($videoPath) || $videoPath === '' || !@is_file($videoPath)) {
                return false;
            }
            $diag = phplayer_get_ffmpeg_diagnostics($customFfmpegPath);
            $ffmpegBin = $diag['ffmpeg_path'] ?? '';
            $ffprobeBin = $diag['ffprobe_path'] ?? '';
            if ($ffmpegBin === '') {
                return false;
            }

            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            if (!is_dir($destDir) || !is_writable($destDir)) {
                return false;
            }

            // Descobrir duração para capturar um quadro real do interior do vídeo (evitando tela preta inicial)
            $duration = 0.0;
            if ($ffprobeBin !== '') {
                $pRes = phplayer_exec_capture([
                    $ffprobeBin, '-v', 'error',
                    '-show_entries', 'format=duration',
                    '-of', 'default=noprint_wrappers=1:nokey=1',
                    $videoPath
                ], 2048);
                if (!empty($pRes['ok']) && trim((string)$pRes['stdout']) !== '') {
                    $duration = max(0.0, (float)trim((string)$pRes['stdout']));
                }
            }

            $seekCandidates = [];
            if ($duration >= 30.0) {
                $seekCandidates[] = round(min(max($duration * 0.18, 12.0), 120.0), 2);
                $seekCandidates[] = round(min(max($duration * 0.35, 25.0), 240.0), 2);
                $seekCandidates[] = 3.0;
            } elseif ($duration >= 5.0) {
                $seekCandidates[] = round($duration * 0.30, 2);
                $seekCandidates[] = round($duration * 0.12, 2);
            } elseif ($duration > 0.0) {
                $seekCandidates[] = round($duration * 0.25, 2);
                $seekCandidates[] = 0.0;
            } else {
                $seekCandidates = [25.0, 8.0, 2.0, 0.0];
            }

            $tmpFile = $destPath . '.tmp_' . getmypid() . '_' . mt_rand(1000, 9999) . '.jpg';
            foreach ($seekCandidates as $idxSeek => $sec) {
                @unlink($tmpFile);
                $vf = ($idxSeek === 0)
                    ? "thumbnail=12,scale='min(640,iw)':-2"
                    : "scale='min(640,iw)':-2";
                $args = [$ffmpegBin, '-hide_banner', '-loglevel', 'error'];
                if ($sec > 0.05) {
                    $args[] = '-ss';
                    $args[] = sprintf('%.2F', $sec);
                }
                $args = array_merge($args, [
                    '-i', $videoPath,
                    '-map', '0:V:0',
                    '-an', '-sn', '-dn',
                    '-vf', $vf,
                    '-frames:v', '1',
                    '-q:v', '4',
                    '-f', 'image2',
                    '-y', $tmpFile
                ]);
                phplayer_exec_capture($args, 4096);
                if (@is_file($tmpFile) && @filesize($tmpFile) > 500) {
                    if (@rename($tmpFile, $destPath)) {
                        return true;
                    }
                    if (@copy($tmpFile, $destPath)) {
                        @unlink($tmpFile);
                        return true;
                    }
                }
                // Fallback sem filtro thumbnail caso o codec/stream rejeite o filtro
                if ($idxSeek === 0) {
                    @unlink($tmpFile);
                    $argsSimple = [$ffmpegBin, '-hide_banner', '-loglevel', 'error'];
                    if ($sec > 0.05) {
                        $argsSimple[] = '-ss';
                        $argsSimple[] = sprintf('%.2F', $sec);
                    }
                    $argsSimple = array_merge($argsSimple, [
                        '-i', $videoPath,
                        '-an', '-sn', '-dn',
                        '-vf', "scale='min(640,iw)':-2",
                        '-frames:v', '1',
                        '-q:v', '4',
                        '-f', 'image2',
                        '-y', $tmpFile
                    ]);
                    phplayer_exec_capture($argsSimple, 4096);
                    if (@is_file($tmpFile) && @filesize($tmpFile) > 500) {
                        if (@rename($tmpFile, $destPath)) {
                            return true;
                        }
                        if (@copy($tmpFile, $destPath)) {
                            @unlink($tmpFile);
                            return true;
                        }
                    }
                }
            }
            @unlink($tmpFile);
            return false;
        }
    }

    if (!function_exists('phplayer_format_chapter_timestamp')) {
        function phplayer_format_chapter_timestamp($seconds) {
            $total = max(0, (int)round((float)$seconds));
            $h = (int)floor($total / 3600);
            $m = (int)floor(($total % 3600) / 60);
            $s = $total % 60;
            if ($h > 0) {
                return sprintf('%02d:%02d:%02d', $h, $m, $s);
            }
            return sprintf('%02d:%02d', $m, $s);
        }
    }

    if (!function_exists('phplayer_parse_chapter_time_token')) {
        function phplayer_parse_chapter_time_token($token) {
            $t = trim((string)$token);
            $t = trim($t, "[]() \t");
            if ($t === '') return null;
            $t = str_replace(',', '.', $t);
            if (preg_match('/^(\d{1,2}):(\d{2}):(\d{2}(?:\.\d+)?)$/', $t, $m)) {
                $h = (int)$m[1];
                $min = (int)$m[2];
                $sec = (float)$m[3];
                if ($min >= 60 || $sec >= 60) return null;
                $total = round(($h * 3600) + ($min * 60) + $sec, 2);
                return ($total >= 0 && $total <= 86400) ? $total : null;
            }
            if (preg_match('/^(\d{1,3}):(\d{2}(?:\.\d+)?)$/', $t, $m)) {
                $min = (int)$m[1];
                $sec = (float)$m[2];
                if ($sec >= 60) return null;
                $total = round(($min * 60) + $sec, 2);
                return ($total >= 0 && $total <= 86400) ? $total : null;
            }
            if (preg_match('/^\d+(?:\.\d+)?$/', $t)) {
                $total = round((float)$t, 2);
                return ($total >= 0 && $total <= 86400) ? $total : null;
            }
            return null;
        }
    }

    if (!function_exists('phplayer_find_video_chapters_txt_file')) {
        function phplayer_find_video_chapters_txt_file($videoFilePath) {
            $videoDir = dirname((string)$videoFilePath);
            $baseNoExt = pathinfo((string)$videoFilePath, PATHINFO_FILENAME);
            if ($videoDir === '' || $baseNoExt === '' || strpos($baseNoExt, "\0") !== false) {
                return false;
            }
            $exact = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.txt';
            $foundPath = false;
            if (@is_file($exact) && @is_readable($exact)) {
                $foundPath = $exact;
            } else {
                $targetLower = mb_strtolower($baseNoExt . '.txt', 'UTF-8');
                $entries = phplayer_list_dir_entries($videoDir);
                foreach ($entries as $entry) {
                    if (mb_strtolower((string)$entry, 'UTF-8') === $targetLower) {
                        $cand = $videoDir . DIRECTORY_SEPARATOR . $entry;
                        if (@is_file($cand) && @is_readable($cand)) {
                            $foundPath = $cand;
                            break;
                        }
                    }
                }
            }
            if ($foundPath === false) {
                return false;
            }
            $realDir = @realpath($videoDir);
            $realTxt = @realpath($foundPath);
            if ($realDir !== false && $realTxt !== false) {
                if (!phplayer_path_is_within($realTxt, $realDir) && !phplayer_is_safe_symlink_target($realTxt)) {
                    return false;
                }
                return $realTxt;
            }
            return $foundPath;
        }
    }

    if (!function_exists('phplayer_parse_video_chapters_txt')) {
        function phplayer_parse_video_chapters_txt($txtFilePath) {
            if (!$txtFilePath || !@is_file($txtFilePath) || !@is_readable($txtFilePath)) {
                return [];
            }
            $raw = @file_get_contents($txtFilePath, false, null, 0, 524288);
            if (!is_string($raw) || trim($raw) === '') {
                return [];
            }
            // Remover UTF-8 BOM se presente
            if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
                $raw = substr($raw, 3);
            }
            // Converter arquivos Windows-1252 / ISO-8859-1 salvos pelo Bloco de Notas para UTF-8
            if (!preg_match('//u', $raw)) {
                if (function_exists('mb_convert_encoding')) {
                    $conv = @mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
                    if (is_string($conv) && $conv !== '') {
                        $raw = $conv;
                    }
                } elseif (function_exists('iconv')) {
                    $conv = @iconv('Windows-1252', 'UTF-8//IGNORE', $raw);
                    if (is_string($conv) && $conv !== '') {
                        $raw = $conv;
                    }
                }
            }
            $raw = str_replace(["\r\n", "\r"], "\n", $raw);
            $lines = explode("\n", $raw);

            // Suporte opcional ao formato OGM de DVD (CHAPTER01=00:00:00.000 / CHAPTER01NAME=Titulo)
            $ogmTimes = [];
            $ogmNames = [];
            foreach ($lines as $ln) {
                $tLn = trim($ln);
                if (preg_match('/^CHAPTER(\d+)\s*=\s*([0-9:.,]+)$/i', $tLn, $om)) {
                    $sec = phplayer_parse_chapter_time_token($om[2]);
                    if ($sec !== null) {
                        $ogmTimes[$om[1]] = $sec;
                    }
                } elseif (preg_match('/^CHAPTER(\d+)NAME\s*=\s*(.*)$/i', $tLn, $om)) {
                    $ogmNames[$om[1]] = trim($om[2]);
                }
            }

            $chapters = [];
            if (!empty($ogmTimes)) {
                foreach ($ogmTimes as $numKey => $secVal) {
                    $titleRaw = isset($ogmNames[$numKey]) && trim($ogmNames[$numKey]) !== ''
                        ? $ogmNames[$numKey]
                        : ('Capítulo ' . (int)$numKey);
                    $subtitleRaw = '';
                    if (strpos($titleRaw, '||') !== false) {
                        $splitParts = explode('||', $titleRaw, 2);
                        $titleRaw = trim($splitParts[0]);
                        $subtitleRaw = trim($splitParts[1] ?? '');
                    }
                    $titleClean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim($titleRaw));
                    $titleClean = mb_substr(trim((string)$titleClean), 0, 160, 'UTF-8');
                    $subClean = phplayer_sanitize_chapter_subtitle($subtitleRaw);
                    if ($titleClean !== '') {
                        $chapters[] = [
                            'title' => $titleClean,
                            'time_seconds' => $secVal,
                            'subtitle' => $subClean
                        ];
                    }
                    if (count($chapters) >= 300) break;
                }
            } else {
                foreach ($lines as $ln) {
                    $tLn = trim($ln);
                    if ($tLn === '' || strpos($tLn, '#') === 0 || strpos($tLn, '//') === 0) {
                        continue;
                    }
                    // Remover numeração inicial opcional como "01. " ou "01) " apenas quando seguida por tempo
                    $workLn = preg_replace('/^\d{1,3}[\.\)]\s+(?=(?:\[|\()?\d{1,3}:\d{2})/', '', $tLn);
                    $sec = null;
                    $titleRaw = '';
                    $subtitleRaw = '';

                    // Formato 1: [HH:MM:SS] Título [|| Legenda] | HH:MM:SS - Título | MM:SS Título
                    if (preg_match('/^[\[\(]?(\d{1,3}:\d{2}(?::\d{2})?(?:[.,]\d+)?)[\]\)]?\s*(?:[-–—|•:]+\s*|\s+)(.+)$/u', $workLn, $m)) {
                        $sec = phplayer_parse_chapter_time_token($m[1]);
                        $titleRaw = trim($m[2]);
                        if (strpos($titleRaw, '||') !== false) {
                            $splitParts = explode('||', $titleRaw, 2);
                            $titleRaw = trim($splitParts[0]);
                            $subtitleRaw = trim($splitParts[1] ?? '');
                        }
                    }
                    // Formato 2: Título - HH:MM:SS | Título (MM:SS) | Título [MM:SS]
                    elseif (preg_match('/^(.+?)\s*(?:[-–—|•]+\s*|\s+)[\[\(]?(\d{1,3}:\d{2}(?::\d{2})?(?:[.,]\d+)?)[\]\)]?$/u', $workLn, $m)) {
                        $sec = phplayer_parse_chapter_time_token($m[2]);
                        $titleRaw = trim($m[1]);
                        if (strpos($titleRaw, '||') !== false) {
                            $splitParts = explode('||', $titleRaw, 2);
                            $titleRaw = trim($splitParts[0]);
                            $subtitleRaw = trim($splitParts[1] ?? '');
                        }
                    }

                    if ($sec === null || $titleRaw === '') {
                        continue;
                    }
                    $titleClean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $titleRaw);
                    $titleClean = mb_substr(trim((string)$titleClean), 0, 160, 'UTF-8');
                    if ($titleClean === '') {
                        continue;
                    }
                    $chapters[] = [
                        'title' => $titleClean,
                        'time_seconds' => $sec,
                        'subtitle' => phplayer_sanitize_chapter_subtitle($subtitleRaw)
                    ];
                    if (count($chapters) >= 300) {
                        break;
                    }
                }
            }

            if (empty($chapters)) {
                return [];
            }

            usort($chapters, function($a, $b) {
                if ($a['time_seconds'] == $b['time_seconds']) {
                    return strcasecmp($a['title'], $b['title']);
                }
                return ($a['time_seconds'] < $b['time_seconds']) ? -1 : 1;
            });

            return $chapters;
        }
    }

    if (!function_exists('phplayer_sanitize_chapter_subtitle')) {
        function phplayer_sanitize_chapter_subtitle($raw) {
            $s = (string)$raw;
            if ($s === '') return '';
            if (substr($s, 0, 3) === "\xEF\xBB\xBF") {
                $s = substr($s, 3);
            }
            if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
                if (function_exists('mb_convert_encoding')) {
                    $conv = @mb_convert_encoding($s, 'UTF-8', 'Windows-1252,ISO-8859-1');
                    if (is_string($conv) && $conv !== '') $s = $conv;
                }
            }
            $s = str_replace(["\r\n", "\r"], "\n", $s);
            $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $s);
            $s = trim((string)$s);
            if ($s === '') return '';
            if (strlen($s) > 60000) {
                $s = mb_strcut($s, 0, 60000, 'UTF-8');
            }
            return $s;
        }
    }

    if (!function_exists('phplayer_ensure_video_chapters_table')) {
        function phplayer_ensure_video_chapters_table($pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS video_chapters (
                id INT AUTO_INCREMENT PRIMARY KEY,
                video_key VARCHAR(64) NOT NULL,
                media_type VARCHAR(20) NOT NULL DEFAULT 'shows',
                rel_file VARCHAR(1000) NOT NULL,
                title VARCHAR(255) NOT NULL,
                time_seconds DOUBLE NOT NULL DEFAULT 0,
                subtitle LONGTEXT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_video_chapters_key (video_key, time_seconds)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            try {
                $colCheck = $pdo->query("SHOW COLUMNS FROM video_chapters LIKE 'subtitle'");
                if ($colCheck && !$colCheck->fetch(PDO::FETCH_ASSOC)) {
                    $pdo->exec("ALTER TABLE video_chapters ADD COLUMN subtitle LONGTEXT NULL AFTER time_seconds");
                }
            } catch (Throwable $eColSub) {}
        }
    }

    if (!function_exists('phplayer_convert_srt_to_vtt')) {
        function phplayer_convert_srt_to_vtt($raw) {
            $s = (string)$raw;
            if (substr($s, 0, 3) === "\xEF\xBB\xBF") {
                $s = substr($s, 3);
            }
            if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
                if (function_exists('mb_convert_encoding')) {
                    $conv = @mb_convert_encoding($s, 'UTF-8', 'Windows-1252,ISO-8859-1');
                    if (is_string($conv) && $conv !== '') $s = $conv;
                }
            }
            $s = str_replace(["\r\n", "\r"], "\n", $s);
            $s = preg_replace('/(\d{2}:\d{2}:\d{2}),(\d{3})/', '$1.$2', $s);
            if (stripos(ltrim($s), 'WEBVTT') !== 0) {
                $s = "WEBVTT\n\n" . ltrim($s);
            }
            return $s;
        }
    }

    if (!function_exists('phplayer_write_video_chapters_txt')) {
        function phplayer_write_video_chapters_txt($videoFilePath, $chapters) {
            $videoDir = dirname((string)$videoFilePath);
            $baseNoExt = pathinfo((string)$videoFilePath, PATHINFO_FILENAME);
            if ($videoDir === '' || $baseNoExt === '' || strpos($baseNoExt, "\0") !== false || strpos($baseNoExt, '/') !== false || strpos($baseNoExt, '\\') !== false) {
                return ['ok' => false, 'file' => '', 'deleted' => false];
            }

            $existing = phplayer_find_video_chapters_txt_file($videoFilePath);
            $txtPath = ($existing !== false) ? $existing : ($videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.txt');
            $txtBase = basename($txtPath);

            // Impedir gravação através de symlink externo não seguro
            if (@is_link($txtPath)) {
                $realDir = @realpath($videoDir);
                $realTarget = @realpath($txtPath);
                if ($realDir === false || $realTarget === false || !phplayer_path_is_within($realTarget, $realDir)) {
                    return ['ok' => false, 'file' => $txtBase, 'deleted' => false];
                }
            }

            if (empty($chapters)) {
                if (@file_exists($txtPath)) {
                    if (@unlink($txtPath)) {
                        return ['ok' => true, 'file' => $txtBase, 'deleted' => true];
                    }
                    $cleared = @file_put_contents($txtPath, '');
                    return ['ok' => ($cleared !== false), 'file' => $txtBase, 'deleted' => ($cleared !== false)];
                }
                return ['ok' => true, 'file' => $txtBase, 'deleted' => false];
            }

            $lines = [];
            foreach ($chapters as $ch) {
                if (!is_array($ch)) continue;
                $cTitle = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim((string)($ch['title'] ?? '')));
                $cTitle = mb_substr(trim((string)$cTitle), 0, 160, 'UTF-8');
                $cTime = isset($ch['time_seconds']) && is_numeric($ch['time_seconds']) ? (float)$ch['time_seconds'] : null;
                if ($cTitle === '' || $cTime === null || !is_finite($cTime) || $cTime < 0 || $cTime > 86400) continue;
                $line = phplayer_format_chapter_timestamp($cTime) . ' ' . $cTitle;
                $cSub = isset($ch['subtitle']) ? phplayer_sanitize_chapter_subtitle($ch['subtitle']) : '';
                if ($cSub !== '' && strpos($cSub, "\n") === false && strpos($cSub, '-->') === false && !preg_match('/^\[\d{1,2}:\d{2}/', $cSub) && mb_strlen($cSub, 'UTF-8') <= 240) {
                    $line .= ' || ' . $cSub;
                }
                $lines[] = $line;
            }
            $content = implode("\n", $lines) . "\n";

            $written = @file_put_contents($txtPath, $content, LOCK_EX);
            if ($written === false) {
                // Fallback para compartilhamentos SMB/NAS sem suporte a flock
                $written = @file_put_contents($txtPath, $content);
            }
            return ['ok' => ($written !== false), 'file' => $txtBase, 'deleted' => false];
        }
    }

    if (!function_exists('phplayer_sanitize_chapter_srt_filename')) {
        function phplayer_sanitize_chapter_srt_filename($title) {
            $s = trim((string)$title);
            if ($s === '') return '';
            $s = str_replace("\0", '', $s);
            $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s);
            $s = preg_replace('/[\/\\\\:*?"<>|]+/', ' - ', (string)$s);
            $s = preg_replace('/\s+/', ' ', (string)$s);
            $s = trim((string)$s, " .-\t\n\r\0\x0B");
            if ($s === '' || $s === '.' || $s === '..') return '';
            if (function_exists('mb_substr')) {
                $s = trim(mb_substr($s, 0, 150, 'UTF-8'), " .");
            } else {
                $s = trim(substr($s, 0, 150), " .");
            }
            if ($s === '' || $s === '.' || $s === '..' || strpos($s, '/') !== false || strpos($s, '\\') !== false) {
                return '';
            }
            return $s;
        }
    }

    if (!function_exists('phplayer_format_srt_timestamp')) {
        function phplayer_format_srt_timestamp($seconds) {
            $sec = max(0.0, (float)$seconds);
            $totalMs = (int)round($sec * 1000);
            $ms = $totalMs % 1000;
            $totalSec = (int)floor($totalMs / 1000);
            $s = $totalSec % 60;
            $m = (int)floor($totalSec / 60) % 60;
            $h = (int)floor($totalSec / 3600);
            return sprintf('%02d:%02d:%02d,%03d', $h, $m, $s, $ms);
        }
    }

    if (!function_exists('phplayer_parse_srt_time_token')) {
        function phplayer_parse_srt_time_token($raw) {
            $clean = str_replace(',', '.', trim((string)$raw));
            if (!preg_match('/^(?:(\d{1,2}):)?(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?$/', $clean, $m)) {
                return null;
            }
            $h = ($m[1] !== '') ? (int)$m[1] : 0;
            $min = (int)$m[2];
            $sec = (int)$m[3];
            $ms = isset($m[4]) && $m[4] !== '' ? (int)str_pad($m[4], 3, '0', STR_PAD_RIGHT) : 0;
            return ($h * 3600) + ($min * 60) + $sec + ($ms / 1000.0);
        }
    }

    if (!function_exists('phplayer_format_chapter_subtitle_as_srt')) {
        function phplayer_format_chapter_subtitle_as_srt($rawSubtitle, $chapterStartSec, $nextChapterStartSec = null) {
            $raw = phplayer_sanitize_chapter_subtitle($rawSubtitle);
            if ($raw === '') return '';
            $chStart = max(0.0, (float)$chapterStartSec);
            $chEnd = ($nextChapterStartSec !== null && (float)$nextChapterStartSec > $chStart)
                ? (float)$nextChapterStartSec
                : ($chStart + 60.0);

            // 1. Já está em formato SRT / WebVTT (blocos com "-->")
            if (strpos($raw, '-->') !== false) {
                $lines = explode("\n", $raw);
                $cues = [];
                $count = count($lines);
                $i = 0;
                while ($i < $count) {
                    $ln = trim($lines[$i]);
                    if (strpos($ln, '-->') !== false && preg_match('/((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\s*-->\s*((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)/', $ln, $m)) {
                        $s = phplayer_parse_srt_time_token($m[1]);
                        $e = phplayer_parse_srt_time_token($m[2]);
                        $textLines = [];
                        $i++;
                        while ($i < $count && trim($lines[$i]) !== '') {
                            $textLines[] = rtrim($lines[$i]);
                            $i++;
                        }
                        $txt = trim(implode("\n", $textLines));
                        if ($s !== null && $e !== null && $e > $s && $txt !== '') {
                            $cues[] = ['start' => $s, 'end' => $e, 'text' => $txt];
                        }
                        continue;
                    }
                    $i++;
                }
                if (!empty($cues)) {
                    $out = [];
                    foreach ($cues as $idx => $cue) {
                        $out[] = ($idx + 1) . "\n"
                            . phplayer_format_srt_timestamp($cue['start']) . ' --> ' . phplayer_format_srt_timestamp($cue['end']) . "\n"
                            . $cue['text'];
                    }
                    return implode("\n\n", $out) . "\n";
                }
            }

            // 2. Formato LRC ([mm:ss.xx] Texto) -> converter para SRT numerado
            $lrcEntries = [];
            foreach (explode("\n", $raw) as $line) {
                if (preg_match_all('/\[(\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\]/', $line, $matches)) {
                    $txt = trim((string)preg_replace('/\[[^\]]+\]/', '', $line));
                    if ($txt === '') continue;
                    foreach ($matches[1] as $tok) {
                        $tSec = phplayer_parse_srt_time_token($tok);
                        if ($tSec !== null) {
                            $lrcEntries[] = ['start' => $tSec, 'text' => $txt];
                        }
                    }
                }
            }
            if (!empty($lrcEntries)) {
                usort($lrcEntries, function($a, $b) {
                    return ($a['start'] < $b['start']) ? -1 : (($a['start'] > $b['start']) ? 1 : 0);
                });
                $out = [];
                $totalLrc = count($lrcEntries);
                for ($k = 0; $k < $totalLrc; $k++) {
                    $st = $lrcEntries[$k]['start'];
                    $en = ($k + 1 < $totalLrc) ? $lrcEntries[$k + 1]['start'] : ($st + 6.0);
                    $en = max($st + 1.5, min($en, $st + 12.0));
                    $out[] = ($k + 1) . "\n"
                        . phplayer_format_srt_timestamp($st) . ' --> ' . phplayer_format_srt_timestamp($en) . "\n"
                        . $lrcEntries[$k]['text'];
                }
                return implode("\n\n", $out) . "\n";
            }

            // 3. Texto livre -> gerar bloco SRT válido no intervalo do capítulo
            return "1\n"
                . phplayer_format_srt_timestamp($chStart) . ' --> ' . phplayer_format_srt_timestamp($chEnd) . "\n"
                . $raw . "\n";
        }
    }

    if (!function_exists('phplayer_resolve_show_artist_dir')) {
        function phplayer_resolve_show_artist_dir($pdo, $cleanRel, $videoFilePath) {
            $fallbackDir = dirname((string)$videoFilePath);
            $cfgCh = phplayer_get_media_dirs_config($pdo);
            $realBaseCh = phplayer_resolve_dir_path($cfgCh['videos_dir'], false);
            if ($realBaseCh === false || !phplayer_dir_is_accessible($realBaseCh)) {
                return $fallbackDir;
            }
            $segs = explode('/', ltrim(str_replace('\\', '/', trim((string)$cleanRel)), '/'));
            if (count($segs) >= 2 && $segs[0] !== '' && $segs[0] !== '.' && $segs[0] !== '..') {
                $artistEntry = phplayer_resolve_child_entry($realBaseCh, $segs[0]);
                if ($artistEntry !== false && !empty($artistEntry['is_dir']) && !empty($artistEntry['path'])) {
                    $candDir = $artistEntry['path'];
                    $realCand = @realpath($candDir);
                    $rootCanon = @realpath($realBaseCh) ?: $realBaseCh;
                    if ($realCand === false || phplayer_path_is_within($realCand, $rootCanon) || phplayer_path_is_within($realCand, $realBaseCh) || phplayer_is_safe_symlink_target($realCand)) {
                        return ($realCand !== false) ? $realCand : $candDir;
                    }
                }
            }
            return $fallbackDir;
        }
    }

    if (!function_exists('phplayer_find_chapter_srt_file')) {
        function phplayer_find_chapter_srt_file($artistDir, $videoDir, $chapterTitle) {
            $safeBase = phplayer_sanitize_chapter_srt_filename($chapterTitle);
            if ($safeBase === '') return false;
            $dirsToCheck = [];
            if ($artistDir !== '' && @is_dir($artistDir)) $dirsToCheck[] = $artistDir;
            if ($videoDir !== '' && $videoDir !== $artistDir && @is_dir($videoDir)) $dirsToCheck[] = $videoDir;

            $targetLower = mb_strtolower($safeBase . '.srt', 'UTF-8');
            foreach ($dirsToCheck as $dir) {
                $direct = $dir . DIRECTORY_SEPARATOR . $safeBase . '.srt';
                if (@is_file($direct) && @is_readable($direct)) {
                    return $direct;
                }
                $entries = @scandir($dir);
                if (is_array($entries)) {
                    foreach ($entries as $entry) {
                        if ($entry === '.' || $entry === '..') continue;
                        if (mb_strtolower($entry, 'UTF-8') === $targetLower) {
                            $cand = $dir . DIRECTORY_SEPARATOR . $entry;
                            if (@is_file($cand) && @is_readable($cand)) {
                                return $cand;
                            }
                        }
                    }
                }
            }
            return false;
        }
    }

    if (!function_exists('phplayer_sync_chapter_srt_files')) {
        function phplayer_sync_chapter_srt_files($artistDir, $videoFilePath, $normalizedChapters, $previousChapters = []) {
            $res = [
                'ok' => true,
                'dir' => basename((string)$artistDir),
                'saved_count' => 0,
                'deleted_count' => 0,
                'files' => []
            ];
            if ($artistDir === '' || !@is_dir($artistDir)) {
                $res['ok'] = false;
                return $res;
            }
            $realArtistDir = @realpath($artistDir);
            $videoBaseLower = mb_strtolower((string)pathinfo((string)$videoFilePath, PATHINFO_FILENAME), 'UTF-8');
            $activeFileLowerSet = [];

            $totalCh = count($normalizedChapters);
            for ($i = 0; $i < $totalCh; $i++) {
                $ch = $normalizedChapters[$i];
                $cSub = isset($ch['subtitle']) ? phplayer_sanitize_chapter_subtitle($ch['subtitle']) : '';
                if ($cSub === '') continue;
                $safeBase = phplayer_sanitize_chapter_srt_filename($ch['title'] ?? '');
                if ($safeBase === '') continue;

                $nextTime = ($i + 1 < $totalCh && isset($normalizedChapters[$i + 1]['time_seconds']))
                    ? (float)$normalizedChapters[$i + 1]['time_seconds']
                    : null;
                $srtContent = phplayer_format_chapter_subtitle_as_srt($cSub, (float)($ch['time_seconds'] ?? 0), $nextTime);
                if ($srtContent === '') continue;

                $srtFileName = $safeBase . '.srt';
                $srtPath = rtrim((string)$artistDir, "/\\") . DIRECTORY_SEPARATOR . $srtFileName;
                if (@is_link($srtPath)) {
                    $realTarget = @realpath($srtPath);
                    if ($realArtistDir === false || $realTarget === false || !phplayer_path_is_within($realTarget, $realArtistDir)) {
                        $res['ok'] = false;
                        continue;
                    }
                }
                $written = @file_put_contents($srtPath, $srtContent, LOCK_EX);
                if ($written === false) {
                    $written = @file_put_contents($srtPath, $srtContent);
                }
                if ($written !== false) {
                    $res['saved_count']++;
                    $res['files'][] = $srtFileName;
                    $activeFileLowerSet[mb_strtolower($safeBase, 'UTF-8')] = true;
                } else {
                    $res['ok'] = false;
                }
            }

            // Remover arquivos .srt antigos de capítulos deste vídeo que tiveram a legenda limpa, renomeada ou removida
            if (is_array($previousChapters)) {
                foreach ($previousChapters as $prev) {
                    $prevSub = trim((string)($prev['subtitle'] ?? ''));
                    if ($prevSub === '') continue;
                    $prevBase = phplayer_sanitize_chapter_srt_filename($prev['title'] ?? '');
                    if ($prevBase === '') continue;
                    $prevLower = mb_strtolower($prevBase, 'UTF-8');
                    if (isset($activeFileLowerSet[$prevLower])) continue;
                    // Nunca apagar legenda geral com o mesmo nome do arquivo de vídeo
                    if ($videoBaseLower !== '' && $prevLower === $videoBaseLower) continue;

                    $oldPath = phplayer_find_chapter_srt_file($artistDir, '', $prev['title'] ?? '');
                    if ($oldPath !== false && @is_file($oldPath)) {
                        $realOld = @realpath($oldPath);
                        if ($realArtistDir === false || $realOld === false || phplayer_path_is_within($realOld, $realArtistDir)) {
                            if (@unlink($oldPath)) {
                                $res['deleted_count']++;
                            }
                        }
                    }
                }
            }

            return $res;
        }
    }

    if (!function_exists('phplayer_sanitize_full_show_subtitle')) {
        function phplayer_sanitize_full_show_subtitle($raw) {
            $s = (string)$raw;
            if ($s === '') return '';
            if (substr($s, 0, 3) === "\xEF\xBB\xBF") {
                $s = substr($s, 3);
            }
            if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
                if (function_exists('mb_convert_encoding')) {
                    $conv = @mb_convert_encoding($s, 'UTF-8', 'Windows-1252,ISO-8859-1');
                    if (is_string($conv) && $conv !== '') $s = $conv;
                }
            }
            $s = str_replace(["\r\n", "\r"], "\n", $s);
            $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $s);
            $s = trim((string)$s);
            if ($s === '') return '';
            if (function_exists('mb_strlen') && mb_strlen($s, 'UTF-8') > 1500000) {
                $s = mb_substr($s, 0, 1500000, 'UTF-8');
            } elseif (strlen($s) > 2000000) {
                $s = substr($s, 0, 2000000);
            }
            return $s;
        }
    }

    if (!function_exists('phplayer_parse_subtitle_cues_php')) {
        function phplayer_parse_subtitle_cues_php($rawSubtitle, $chapterStartSec = 0.0, $nextChapterStartSec = null, $applyChapterOffset = true) {
            $raw = phplayer_sanitize_full_show_subtitle($rawSubtitle);
            if ($raw === '') return [];
            $chStart = max(0.0, (float)$chapterStartSec);
            $chEnd = ($nextChapterStartSec !== null && (float)$nextChapterStartSec > $chStart)
                ? (float)$nextChapterStartSec
                : ($chStart + 60.0);

            // 1. Formato SRT / WebVTT ("-->")
            if (strpos($raw, '-->') !== false) {
                $lines = explode("\n", $raw);
                $cues = [];
                $count = count($lines);
                $i = 0;
                while ($i < $count) {
                    $ln = trim($lines[$i]);
                    if (strpos($ln, '-->') !== false && preg_match('/((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\s*-->\s*((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)/', $ln, $m)) {
                        $s = phplayer_parse_srt_time_token($m[1]);
                        $e = phplayer_parse_srt_time_token($m[2]);
                        $textLines = [];
                        $i++;
                        while ($i < $count && trim($lines[$i]) !== '') {
                            $textLines[] = rtrim($lines[$i]);
                            $i++;
                        }
                        $txt = trim(implode("\n", $textLines));
                        if ($s !== null && $e !== null && $e > $s && $txt !== '') {
                            $cues[] = ['start' => $s, 'end' => $e, 'text' => $txt];
                        }
                        continue;
                    }
                    $i++;
                }
                if (!empty($cues)) {
                    if ($applyChapterOffset && $chStart > 5.0 && $cues[0]['start'] < ($chStart - 2.0)) {
                        foreach ($cues as &$cRef) {
                            $cRef['start'] += $chStart;
                            $cRef['end'] += $chStart;
                        }
                        unset($cRef);
                    }
                    return $cues;
                }
            }

            // 2. Formato LRC ([mm:ss.xx] Texto)
            $lrcEntries = [];
            foreach (explode("\n", $raw) as $line) {
                if (preg_match_all('/\[(\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\]/', $line, $matches)) {
                    $txt = trim((string)preg_replace('/\[[^\]]+\]/', '', $line));
                    if ($txt === '') continue;
                    foreach ($matches[1] as $tok) {
                        $tSec = phplayer_parse_srt_time_token($tok);
                        if ($tSec !== null) {
                            $lrcEntries[] = ['start' => $tSec, 'text' => $txt];
                        }
                    }
                }
            }
            if (!empty($lrcEntries)) {
                usort($lrcEntries, function($a, $b) {
                    return ($a['start'] < $b['start']) ? -1 : (($a['start'] > $b['start']) ? 1 : 0);
                });
                $needsOffset = $applyChapterOffset && $chStart > 5.0 && $lrcEntries[0]['start'] < ($chStart - 2.0);
                $offset = $needsOffset ? $chStart : 0.0;
                $cues = [];
                $totalLrc = count($lrcEntries);
                for ($k = 0; $k < $totalLrc; $k++) {
                    $st = $lrcEntries[$k]['start'] + $offset;
                    $en = ($k + 1 < $totalLrc) ? ($lrcEntries[$k + 1]['start'] + $offset) : ($st + 6.0);
                    $en = max($st + 1.5, min($en, $st + 12.0));
                    $cues[] = ['start' => $st, 'end' => $en, 'text' => $lrcEntries[$k]['text']];
                }
                return $cues;
            }

            // 3. Texto livre -> bloco único no intervalo do capítulo
            return [
                ['start' => $chStart, 'end' => $chEnd, 'text' => $raw]
            ];
        }
    }

    if (!function_exists('phplayer_format_cues_as_srt')) {
        function phplayer_format_cues_as_srt($cues) {
            if (!is_array($cues) || empty($cues)) return '';
            usort($cues, function($a, $b) {
                $sa = (float)($a['start'] ?? 0);
                $sb = (float)($b['start'] ?? 0);
                if ($sa < $sb) return -1;
                if ($sa > $sb) return 1;
                return ((float)($a['end'] ?? 0)) <=> ((float)($b['end'] ?? 0));
            });
            $out = [];
            $idx = 1;
            foreach ($cues as $cue) {
                $s = max(0.0, (float)($cue['start'] ?? 0));
                $e = max($s + 0.2, (float)($cue['end'] ?? ($s + 3.0)));
                $txt = trim((string)($cue['text'] ?? ''));
                if ($txt === '') continue;
                $out[] = $idx . "\n"
                    . phplayer_format_srt_timestamp($s) . ' --> ' . phplayer_format_srt_timestamp($e) . "\n"
                    . $txt;
                $idx++;
            }
            return !empty($out) ? (implode("\n\n", $out) . "\n") : '';
        }
    }

    if (!function_exists('phplayer_format_full_show_subtitle_as_srt')) {
        function phplayer_format_full_show_subtitle_as_srt($rawSubtitle) {
            $cues = phplayer_parse_subtitle_cues_php($rawSubtitle, 0.0, 60.0, false);
            return phplayer_format_cues_as_srt($cues);
        }
    }

    if (!function_exists('phplayer_build_merged_show_srt_from_chapters')) {
        function phplayer_build_merged_show_srt_from_chapters($chapters) {
            if (!is_array($chapters) || empty($chapters)) return '';
            $allCues = [];
            $total = count($chapters);
            for ($i = 0; $i < $total; $i++) {
                $ch = $chapters[$i];
                $rawSub = trim((string)($ch['subtitle'] ?? ''));
                if ($rawSub === '') continue;
                $chStart = max(0.0, (float)($ch['time_seconds'] ?? 0));
                $nextStart = ($i + 1 < $total && isset($chapters[$i + 1]['time_seconds']))
                    ? (float)$chapters[$i + 1]['time_seconds']
                    : null;
                $cues = phplayer_parse_subtitle_cues_php($rawSub, $chStart, $nextStart, true);
                foreach ($cues as $c) {
                    $allCues[] = $c;
                }
            }
            return phplayer_format_cues_as_srt($allCues);
        }
    }

    if (!function_exists('phplayer_find_full_show_subtitle_file')) {
        function phplayer_find_full_show_subtitle_file($videoFilePath, $artistDir = '') {
            $videoDir = dirname((string)$videoFilePath);
            $baseNoExt = (string)pathinfo((string)$videoFilePath, PATHINFO_FILENAME);
            if ($baseNoExt === '') return false;

            $dirsToCheck = [];
            if ($videoDir !== '' && @is_dir($videoDir)) $dirsToCheck[] = $videoDir;
            if ($artistDir !== '' && $artistDir !== $videoDir && @is_dir($artistDir)) $dirsToCheck[] = $artistDir;

            $targetSrtLower = mb_strtolower($baseNoExt . '.srt', 'UTF-8');
            $targetVttLower = mb_strtolower($baseNoExt . '.vtt', 'UTF-8');

            foreach ($dirsToCheck as $dir) {
                foreach (['srt', 'vtt'] as $ext) {
                    $direct = rtrim($dir, "/\\") . DIRECTORY_SEPARATOR . $baseNoExt . '.' . $ext;
                    if (@is_file($direct) && @is_readable($direct)) {
                        return [
                            'path' => $direct,
                            'ext' => $ext,
                            'filename' => basename($direct),
                            'dir' => basename($dir)
                        ];
                    }
                }
                $entries = @scandir($dir);
                if (is_array($entries)) {
                    $foundVtt = null;
                    foreach ($entries as $entry) {
                        if ($entry === '.' || $entry === '..') continue;
                        $low = mb_strtolower($entry, 'UTF-8');
                        if ($low === $targetSrtLower) {
                            $cand = rtrim($dir, "/\\") . DIRECTORY_SEPARATOR . $entry;
                            if (@is_file($cand) && @is_readable($cand)) {
                                return [
                                    'path' => $cand,
                                    'ext' => 'srt',
                                    'filename' => $entry,
                                    'dir' => basename($dir)
                                ];
                            }
                        } elseif ($low === $targetVttLower && $foundVtt === null) {
                            $cand = rtrim($dir, "/\\") . DIRECTORY_SEPARATOR . $entry;
                            if (@is_file($cand) && @is_readable($cand)) {
                                $foundVtt = [
                                    'path' => $cand,
                                    'ext' => 'vtt',
                                    'filename' => $entry,
                                    'dir' => basename($dir)
                                ];
                            }
                        }
                    }
                    if ($foundVtt !== null) return $foundVtt;
                }
            }
            return false;
        }
    }

    if (!function_exists('phplayer_save_full_show_subtitle_file')) {
        function phplayer_save_full_show_subtitle_file($videoFilePath, $artistDir, $rawSubtitle) {
            $videoDir = dirname((string)$videoFilePath);
            $baseNoExt = (string)pathinfo((string)$videoFilePath, PATHINFO_FILENAME);
            $targetDir = ($videoDir !== '' && @is_dir($videoDir)) ? $videoDir : (string)$artistDir;
            $srtFileName = $baseNoExt . '.srt';
            $res = [
                'ok' => false,
                'deleted' => false,
                'filename' => $srtFileName,
                'dir' => basename($targetDir),
                'content' => '',
                'cues_count' => 0
            ];
            if ($targetDir === '' || $baseNoExt === '' || !@is_dir($targetDir)) {
                return $res;
            }
            $realTargetDir = @realpath($targetDir);
            $srtPath = rtrim($targetDir, "/\\") . DIRECTORY_SEPARATOR . $srtFileName;
            $cleanRaw = phplayer_sanitize_full_show_subtitle($rawSubtitle);

            if ($cleanRaw === '') {
                $deletedAny = false;
                foreach ([$videoDir, $artistDir] as $dCheck) {
                    if ($dCheck === '' || !@is_dir($dCheck)) continue;
                    $realDCheck = @realpath($dCheck);
                    foreach (['srt', 'vtt'] as $extDel) {
                        $candDel = rtrim($dCheck, "/\\") . DIRECTORY_SEPARATOR . $baseNoExt . '.' . $extDel;
                        if (@is_file($candDel)) {
                            $realCand = @realpath($candDel);
                            if ($realDCheck === false || $realCand === false || phplayer_path_is_within($realCand, $realDCheck)) {
                                if (@unlink($candDel)) $deletedAny = true;
                            }
                        }
                    }
                }
                $res['ok'] = true;
                $res['deleted'] = $deletedAny;
                return $res;
            }

            $cues = phplayer_parse_subtitle_cues_php($cleanRaw, 0.0, 60.0, false);
            $srtContent = phplayer_format_cues_as_srt($cues);
            if ($srtContent === '') {
                return $res;
            }
            if (@is_link($srtPath)) {
                $realLink = @realpath($srtPath);
                if ($realTargetDir === false || $realLink === false || !phplayer_path_is_within($realLink, $realTargetDir)) {
                    return $res;
                }
            }
            $written = @file_put_contents($srtPath, $srtContent, LOCK_EX);
            if ($written === false) {
                $written = @file_put_contents($srtPath, $srtContent);
            }
            if ($written !== false) {
                $res['ok'] = true;
                $res['content'] = $srtContent;
                $res['cues_count'] = count($cues);
            }
            return $res;
        }
    }

    if (!function_exists('phplayer_resolve_show_video_file')) {
        function phplayer_resolve_show_video_file($pdo, $cleanRel) {
            $cfgCh = phplayer_get_media_dirs_config($pdo);
            $realBaseCh = phplayer_resolve_dir_path($cfgCh['videos_dir'], false);
            if ($realBaseCh === false || !phplayer_dir_is_accessible($realBaseCh)) {
                return ['ok' => false, 'status' => 404, 'error' => 'Diretório de Shows não encontrado.'];
            }
            $curTargetCh = $realBaseCh;
            foreach (explode('/', $cleanRel) as $segCh) {
                if ($segCh === '' || $segCh === '.' || $segCh === '..') {
                    return ['ok' => false, 'status' => 403, 'error' => 'Caminho inválido.'];
                }
                $childCh = phplayer_resolve_child_entry($curTargetCh, $segCh);
                if ($childCh === false) {
                    return ['ok' => false, 'status' => 404, 'error' => 'Arquivo de show não encontrado.'];
                }
                $curTargetCh = $childCh['path'];
            }
            $realTargetCh = @realpath($curTargetCh);
            $targetFileCh = ($realTargetCh !== false) ? $realTargetCh : $curTargetCh;
            if ($realTargetCh !== false) {
                $rootCanonCh = @realpath($realBaseCh) ?: $realBaseCh;
                $withinCh = phplayer_path_is_within($realTargetCh, $rootCanonCh) || phplayer_path_is_within($realTargetCh, $realBaseCh);
                if (!$withinCh && !phplayer_is_safe_symlink_target($realTargetCh)) {
                    return ['ok' => false, 'status' => 403, 'error' => 'Acesso negado ao arquivo.'];
                }
            }
            $extCh = strtolower(pathinfo($targetFileCh, PATHINFO_EXTENSION));
            if (!phplayer_file_is_accessible($targetFileCh) || !in_array($extCh, phplayer_allowed_video_extensions(), true)) {
                return ['ok' => false, 'status' => 403, 'error' => 'Arquivo de show inválido.'];
            }
            return ['ok' => true, 'path' => $targetFileCh];
        }
    }

    if (!function_exists('phplayer_parse_clip_filename')) {
        function phplayer_parse_clip_filename($baseNoExt, $fallbackArtist = '') {
            $raw = (string)$baseNoExt;
            if (strpos($raw, ' ') === false && strpos($raw, '_') !== false) {
                $raw = str_replace('_', ' ', $raw);
            }
            $raw = trim((string)preg_replace('/\s+/u', ' ', $raw));
            $fallback = trim((string)$fallbackArtist);
            if ($raw === '') {
                return ['artist' => $fallback, 'title' => '', 'matched' => false];
            }
            // Formato "%ARTISTA% - %MUSICA%" (suporta "01 - %ARTISTA% - %MUSICA%" e travessões – / —)
            if (preg_match('/^(.+?)\s+[-–—]\s+(.+)$/u', $raw, $m)) {
                $left = trim($m[1]);
                $right = trim($m[2]);
                if (preg_match('/^\d{1,3}$/', $left) && preg_match('/^(.+?)\s+[-–—]\s+(.+)$/u', $right, $m2)) {
                    $left = trim($m2[1]);
                    $right = trim($m2[2]);
                }
                if ($left !== '' && $right !== '') {
                    return [
                        'artist' => $left,
                        'title' => $right,
                        'matched' => true
                    ];
                }
            }
            return [
                'artist' => $fallback,
                'title' => $raw,
                'matched' => false
            ];
        }
    }

    if (!function_exists('phplayer_scan_video_library')) {
        function phplayer_scan_video_library($pdo, $configuredDir, $type, $writeLog = false) {
            $logKey = ($type === 'clips' || $type === 'clipes') ? 'clips' : 'shows';
            $isClipsType = ($logKey === 'clips');
            $logLabel = ($logKey === 'clips') ? 'Clipes' : 'Vídeos / Shows';
            $logMsg = function($msg, $clear = false) use ($writeLog, $logKey) {
                if ($writeLog) {
                    phplayer_write_media_log($logKey, $msg, $clear);
                }
            };

            if ($writeLog) {
                $logMsg('', true);
                $logMsg("Pasta configurada ({$logLabel}): '{$configuredDir}'");
                $openBaseDir = @ini_get('open_basedir');
                $phpUser = function_exists('get_current_user') ? @get_current_user() : 'desconhecido';
                $logMsg("Ambiente PHP: SO=" . PHP_OS_FAMILY . " | Usuário=" . $phpUser . ($openBaseDir ? " | open_basedir={$openBaseDir}" : ""));
            }

            $realBase = phplayer_resolve_dir_path($configuredDir, false);
            if ($realBase === false) {
                if ($writeLog) {
                    $existsRaw = @file_exists($configuredDir) ? 'SIM' : 'NÃO';
                    $isDirRaw = @is_dir($configuredDir) ? 'SIM' : 'NÃO';
                    $isReadRaw = @is_readable($configuredDir) ? 'SIM' : 'NÃO';
                    $logMsg("ERRO: Diretório não localizado ou sem permissão de leitura no servidor.");
                    $logMsg("Diagnóstico bruto para '{$configuredDir}': file_exists={$existsRaw}, is_dir={$isDirRaw}, is_readable={$isReadRaw}.");
                    $logMsg("=== VARREDURA FINALIZADA (PASTA INACESSÍVEL) ===");
                }
                return [
                    'dir_exists' => false,
                    'resolved_dir' => '',
                    'direct_subdirs_count' => 0,
                    'total_subdirs_count' => 0,
                    'total_videos' => 0,
                    'total_artists' => 0,
                    'artists' => [],
                    'videos' => []
                ];
            }

            if ($writeLog) {
                $logMsg("Caminho resolvido no servidor: " . str_replace('\\', '/', $realBase));
                $logMsg("Verificação de acesso: is_dir=" . (@is_dir($realBase) ? 'SIM' : 'NÃO') . " | is_readable=" . (@is_readable($realBase) ? 'SIM' : 'NÃO') . " | opendir=OK");
            }

            $allowedExts = phplayer_allowed_video_extensions();
            $imgExts = ['jpg', 'jpeg', 'png', 'webp'];

            // Carregar fotos oficiais dos artistas do banco de dados para fallback visual
            $artistPhotosMap = [];
            $videoCoversMap = [];
            try {
                if ($pdo) {
                    $stmtP = $pdo->query("SELECT artist, artist_photo FROM artist_metadata WHERE artist_photo IS NOT NULL AND artist_photo != '' AND artist_photo NOT IN ('no_photo', 'no_cover') AND artist_photo NOT LIKE 'images/cover_%'");
                    if ($stmtP) {
                        while ($rowP = $stmtP->fetch(PDO::FETCH_ASSOC)) {
                            $aName = trim((string)($rowP['artist'] ?? ''));
                            $aPhoto = trim((string)($rowP['artist_photo'] ?? ''));
                            if ($aName !== '' && $aPhoto !== '') {
                                $artistPhotosMap[mb_strtolower($aName, 'UTF-8')] = $aPhoto;
                            }
                        }
                    }
                    try {
                        $stmtVC = $pdo->prepare("SELECT cover_key, cover_url FROM video_covers WHERE media_type = ? AND cover_url IS NOT NULL AND cover_url != ''");
                        if ($stmtVC && $stmtVC->execute([$type])) {
                            while ($rowVC = $stmtVC->fetch(PDO::FETCH_ASSOC)) {
                                $cKey = trim((string)($rowVC['cover_key'] ?? ''));
                                $cUrl = trim((string)($rowVC['cover_url'] ?? ''));
                                if ($cKey !== '' && $cUrl !== '') {
                                    $videoCoversMap[$cKey] = $cUrl;
                                }
                            }
                        }
                    } catch (Throwable $eVC) {}
                    $videoChaptersCountMap = [];
                    if ($type === 'shows') {
                        try {
                            $stmtVCh = $pdo->prepare("SELECT video_key, COUNT(*) AS cnt FROM video_chapters WHERE media_type = ? GROUP BY video_key");
                            if ($stmtVCh && $stmtVCh->execute(['shows'])) {
                                while ($rowVCh = $stmtVCh->fetch(PDO::FETCH_ASSOC)) {
                                    $vKey = trim((string)($rowVCh['video_key'] ?? ''));
                                    $vCnt = (int)($rowVCh['cnt'] ?? 0);
                                    if ($vKey !== '' && $vCnt > 0) {
                                        $videoChaptersCountMap[$vKey] = $vCnt;
                                    }
                                }
                            }
                        } catch (Throwable $eVCh) {}
                    }
                }
            } catch (Throwable $eP) {}
            if (!isset($videoChaptersCountMap) || !is_array($videoChaptersCountMap)) {
                $videoChaptersCountMap = [];
            }

            $artistsList = [];
            $allVideos = [];
            $rootLooseVideos = [];
            $directSubdirsCount = 0;
            $totalSubdirsCount = 0;
            $ignoredEntriesCount = 0;
            $inaccessibleSubdirsCount = 0;
            $unsupportedFilesCount = 0;

            $customFfmpegForThumb = '';
            try {
                if ($pdo) {
                    $cfgForThumb = phplayer_get_media_dirs_config($pdo);
                    $customFfmpegForThumb = (string)($cfgForThumb['ffmpeg_path'] ?? '');
                }
            } catch (Throwable $eCfgT) {}
            $ffmpegAvailableForThumb = (phplayer_find_media_binary('ffmpeg', $customFfmpegForThumb) !== '');
            $imagesDirAbs = defined('IMAGES_DIR') ? rtrim(IMAGES_DIR, '/\\') : (__DIR__ . '/images');

            $buildVideoItem = function($fullPath, $relFromBase, $artistName, $subPathRel, $folderPosterRel) use ($type, $isClipsType, $imgExts, $artistPhotosMap, $videoCoversMap, $videoChaptersCountMap, $ffmpegAvailableForThumb, $imagesDirAbs) {
                $fileName = basename($fullPath);
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $baseNoExt = pathinfo($fileName, PATHINFO_FILENAME);
                if ($isClipsType) {
                    $parsedClip = phplayer_parse_clip_filename($baseNoExt, $artistName);
                    $displayTitle = $parsedClip['title'];
                    if (!empty($parsedClip['matched']) && $parsedClip['artist'] !== '') {
                        $artistName = $parsedClip['artist'];
                    }
                } else {
                    $displayTitle = $baseNoExt;
                    if (strpos($displayTitle, ' ') === false && strpos($displayTitle, '_') !== false) {
                        $displayTitle = str_replace('_', ' ', $displayTitle);
                    }
                    $displayTitle = trim($displayTitle);
                }

                $relNormForKey = ltrim(str_replace('\\', '/', $relFromBase), '/');
                $videoCoverKey = md5($type . '|' . mb_strtolower($relNormForKey, 'UTF-8'));
                $videoPosterUrl = '';
                $hasCustomPoster = false;
                $isAutoFrame = false;
                $needsAutoFrame = false;

                if (isset($videoCoversMap[$videoCoverKey])) {
                    $candCustom = $videoCoversMap[$videoCoverKey];
                    $customOk = true;
                    if (stripos($candCustom, 'images/') === 0) {
                        $candDisk = __DIR__ . '/' . ltrim(preg_replace('/[?#].*$/', '', $candCustom), '/');
                        if (!@is_file($candDisk) || @filesize($candDisk) <= 100) {
                            $customOk = false;
                        }
                    }
                    if ($customOk) {
                        $videoPosterUrl = $candCustom;
                        $hasCustomPoster = true;
                    }
                }

                $videoDir = dirname($fullPath);
                $relDir = dirname($relFromBase);
                $relDirPrefix = ($relDir === '.' || $relDir === '') ? '' : ($relDir . '/');
                if ($videoPosterUrl === '') {
                    foreach ($imgExts as $iExt) {
                        $sidecarImg = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.' . $iExt;
                        if (@is_file($sidecarImg)) {
                            $relImg = $relDirPrefix . $baseNoExt . '.' . $iExt;
                            $videoPosterUrl = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($relImg);
                            break;
                        }
                    }
                }
                if ($videoPosterUrl === '' && $folderPosterRel !== '') {
                    $videoPosterUrl = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($folderPosterRel);
                }

                $lowerArtist = mb_strtolower($artistName, 'UTF-8');
                $artistFallbackPhoto = isset($artistPhotosMap[$lowerArtist]) ? $artistPhotosMap[$lowerArtist] : '';

                // Se o vídeo/clipe não possuir capa própria (customizada, arquivo sidecar ou capa da pasta), usar quadro capturado do vídeo
                if ($videoPosterUrl === '') {
                    $cachedFrameName = 'vframe_' . $videoCoverKey . '.jpg';
                    $cachedFrameAbs = $imagesDirAbs . DIRECTORY_SEPARATOR . $cachedFrameName;
                    if (@is_file($cachedFrameAbs) && @filesize($cachedFrameAbs) > 500) {
                        $videoPosterUrl = 'images/' . $cachedFrameName;
                        $isAutoFrame = true;
                    } elseif ($ffmpegAvailableForThumb) {
                        $videoPosterUrl = 'api.php?route=video_auto_frame&type=' . rawurlencode($type) . '&file=' . rawurlencode($relFromBase);
                        $isAutoFrame = true;
                    } else {
                        // Sem FFmpeg no servidor: sinalizar para o player capturar automaticamente um quadro do vídeo no navegador e salvar em cache
                        $isAutoFrame = true;
                        $needsAutoFrame = true;
                    }
                }

                $subtitleUrl = '';
                $sidecarVtt = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.vtt';
                $sidecarSrt = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.srt';
                if (@is_file($sidecarVtt)) {
                    $relVtt = $relDirPrefix . $baseNoExt . '.vtt';
                    $subtitleUrl = 'api.php?route=video_subtitle&type=' . rawurlencode($type) . '&file=' . rawurlencode($relVtt);
                } elseif (@is_file($sidecarSrt)) {
                    $relSrt = $relDirPrefix . $baseNoExt . '.srt';
                    $subtitleUrl = 'api.php?route=video_subtitle&type=' . rawurlencode($type) . '&file=' . rawurlencode($relSrt);
                }

                $chaptersCount = isset($videoChaptersCountMap[$videoCoverKey]) ? (int)$videoChaptersCountMap[$videoCoverKey] : 0;
                if ($type === 'shows' && $chaptersCount === 0) {
                    $sidecarChaptersTxt = phplayer_find_video_chapters_txt_file($fullPath);
                    if ($sidecarChaptersTxt !== false) {
                        $parsedTxtChapters = phplayer_parse_video_chapters_txt($sidecarChaptersTxt);
                        if (!empty($parsedTxtChapters)) {
                            $chaptersCount = count($parsedTxtChapters);
                        }
                    }
                }

                return [
                    'artist' => $artistName,
                    'title' => $displayTitle !== '' ? $displayTitle : $fileName,
                    'file_name' => $fileName,
                    'file' => $relFromBase,
                    'subfolder' => $subPathRel,
                    'ext' => strtoupper($ext),
                    'size' => (int)@filesize($fullPath),
                    'mtime' => (int)@filemtime($fullPath),
                    'poster' => $videoPosterUrl,
                    'fallback_poster' => $artistFallbackPhoto,
                    'has_custom_poster' => $hasCustomPoster,
                    'is_auto_frame' => $isAutoFrame,
                    'needs_auto_frame' => $needsAutoFrame,
                    'chapters_count' => $chaptersCount,
                    'subtitle' => $subtitleUrl,
                    'stream_url' => 'api.php?route=video_stream&type=' . rawurlencode($type) . '&file=' . rawurlencode($relFromBase)
                ];
            };

            $entries = phplayer_list_dir_entries($realBase);
            $logMsg("Total de itens encontrados no primeiro nível: " . count($entries));

            $baseTrim = rtrim($realBase, '/\\');
            if ($baseTrim === '' && substr($realBase, 0, 1) === '/') {
                $baseTrim = '';
            }

            foreach ($entries as $entry) {
                if (strpos($entry, '.') === 0 || phplayer_is_system_ignored_dir($entry)) {
                    $ignoredEntriesCount++;
                    $logMsg("Ignorado (oculto/sistema): '{$entry}'");
                    continue;
                }
                $entryPath = $baseTrim . DIRECTORY_SEPARATOR . $entry;
                if (@is_file($entryPath) && phplayer_file_is_accessible($entryPath)) {
                    $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExts, true)) {
                        $rootItem = $buildVideoItem($entryPath, $entry, 'Diversos', '', '');
                        $rootLooseVideos[] = $rootItem;
                        $logMsg("[Vídeo na Raiz] '{$entry}' (.{$ext}) -> artista='{$rootItem['artist']}', título='{$rootItem['title']}'");
                    } else {
                        $unsupportedFilesCount++;
                        $logMsg("[Filtro Raiz] Arquivo '{$entry}' ignorado (extensão .{$ext} não é de vídeo).");
                    }
                    continue;
                }
                if (!phplayer_dir_is_accessible($entryPath)) {
                    if (@is_dir($entryPath) || @is_link($entryPath)) {
                        $inaccessibleSubdirsCount++;
                        $perms = @fileperms($entryPath);
                        $permOct = ($perms !== false) ? substr(sprintf('%o', $perms), -4) : '????';
                        $linkNote = @is_link($entryPath) ? (' -> symlink(' . (@readlink($entryPath) ?: '?') . ')') : '';
                        $logMsg("AVISO: Subpasta inacessível '{$entry}' (chmod {$permOct}{$linkNote}) — verifique permissões de leitura/execução.");
                    }
                    continue;
                }

                $directSubdirsCount++;
                $totalSubdirsCount++;
                $artistFolder = $entry;
                $artistPath = $entryPath;
                $linkInfo = @is_link($artistPath) ? (' [symlink -> ' . (@realpath($artistPath) ?: @readlink($artistPath)) . ']') : '';
                $logMsg("[Subpasta #{$directSubdirsCount}] Artista: '{$artistFolder}'{$linkInfo}");

                // Procurar foto/poster da pasta do artista (folder.jpg / cover.jpg / poster.jpg / artist.jpg)
                $folderPosterRel = '';
                foreach (['folder', 'cover', 'poster', 'artist', 'thumb', 'backdrop'] as $pBase) {
                    foreach ($imgExts as $iExt) {
                        $candImg = $artistPath . DIRECTORY_SEPARATOR . $pBase . '.' . $iExt;
                        if (@is_file($candImg)) {
                            $folderPosterRel = $artistFolder . '/' . $pBase . '.' . $iExt;
                            break 2;
                        }
                    }
                }

                $artistVideos = [];
                $artistNestedDirs = 0;
                $artistSkippedFiles = 0;
                $visitedWalk = [];
                phplayer_walk_directory($artistPath, function($fullPath, $relInsideArtist, $entryName, $isDir) use (
                    &$artistVideos, &$totalSubdirsCount, &$artistNestedDirs, &$artistSkippedFiles, &$unsupportedFilesCount,
                    $allowedExts, $artistFolder, $folderPosterRel, $buildVideoItem, $logMsg, $imgExts
                ) {
                    if ($isDir) {
                        $totalSubdirsCount++;
                        $artistNestedDirs++;
                        $logMsg("  └─ Subpasta interna: '{$artistFolder}/{$relInsideArtist}'");
                        return;
                    }
                    $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExts, true)) {
                        if (!in_array($ext, $imgExts, true) && $ext !== 'vtt' && $ext !== 'srt' && $ext !== 'nfo') {
                            $artistSkippedFiles++;
                            $unsupportedFilesCount++;
                            $logMsg("  └─ Filtro: '{$artistFolder}/{$relInsideArtist}' ignorado (extensão .{$ext} não suportada).");
                        }
                        return;
                    }
                    $relFromBase = $artistFolder . '/' . $relInsideArtist;
                    $subDirRel = dirname($relInsideArtist);
                    if ($subDirRel === '.' || $subDirRel === '') {
                        $subDirRel = '';
                    }
                    $vItem = $buildVideoItem($fullPath, $relFromBase, $artistFolder, $subDirRel, $folderPosterRel);
                    $artistVideos[] = $vItem;
                    $logMsg("  └─ Vídeo OK: '{$relFromBase}' (" . strtoupper($ext) . ")");
                }, '', $visitedWalk, true, 0, 16);

                if (count($artistVideos) > 0) {
                    usort($artistVideos, function($a, $b) {
                        return strnatcasecmp($a['title'], $b['title']);
                    });
                    $lowerArtist = mb_strtolower(trim($artistFolder), 'UTF-8');
                    $artistPhoto = '';
                    if (isset($artistPhotosMap[$lowerArtist])) {
                        $artistPhoto = $artistPhotosMap[$lowerArtist];
                    } elseif ($folderPosterRel !== '') {
                        $artistPhoto = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($folderPosterRel);
                    } else {
                        foreach ($artistVideos as $av) {
                            if (!empty($av['poster'])) {
                                $artistPhoto = $av['poster'];
                                break;
                            }
                        }
                    }
                    // Mesclar pastas de artistas que diferem apenas em maiúsculas/minúsculas (ex: "Anitta" e "ANITTA")
                    $existingArtistIdx = -1;
                    foreach ($artistsList as $aIdx => $aExisting) {
                        if (mb_strtolower(trim((string)$aExisting['name']), 'UTF-8') === $lowerArtist) {
                            $existingArtistIdx = $aIdx;
                            break;
                        }
                    }
                    if ($existingArtistIdx >= 0) {
                        $artistsList[$existingArtistIdx]['videos'] = array_merge($artistsList[$existingArtistIdx]['videos'], $artistVideos);
                        usort($artistsList[$existingArtistIdx]['videos'], function($a, $b) {
                            return strnatcasecmp($a['title'], $b['title']);
                        });
                        $artistsList[$existingArtistIdx]['count'] = count($artistsList[$existingArtistIdx]['videos']);
                        if (empty($artistsList[$existingArtistIdx]['photo']) && $artistPhoto !== '') {
                            $artistsList[$existingArtistIdx]['photo'] = $artistPhoto;
                        }
                    } else {
                        $artistsList[] = [
                            'name' => $artistFolder,
                            'photo' => $artistPhoto,
                            'count' => count($artistVideos),
                            'videos' => $artistVideos
                        ];
                    }
                    foreach ($artistVideos as $av) {
                        $allVideos[] = $av;
                    }
                    $logMsg("  => Resumo '{$artistFolder}': " . count($artistVideos) . " vídeo(s), {$artistNestedDirs} subpasta(s) interna(s).");
                } else {
                    $logMsg("  => Aviso '{$artistFolder}': nenhum vídeo em formato suportado encontrado (subpastas internas: {$artistNestedDirs}, arquivos ignorados: {$artistSkippedFiles}).");
                }
            }

            // Incluir vídeos colocados diretamente na raiz da pasta selecionada (caso existam)
            if (count($rootLooseVideos) > 0) {
                $groupedRoot = [];
                foreach ($rootLooseVideos as $rv) {
                    $grpName = ($isClipsType && trim((string)($rv['artist'] ?? '')) !== '') ? trim((string)$rv['artist']) : 'Diversos';
                    $grpKey = mb_strtolower($grpName, 'UTF-8');
                    if (!isset($groupedRoot[$grpKey])) {
                        $groupedRoot[$grpKey] = ['name' => $grpName, 'videos' => []];
                    }
                    $groupedRoot[$grpKey]['videos'][] = $rv;
                    $allVideos[] = $rv;
                }
                foreach ($groupedRoot as $grpKey => $grpData) {
                    $grpVideos = $grpData['videos'];
                    usort($grpVideos, function($a, $b) {
                        return strnatcasecmp($a['title'], $b['title']);
                    });
                    $grpPhoto = isset($artistPhotosMap[$grpKey]) ? $artistPhotosMap[$grpKey] : '';
                    if ($grpPhoto === '') {
                        foreach ($grpVideos as $rv) {
                            if (!empty($rv['poster'])) {
                                $grpPhoto = $rv['poster'];
                                break;
                            }
                        }
                    }
                    $existingArtistIdx = -1;
                    foreach ($artistsList as $aIdx => $aExisting) {
                        if (mb_strtolower(trim((string)$aExisting['name']), 'UTF-8') === $grpKey) {
                            $existingArtistIdx = $aIdx;
                            break;
                        }
                    }
                    if ($existingArtistIdx >= 0) {
                        $artistsList[$existingArtistIdx]['videos'] = array_merge($artistsList[$existingArtistIdx]['videos'], $grpVideos);
                        usort($artistsList[$existingArtistIdx]['videos'], function($a, $b) {
                            return strnatcasecmp($a['title'], $b['title']);
                        });
                        $artistsList[$existingArtistIdx]['count'] = count($artistsList[$existingArtistIdx]['videos']);
                        if (empty($artistsList[$existingArtistIdx]['photo']) && $grpPhoto !== '') {
                            $artistsList[$existingArtistIdx]['photo'] = $grpPhoto;
                        }
                    } else {
                        $artistsList[] = [
                            'name' => $grpData['name'],
                            'photo' => $grpPhoto,
                            'count' => count($grpVideos),
                            'videos' => $grpVideos
                        ];
                    }
                }
                usort($artistsList, function($a, $b) {
                    $aDiv = (mb_strtolower(trim((string)$a['name']), 'UTF-8') === 'diversos');
                    $bDiv = (mb_strtolower(trim((string)$b['name']), 'UTF-8') === 'diversos');
                    if ($aDiv !== $bDiv) return $aDiv ? 1 : -1;
                    return strnatcasecmp((string)$a['name'], (string)$b['name']);
                });
            }

            if ($writeLog) {
                $logMsg("=== VARREDURA DE {$logLabel} CONCLUÍDA! Subpastas diretas: {$directSubdirsCount} | Subpastas totais: {$totalSubdirsCount} | Artistas com vídeo: " . count($artistsList) . " | Vídeos encontrados: " . count($allVideos) . " | Subpastas inacessíveis: {$inaccessibleSubdirsCount} | Arquivos ignorados: {$unsupportedFilesCount} ===");
            }

            return [
                'dir_exists' => true,
                'resolved_dir' => str_replace('\\', '/', $realBase),
                'direct_subdirs_count' => $directSubdirsCount,
                'total_subdirs_count' => $totalSubdirsCount,
                'total_videos' => count($allVideos),
                'total_artists' => count($artistsList),
                'artists' => $artistsList,
                'videos' => $allVideos
            ];
        }
    }

    if (!function_exists('phplayer_resolve_file_manager_path')) {
        function phplayer_resolve_file_manager_path($pdo, $virtualSubpath, $createMissingSubdir = false) {
            $raw = str_replace('\\', '/', (string)$virtualSubpath);
            if (strpos($raw, "\0") !== false) {
                return false;
            }
            $clean = trim($raw, '/');
            if ($clean === '' || $clean === '.' || $clean === 'root') {
                return ['is_virtual_root' => true];
            }

            // Preservar espaços literais em nomes de subpastas/arquivos, bloqueando traversal '..'
            $parts = explode('/', $clean);
            $cleanParts = [];
            foreach ($parts as $seg) {
                if ($seg === '' || $seg === '.') continue;
                if ($seg === '..') return false;
                $cleanParts[] = $seg;
            }
            if (count($cleanParts) === 0) {
                return ['is_virtual_root' => true];
            }

            $rootKey = strtolower(trim(array_shift($cleanParts)));
            if ($rootKey === 'shows') $rootKey = 'videos';
            if ($rootKey === 'clips') $rootKey = 'clipes';

            $cfg = phplayer_get_media_dirs_config($pdo);
            $rootsMap = [
                'music' => ['real' => $cfg['music_real'], 'configured' => $cfg['music_dir'], 'label' => 'Músicas (music)'],
                'videos' => ['real' => $cfg['videos_real'], 'configured' => $cfg['videos_dir'], 'label' => 'Vídeos / Shows'],
                'clipes' => ['real' => $cfg['clips_real'], 'configured' => $cfg['clips_dir'], 'label' => 'Clipes']
            ];
            if (!isset($rootsMap[$rootKey])) {
                return false;
            }
            $rootReal = $rootsMap[$rootKey]['real'];
            if ($rootReal === '' || !phplayer_dir_is_accessible($rootReal)) {
                return false;
            }

            if (count($cleanParts) === 0) {
                return [
                    'is_virtual_root' => false,
                    'is_root_dir' => true,
                    'root_key' => $rootKey,
                    'root_real' => $rootReal,
                    'configured' => $rootsMap[$rootKey]['configured'],
                    'label' => $rootsMap[$rootKey]['label'],
                    'target_real' => $rootReal,
                    'virtual_path' => $rootKey,
                    'sub_rel' => ''
                ];
            }

            // Percorrer segmento por segmento a partir da raiz configurada (compatível com symlinks de mídia, espaços e case-insensitive)
            $curPath = $rootReal;
            $matchedSegs = [];
            $totalSegs = count($cleanParts);
            for ($i = 0; $i < $totalSegs; $i++) {
                $seg = $cleanParts[$i];
                $child = phplayer_resolve_child_entry($curPath, $seg);
                if ($child === false) {
                    if ($createMissingSubdir && phplayer_dir_is_accessible($curPath)) {
                        $toCreate = rtrim($curPath, '/\\') . DIRECTORY_SEPARATOR . $seg;
                        if (@mkdir($toCreate, 0777, true)) {
                            @chmod($toCreate, 0777);
                            $child = ['path' => $toCreate, 'name' => $seg];
                        }
                    }
                    if ($child === false) {
                        return false;
                    }
                }
                $curPath = $child['path'];
                $matchedSegs[] = $child['name'];
            }

            $rootCanonical = @realpath($rootReal) ?: $rootReal;
            $targetReal = @realpath($curPath);
            if ($targetReal !== false) {
                $isWithinRoot = phplayer_path_is_within($targetReal, $rootCanonical) || phplayer_path_is_within($targetReal, $rootReal);
                if (!$isWithinRoot && !phplayer_is_safe_symlink_target($targetReal)) {
                    return false;
                }
            } elseif (!@file_exists($curPath)) {
                return false;
            }

            $subRel = implode('/', $matchedSegs);
            $virtualPath = $subRel !== '' ? ($rootKey . '/' . $subRel) : $rootKey;

            return [
                'is_virtual_root' => false,
                'is_root_dir' => ($subRel === ''),
                'root_key' => $rootKey,
                'root_real' => $rootReal,
                'configured' => $rootsMap[$rootKey]['configured'],
                'label' => $rootsMap[$rootKey]['label'],
                'target_real' => $curPath,
                'virtual_path' => $virtualPath,
                'sub_rel' => $subRel
            ];
        }
    }

    // Lightweight pure PHP ID3 tag parser helper
    $getMp3Meta = function($filename) {
        $meta = [
            'tag_genre' => 'Local Scan',
            'tag_title' => '',
            'tag_artist' => '',
            'tag_album' => '',
            'tag_duration' => 210
        ];
        if (!file_exists($filename) || !is_readable($filename)) {
            return $meta;
        }
        $handle = @fopen($filename, 'rb');
        if (!$handle) {
            return $meta;
        }
        $data = @fread($handle, 32768);
        @fclose($handle);

        if (substr($data, 0, 3) === 'ID3') {
            $genres_map = [
                0 => 'Blues', 1 => 'Classic Rock', 2 => 'Country', 3 => 'Dance', 4 => 'Disco', 5 => 'Funk', 
                6 => 'Grunge', 7 => 'Hip-Hop', 8 => 'Jazz', 9 => 'Metal', 10 => 'New Age', 11 => 'Oldies', 
                12 => 'Other', 13 => 'Pop', 14 => 'R&B', 15 => 'Rap', 16 => 'Reggae', 17 => 'Rock', 
                18 => 'Techno', 19 => 'Industrial', 20 => 'Alternative', 21 => 'Ska', 22 => 'Death Metal', 
                23 => 'Pranks', 24 => 'Soundtrack', 25 => 'Euro-Techno', 26 => 'Ambient', 27 => 'Trip-Hop', 
                28 => 'Vocal', 29 => 'Jazz+Funk', 30 => 'Fusion', 31 => 'Trance', 32 => 'Classical', 
                33 => 'Instrumental', 34 => 'Acid', 35 => 'House', 36 => 'Game', 37 => 'Sound Clip', 
                38 => 'Gospel', 39 => 'Noise', 40 => 'Alt Rock', 41 => 'Bass', 42 => 'Soul', 43 => 'Punk', 
                44 => 'Space', 45 => 'Meditative', 46 => 'Instrumental Pop', 47 => 'Instrumental Rock', 
                48 => 'Ethnic', 49 => 'Gothic', 50 => 'Darkwave', 51 => 'Techno-Industrial', 52 => 'Electronic', 
                53 => 'Pop-Folk', 54 => 'Eurodance', 55 => 'Dream', 56 => 'Southern Rock', 57 => 'Comedy', 
                58 => 'Cult', 59 => 'Gangsta', 60 => 'Top 40', 61 => 'Christian Rap', 62 => 'Pop/Funk', 
                63 => 'Jungle', 64 => 'Native American', 65 => 'Cabaret', 66 => 'New Wave', 67 => 'Psychadelic', 
                68 => 'Rave', 69 => 'Showtunes', 70 => 'Trailer', 71 => 'Lo-Fi', 72 => 'Tribal', 73 => 'Acid Punk', 
                74 => 'Acid Jazz', 75 => 'Polka', 76 => 'Retro', 77 => 'Musical', 78 => 'Rock & Roll', 79 => 'Hard Rock'
            ];

            $findFrame = function($data, $frameId) {
                $pos = strpos($data, $frameId);
                if ($pos === false) return '';
                $sizeBytes = substr($data, $pos + 4, 4);
                if (strlen($sizeBytes) < 4) return '';
                $size = (ord($sizeBytes[0]) << 24) | (ord($sizeBytes[1]) << 16) | (ord($sizeBytes[2]) << 8) | ord($sizeBytes[3]);
                if ($size <= 0 || $size > 512) $size = 64;
                $frameContent = substr($data, $pos + 10, $size);
                
                if (strlen($frameContent) < 1) return '';
                
                $encoding = ord($frameContent[0]);
                $text = substr($frameContent, 1);
                
                if ($encoding === 0) {
                    $decoded = @mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
                } elseif ($encoding === 1) {
                    if (substr($text, 0, 2) === "ÿþ" || (strlen($text) >= 2 && ord($text[0]) === 255 && ord($text[1]) === 254)) {
                        $decoded = @mb_convert_encoding(substr($text, 2), 'UTF-8', 'UTF-16LE');
                    } elseif (substr($text, 0, 2) === "þÿ" || (strlen($text) >= 2 && ord($text[0]) === 254 && ord($text[1]) === 255)) {
                        $decoded = @mb_convert_encoding(substr($text, 2), 'UTF-8', 'UTF-16BE');
                    } else {
                        $decoded = @mb_convert_encoding($text, 'UTF-8', 'UTF-16');
                    }
                } elseif ($encoding === 2) {
                    $decoded = @mb_convert_encoding($text, 'UTF-8', 'UTF-16BE');
                } elseif ($encoding === 3) {
                    $decoded = $text;
                } else {
                    // Fallback guess
                    if (substr($frameContent, 0, 2) === "ÿþ") {
                        $decoded = @mb_convert_encoding(substr($frameContent, 2), 'UTF-8', 'UTF-16LE');
                    } elseif (substr($frameContent, 0, 2) === "þÿ") {
                        $decoded = @mb_convert_encoding(substr($frameContent, 2), 'UTF-8', 'UTF-16BE');
                    } else {
                        $decoded = mb_check_encoding($frameContent, 'UTF-8') ? $frameContent : @mb_convert_encoding($frameContent, 'UTF-8', 'ISO-8859-1');
                    }
                }
                
                // Remove potential remnants of BOMs and control characters
                $decoded = str_replace(["ï»¿", "ÿþ", "þÿ"], '', $decoded);
                $decoded = trim($decoded, "\x00..\x1f ");
                // ID3v2.4 usa byte nulo interno para separar múltiplos valores (ex: múltiplos artistas em TPE1)
                if (strpos($decoded, "\x00") !== false) {
                    $decoded = preg_replace('/\x00+/', '; ', $decoded);
                }
                $decoded = preg_replace("/[\x00-\x08\x0b\x0c\x0e-\x1f]/", "", $decoded);
                
                // Fallback validation to guarantee absolute conformance to utf8mb4
                $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
                return trim($decoded);
            };

            $genreRaw = $findFrame($data, 'TCON');
            if (!empty($genreRaw)) {
                if (preg_match('/^\((\d+)\)(.*)$/', $genreRaw, $matches)) {
                    $id = intval($matches[1]);
                    if (isset($genres_map[$id])) {
                        $meta['tag_genre'] = $genres_map[$id];
                    }
                    if (!empty($matches[2])) {
                        $meta['tag_genre'] = trim($matches[2]);
                    }
                } elseif (is_numeric($genreRaw)) {
                    $id = intval($genreRaw);
                    if (isset($genres_map[$id])) {
                        $meta['tag_genre'] = $genres_map[$id];
                    }
                } else {
                    $meta['tag_genre'] = $genreRaw;
                }
            }

            $titleRaw = $findFrame($data, 'TIT2');
            if (!empty($titleRaw)) $meta['tag_title'] = $titleRaw;

            $artistRaw = $findFrame($data, 'TPE1');
            if (phplayer_is_unknown_artist($artistRaw)) {
                $albumArtistRaw = $findFrame($data, 'TPE2');
                if (!phplayer_is_unknown_artist($albumArtistRaw)) {
                    $artistRaw = $albumArtistRaw;
                } else {
                    $artistRaw = '';
                }
            }
            if (!empty($artistRaw) && !phplayer_is_unknown_artist($artistRaw)) {
                $meta['tag_artist'] = $artistRaw;
            }

            $albumRaw = $findFrame($data, 'TALB');
            if (!empty($albumRaw)) $meta['tag_album'] = $albumRaw;

            $trackRaw = $findFrame($data, 'TRCK');
            if (!empty($trackRaw)) {
                if (preg_match('/^(\d+)/', $trackRaw, $m)) {
                    $meta['tag_track_number'] = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                } else {
                    $meta['tag_track_number'] = $trackRaw;
                }
            }

            $yearRaw = $findFrame($data, 'TYER');
            if (empty($yearRaw)) {
                $yearRaw = $findFrame($data, 'TDRC');
            }
            if (!empty($yearRaw)) {
                if (preg_match('/^(\d{4})/', $yearRaw, $m)) {
                    $meta['tag_year'] = $m[1];
                }
            }

            $durationRaw = $findFrame($data, 'TLEN');
            if (!empty($durationRaw) && is_numeric($durationRaw)) {
                $ms = intval($durationRaw);
                if ($ms > 0) {
                    $meta['tag_duration'] = round($ms / 1000);
                }
            }
        } else {
            $handle_v1 = @fopen($filename, 'rb');
            if ($handle_v1) {
                if (@fseek($handle_v1, -128, SEEK_END) === 0) {
                    $tag = fread($handle_v1, 128);
                    if (substr($tag, 0, 3) === 'TAG') {
                        $sanitizeV1 = function($str) {
                            $clean = trim($str, "\x00..\x1f ");
                            $clean = mb_check_encoding($clean, "UTF-8") ? $clean : @mb_convert_encoding($clean, "UTF-8", "ISO-8859-1");
                            $clean = preg_replace("/[\x00-\x08\x0b\x0c\x0e-\x1f]/", "", $clean);
                            return trim($clean);
                        };
                        $titlev1 = $sanitizeV1(substr($tag, 3, 30));
                        $artistv1 = $sanitizeV1(substr($tag, 33, 30));
                        $albumv1 = $sanitizeV1(substr($tag, 63, 30));
                        $yearv1 = $sanitizeV1(substr($tag, 93, 4));
                        $genre_byte = ord(substr($tag, 127, 1));
                        $genres_map = [
                            0 => 'Blues', 1 => 'Classic Rock', 2 => 'Country', 3 => 'Dance', 4 => 'Disco', 5 => 'Funk', 
                            6 => 'Grunge', 7 => 'Hip-Hop', 8 => 'Jazz', 9 => 'Metal', 10 => 'New Age', 11 => 'Oldies', 
                            12 => 'Other', 13 => 'Pop', 14 => 'R&B', 15 => 'Rap', 16 => 'Reggae', 17 => 'Rock', 
                            18 => 'Techno', 19 => 'Industrial', 20 => 'Alternative', 21 => 'Ska', 22 => 'Death Metal', 
                            23 => 'Pranks', 24 => 'Soundtrack', 25 => 'Euro-Techno', 26 => 'Ambient', 27 => 'Trip-Hop', 
                            28 => 'Vocal', 29 => 'Jazz+Funk', 30 => 'Fusion', 31 => 'Trance', 32 => 'Classical', 
                            33 => 'Instrumental', 34 => 'Acid', 35 => 'House', 36 => 'Game', 37 => 'Sound Clip', 
                            38 => 'Gospel', 39 => 'Noise', 40 => 'Alt Rock', 41 => 'Bass', 42 => 'Soul', 43 => 'Punk', 
                            44 => 'Space', 45 => 'Meditative', 46 => 'Instrumental Pop', 47 => 'Instrumental Rock', 
                            48 => 'Ethnic', 49 => 'Gothic', 50 => 'Darkwave', 51 => 'Techno-Industrial', 52 => 'Electronic', 
                            53 => 'Pop-Folk', 54 => 'Eurodance', 55 => 'Dream', 56 => 'Southern Rock', 57 => 'Comedy', 
                            58 => 'Cult', 59 => 'Gangsta', 60 => 'Top 40', 61 => 'Christian Rap', 62 => 'Pop/Funk', 
                            63 => 'Jungle', 64 => 'Native American', 65 => 'Cabaret', 66 => 'New Wave', 67 => 'Psychadelic', 
                            68 => 'Rave', 69 => 'Showtunes', 70 => 'Trailer', 71 => 'Lo-Fi', 72 => 'Tribal', 73 => 'Acid Punk', 
                            74 => 'Acid Jazz', 75 => 'Polka', 76 => 'Retro', 77 => 'Musical', 78 => 'Rock & Roll', 79 => 'Hard Rock'
                        ];
                        if (!empty($titlev1)) $meta['tag_title'] = $titlev1;
                        if (!empty($artistv1) && !phplayer_is_unknown_artist($artistv1)) $meta['tag_artist'] = $artistv1;
                        if (!empty($albumv1)) $meta['tag_album'] = $albumv1;
                        if (!empty($yearv1)) $meta['tag_year'] = $yearv1;
                        if (isset($genres_map[$genre_byte])) $meta['tag_genre'] = $genres_map[$genre_byte];

                        $zeroByte = ord(substr($tag, 125, 1));
                        $trackByte = ord(substr($tag, 126, 1));
                        if ($zeroByte === 0 && $trackByte > 0) {
                            $meta['tag_track_number'] = str_pad($trackByte, 2, '0', STR_PAD_LEFT);
                        }
                    }
                }
                fclose($handle_v1);
            }
        }
        return $meta;
    };

    // Helper para verificar se o usuário atual é administrador
    if (!function_exists('is_admin_user')) {
        function is_admin_user($pdo) {
            global $current_username;
            $username = !empty($current_username) ? $current_username : (
                $_SERVER['HTTP_X_USERNAME'] ??
                $_POST['username'] ??
                $_POST['admin_username'] ??
                $_GET['admin_username'] ??
                $_GET['username'] ??
                ''
            );
            if (empty($username) && function_exists('getallheaders')) {
                $allHeaders = getallheaders();
                foreach ($allHeaders as $hKey => $hVal) {
                    if (strtolower($hKey) === 'x-username' && !empty($hVal)) {
                        $username = trim($hVal);
                        break;
                    }
                }
            }
            if (empty($username) && function_exists('apache_request_headers')) {
                $apacheHeaders = apache_request_headers();
                foreach ($apacheHeaders as $hKey => $hVal) {
                    if (strtolower($hKey) === 'x-username' && !empty($hVal)) {
                        $username = trim($hVal);
                        break;
                    }
                }
            }
            if (empty($username)) {
                $rawBody = @file_get_contents('php://input');
                if (!empty($rawBody)) {
                    $jsonParsed = @json_decode($rawBody, true);
                    if (is_array($jsonParsed)) {
                        $username = trim((string)($jsonParsed['admin_username'] ?? $jsonParsed['username'] ?? ''));
                    }
                }
            }
            if (empty($username)) {
                return false;
            }
            try {
                $stmt = $pdo->prepare("SELECT role FROM users WHERE LOWER(username) = LOWER(?)");
                $stmt->execute([$username]);
                $role = $stmt->fetchColumn();
                if ($role !== false && strtolower((string)$role) === 'admin') {
                    return true;
                }
                if ($role === false && strtolower($username) === 'admin') {
                    return true;
                }
                return false;
            } catch (Throwable $e) {
                return strtolower($username) === 'admin';
            }
        }
    }

    // Definição de rotas restritas para administradores
    $admin_only_routes = [
        'scan_log', 'repair_db', 'export_backup', 'import_backup', 'scan', 'deduplicate_songs',
        'delete_track', 'music_folders', 'delete_music_folder',
        'update_track_title', 'update_album_tracks_metadata', 'update_tracks_bulk',
        'upload_album_cover', 'upload_artist_banner',
        'dlna_status', 'toggle_dlna',
        'update_album_cover_url', 'update_artist_banner_url',
        'get_settings', 'save_settings', 'lastfm_sync', 'deezer_sync',
        'wikipedia_sync', 'google_images_sync', 'artist_covers_sync', 'verify_album_covers',
        'files_list', 'files_create_dir', 'files_delete', 'files_rename', 'files_upload',
        'podcasts_sync', 'podcasts_auto_sync', 'podcast_config', 'podcast_update_limit', 'podcast_delete',
        'videos_browse_dirs', 'videos_create_dir', 'media_dirs_config', 'videos_scan',
        'video_cover_save', 'video_cover_upload', 'video_cover_remove', 'video_chapters_save',
        'video_convert_mp4_list', 'video_convert_mp4_start', 'video_convert_mp4_status', 'video_convert_mp4_cancel',
        'system_backups_list', 'system_backup_create', 'system_backup_restore', 'system_backup_delete', 'system_backup_download'
    ];

    if (in_array($route, $admin_only_routes)) {
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
        }
    }

    if (!function_exists('phplayer_is_valid_remote_artist_image')) {
        function phplayer_is_valid_remote_artist_image($url) {
            $url = trim((string)$url);
            if ($url === '' || $url === 'no_photo' || $url === 'no_cover') return false;
            if (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) return false;
            // Rejeitar placeholders vazios do Deezer, Last.fm e arquivos não-imagem
            if (
                strpos($url, '/images/artist//') !== false ||
                strpos($url, 'd41d8cd98f00b204e9800998ecf8427e') !== false ||
                strpos($url, '00000000000000000000000000000000') !== false ||
                strpos($url, '2a96cbd8b46e442fc41c2b86b821562f') !== false ||
                strpos($url, '2a96cbd8c706c450a33e3') !== false ||
                strpos($url, 'default_artist') !== false ||
                strpos($url, 'default_album') !== false ||
                preg_match('/\.(pdf|djvu|ogg|oga|flac|wav|webm|ogv|mid)(\?|$)/i', $url)
            ) {
                return false;
            }
            return true;
        }
    }

    if (!function_exists('phplayer_download_and_save_image')) {
        function phplayer_download_and_save_image($remoteUrl, $prefix = 'artist', $identifier = '') {
            $remoteUrl = trim((string)$remoteUrl);
            if ($remoteUrl === '' || $remoteUrl === 'no_photo' || $remoteUrl === 'no_cover') {
                return $remoteUrl;
            }
            // Se já for um arquivo local salvo no servidor, retorna direto
            if (strpos($remoteUrl, 'http://') !== 0 && strpos($remoteUrl, 'https://') !== 0) {
                return $remoteUrl;
            }

            if (!defined('IMAGES_DIR')) {
                define('IMAGES_DIR', __DIR__ . '/images/');
            }
            if (!is_dir(IMAGES_DIR)) {
                @mkdir(IMAGES_DIR, 0755, true);
            }

            $isWiki = (
                stripos($remoteUrl, 'wikipedia.org') !== false ||
                stripos($remoteUrl, 'wikidata.org') !== false ||
                stripos($remoteUrl, 'wikimedia.org') !== false
            );
            $ua = $isWiki
                ? ('PHPlayerMusicSystem/1.4.7 (https://github.com/leirson/phplayer; contact@phplayer.org) PHP/' . PHP_VERSION)
                : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

            $imgData = '';
            $contentType = '';

            if (function_exists('curl_init')) {
                $ch = @curl_init($remoteUrl);
                if ($ch) {
                    @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    @curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
                    @curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    @curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                    @curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                    @curl_setopt($ch, CURLOPT_TIMEOUT, 12);
                    @curl_setopt($ch, CURLOPT_USERAGENT, $ua);
                    $res = @curl_exec($ch);
                    $httpCode = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $contentType = strtolower((string)@curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
                    @curl_close($ch);
                    if ($httpCode >= 200 && $httpCode < 300 && is_string($res) && strlen($res) > 200) {
                        $imgData = $res;
                    }
                }
            }

            if ($imgData === '' && ini_get('allow_url_fopen')) {
                $ctx = stream_context_create([
                    'http' => [
                        'method' => 'GET',
                        'header' => "User-Agent: {$ua}\r\n",
                        'timeout' => 12,
                        'follow_location' => 1
                    ],
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false
                    ]
                ]);
                $res = @file_get_contents($remoteUrl, false, $ctx);
                if (is_string($res) && strlen($res) > 200) {
                    $imgData = $res;
                }
            }

            if ($imgData === '' || strlen($imgData) <= 200) {
                return '';
            }

            // Rejeitar páginas de erro HTML disfarçadas
            $headSample = strtolower(substr(ltrim($imgData), 0, 120));
            if (strpos($headSample, '<!doctype html') === 0 || strpos($headSample, '<html') === 0) {
                return '';
            }

            // Detectar extensão pelos magic bytes ou Content-Type
            $ext = 'jpg';
            if (strncmp($imgData, "\xFF\xD8\xFF", 3) === 0) {
                $ext = 'jpg';
            } elseif (strncmp($imgData, "\x89PNG\x0D\x0A\x1A\x0A", 8) === 0) {
                $ext = 'png';
            } elseif (strncmp($imgData, "RIFF", 4) === 0 && substr($imgData, 8, 4) === "WEBP") {
                $ext = 'webp';
            } elseif (strncmp($imgData, "GIF87a", 6) === 0 || strncmp($imgData, "GIF89a", 6) === 0) {
                $ext = 'gif';
            } elseif (strpos($headSample, '<svg') !== false || strpos($contentType, 'image/svg') !== false) {
                $ext = 'svg';
            } elseif (strpos($contentType, 'image/png') !== false) {
                $ext = 'png';
            } elseif (strpos($contentType, 'image/webp') !== false) {
                $ext = 'webp';
            } elseif (strpos($contentType, 'image/gif') !== false) {
                $ext = 'gif';
            }

            $hashKey = md5(mb_strtolower(trim($identifier !== '' ? $identifier : $remoteUrl)));
            // Remover arquivos antigos do mesmo artista/álbum para não acumular duplicatas em /images
            $oldMatches = @glob(IMAGES_DIR . $prefix . '_' . $hashKey . '_*.*');
            if (is_array($oldMatches)) {
                foreach ($oldMatches as $oldFile) {
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            $newFileName = $prefix . '_' . $hashKey . '_' . substr(md5($remoteUrl . uniqid('', true)), 0, 8) . '.' . $ext;
            $fullDest = IMAGES_DIR . $newFileName;
            if (@file_put_contents($fullDest, $imgData) !== false && file_exists($fullDest) && filesize($fullDest) > 200) {
                return 'images/' . $newFileName;
            }

            return '';
        }
    }

    if (!function_exists('phplayer_find_artist_cover_deezer_or_spotify')) {
        function phplayer_find_artist_cover_deezer_or_spotify($artist, $pdo = null) {
            $artist = trim((string)$artist);
            if ($artist === '') {
                return ['url' => '', 'source' => 'none'];
            }

            $httpGet = function($url, $headers = [], $timeout = 5) {
                $isWikiOrMb = (
                    stripos($url, 'wikipedia.org') !== false ||
                    stripos($url, 'wikidata.org') !== false ||
                    stripos($url, 'wikimedia.org') !== false ||
                    stripos($url, 'musicbrainz.org') !== false
                );
                $ua = $isWikiOrMb
                    ? ('PHPlayerMusicSystem/1.4.7 (https://github.com/leirson/phplayer; contact@phplayer.org) PHP/' . PHP_VERSION)
                    : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

                if (function_exists('curl_init')) {
                    $ch = @curl_init($url);
                    if ($ch) {
                        @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                        @curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        @curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                        @curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                        @curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                        @curl_setopt($ch, CURLOPT_USERAGENT, $ua);
                        if (!empty($headers)) {
                            @curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                        }
                        $res = @curl_exec($ch);
                        $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        @curl_close($ch);
                        if ($code >= 200 && $code < 300 && !empty($res)) {
                            return (string)$res;
                        }
                    }
                }
                if (ini_get('allow_url_fopen')) {
                    $hdrStr = "User-Agent: {$ua}\r\n";
                    foreach ($headers as $h) {
                        $hdrStr .= $h . "\r\n";
                    }
                    $ctx = stream_context_create([
                        'http' => ['method' => 'GET', 'header' => $hdrStr, 'timeout' => $timeout, 'follow_location' => 1],
                        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
                    ]);
                    $res = @file_get_contents($url, false, $ctx);
                    if (!empty($res)) return (string)$res;
                }
                return '';
            };

            // 1. PRIMEIRA OPÇÃO: DEEZER (primeira imagem de ARTISTA localizada no Deezer)
            $deezerQueries = [$artist];
            $cleanedArtist = trim((string)preg_replace('/\s+(?:feat\.?|ft\.?|part\.?|participação|with)\s+.*/iu', '', $artist));
            if ($cleanedArtist !== '' && mb_strtolower($cleanedArtist) !== mb_strtolower($artist)) {
                $deezerQueries[] = $cleanedArtist;
            }

            foreach ($deezerQueries as $dzQuery) {
                $deezerUrl = 'https://api.deezer.com/search/artist?q=' . urlencode($dzQuery) . '&limit=10';
                $resDz = $httpGet($deezerUrl, [], 5);
                if ($resDz !== '') {
                    $dataDz = @json_decode($resDz, true);
                    if (!empty($dataDz['data']) && is_array($dataDz['data'])) {
                        $normTarget = mb_strtolower($dzQuery);
                        // Priorizar correspondência exata de nome se houver, senão pegar a 1ª capa de artista válida da lista
                        foreach ($dataDz['data'] as $item) {
                            if (isset($item['type']) && $item['type'] !== 'artist') continue;
                            $itemName = mb_strtolower(trim((string)($item['name'] ?? '')));
                            $img = $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? $item['picture'] ?? '';
                            if ($itemName === $normTarget && strpos($img, '/images/cover/') === false && phplayer_is_valid_remote_artist_image($img)) {
                                return ['url' => $img, 'source' => 'Deezer'];
                            }
                        }
                        foreach ($dataDz['data'] as $item) {
                            if (isset($item['type']) && $item['type'] !== 'artist') continue;
                            $img = $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? $item['picture'] ?? '';
                            if (strpos($img, '/images/cover/') === false && phplayer_is_valid_remote_artist_image($img)) {
                                return ['url' => $img, 'source' => 'Deezer'];
                            }
                        }
                    }
                }
            }

            // 2. SEGUNDA OPÇÃO AUTOMÁTICA: SPOTIFY (se não localizar no Deezer, pegar a 1ª capa de ARTISTA do Spotify)
            // 2a) Tentar via Spotify Web API oficial caso credenciais estejam configuradas
            if ($pdo) {
                try {
                    $stmtSp = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('spotify_client_id', 'spotify_client_secret')");
                    $spCfg = $stmtSp ? $stmtSp->fetchAll(PDO::FETCH_KEY_PAIR) : [];
                    $spClientId = trim($spCfg['spotify_client_id'] ?? '');
                    $spClientSecret = trim($spCfg['spotify_client_secret'] ?? '');
                    if ($spClientId !== '' && $spClientSecret !== '' && function_exists('curl_init')) {
                        $chTok = @curl_init('https://accounts.spotify.com/api/token');
                        @curl_setopt($chTok, CURLOPT_RETURNTRANSFER, true);
                        @curl_setopt($chTok, CURLOPT_POST, true);
                        @curl_setopt($chTok, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
                        @curl_setopt($chTok, CURLOPT_SSL_VERIFYPEER, false);
                        @curl_setopt($chTok, CURLOPT_HTTPHEADER, [
                            'Authorization: Basic ' . base64_encode($spClientId . ':' . $spClientSecret),
                            'Content-Type: application/x-www-form-urlencoded'
                        ]);
                        @curl_setopt($chTok, CURLOPT_TIMEOUT, 4);
                        $tokRes = @json_decode(@curl_exec($chTok), true);
                        @curl_close($chTok);
                        if (!empty($tokRes['access_token'])) {
                            $spApiRaw = $httpGet(
                                'https://api.spotify.com/v1/search?q=' . urlencode($artist) . '&type=artist&limit=5',
                                ['Authorization: Bearer ' . $tokRes['access_token']],
                                5
                            );
                            if ($spApiRaw !== '') {
                                $spApiData = @json_decode($spApiRaw, true);
                                foreach (($spApiData['artists']['items'] ?? []) as $spArt) {
                                    foreach (($spArt['images'] ?? []) as $spImg) {
                                        if (!empty($spImg['url']) && phplayer_is_valid_remote_artist_image($spImg['url'])) {
                                            return ['url' => $spImg['url'], 'source' => 'Spotify'];
                                        }
                                    }
                                }
                            }
                        }
                    }
                } catch (Throwable $eSp) {}
            }

            $spotifyIds = [];

            // 2b) Busca direta por perfil de artista no Spotify (open.spotify.com/artist/{id}) via DuckDuckGo HTML
            $ddgUrl = 'https://html.duckduckgo.com/html/?q=' . urlencode('site:open.spotify.com/artist "' . $artist . '"');
            $ddgRaw = $httpGet($ddgUrl, ['Accept-Language: pt-BR,pt;q=0.9,en-US;q=0.8'], 4);
            if ($ddgRaw !== '') {
                $decodedDdg = rawurldecode($ddgRaw);
                if (preg_match_all('#open\.spotify\.com/(?:intl-[a-zA-Z-]+/)?artist/([a-zA-Z0-9]{22})#', $decodedDdg, $ddgMatches)) {
                    foreach ($ddgMatches[1] as $foundSpId) {
                        if (!in_array($foundSpId, $spotifyIds)) {
                            $spotifyIds[] = $foundSpId;
                        }
                        if (count($spotifyIds) >= 3) break;
                    }
                }
            }

            // 2c) Buscar Spotify Artist ID via Wikidata (P1902 = Spotify artist ID) e Wikipedia PT/EN
            if (empty($spotifyIds)) {
                $wdIds = [];
                foreach (['pt', 'en'] as $lang) {
                    $wdSearchUrl = 'https://www.wikidata.org/w/api.php?action=wbsearchentities&search=' . urlencode($artist) . '&language=' . $lang . '&format=json&limit=4';
                    $wdRaw = $httpGet($wdSearchUrl, [], 4);
                    if ($wdRaw !== '') {
                        $wdData = @json_decode($wdRaw, true);
                        foreach (($wdData['search'] ?? []) as $sItem) {
                            $qid = $sItem['id'] ?? '';
                            if ($qid !== '' && !in_array($qid, $wdIds)) {
                                $wdIds[] = $qid;
                            }
                        }
                    }
                    if (count($wdIds) >= 4) break;
                }

                if (empty($wdIds)) {
                    foreach (['pt', 'en'] as $wpLang) {
                        $wpUrl = 'https://' . $wpLang . '.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($artist) . '&gsrlimit=4&prop=pageprops&format=json';
                        $wpRaw = $httpGet($wpUrl, [], 4);
                        if ($wpRaw !== '') {
                            $wpData = @json_decode($wpRaw, true);
                            foreach (($wpData['query']['pages'] ?? []) as $pg) {
                                $qid = $pg['pageprops']['wikibase_item'] ?? '';
                                if ($qid !== '' && !in_array($qid, $wdIds)) {
                                    $wdIds[] = $qid;
                                }
                            }
                        }
                        if (!empty($wdIds)) break;
                    }
                }

                if (!empty($wdIds)) {
                    $wdEntUrl = 'https://www.wikidata.org/w/api.php?action=wbgetentities&ids=' . implode('|', array_slice($wdIds, 0, 6)) . '&props=claims&format=json';
                    $wdEntRaw = $httpGet($wdEntUrl, [], 4);
                    if ($wdEntRaw !== '') {
                        $wdEntData = @json_decode($wdEntRaw, true);
                        foreach ($wdIds as $eid) {
                            $claims = $wdEntData['entities'][$eid]['claims'] ?? [];
                            foreach (($claims['P1902'] ?? []) as $c) {
                                $spId = $c['mainsnak']['datavalue']['value'] ?? '';
                                if ($spId !== '' && !in_array($spId, $spotifyIds)) {
                                    $spotifyIds[] = $spId;
                                }
                            }
                        }
                    }
                }
            }

            // 2d) Fallback adicional para descobrir o Spotify Artist ID via MusicBrainz URL relations
            if (empty($spotifyIds)) {
                $mbSearchUrl = 'https://musicbrainz.org/ws/2/artist/?query=artist:' . urlencode('"' . $artist . '"') . '&limit=2&fmt=json';
                $mbRaw = $httpGet($mbSearchUrl, [], 4);
                if ($mbRaw !== '') {
                    $mbData = @json_decode($mbRaw, true);
                    foreach (($mbData['artists'] ?? []) as $mbArt) {
                        $mbid = $mbArt['id'] ?? '';
                        if ($mbid === '') continue;
                        $mbRelRaw = $httpGet('https://musicbrainz.org/ws/2/artist/' . urlencode($mbid) . '?inc=url-rels&fmt=json', [], 4);
                        if ($mbRelRaw !== '') {
                            $mbRelData = @json_decode($mbRelRaw, true);
                            foreach (($mbRelData['relations'] ?? []) as $rel) {
                                $resUrl = $rel['url']['resource'] ?? '';
                                if (preg_match('#open\.spotify\.com/artist/([a-zA-Z0-9]+)#', $resUrl, $spm)) {
                                    if (!in_array($spm[1], $spotifyIds)) {
                                        $spotifyIds[] = $spm[1];
                                    }
                                }
                            }
                        }
                        if (!empty($spotifyIds)) break;
                    }
                }
            }

            // Obter a primeira imagem de ARTISTA do Spotify via endpoint oficial oEmbed
            foreach ($spotifyIds as $spId) {
                $oeRaw = $httpGet('https://open.spotify.com/oembed?url=https://open.spotify.com/artist/' . rawurlencode($spId), [], 4);
                if ($oeRaw !== '') {
                    $oeData = @json_decode($oeRaw, true);
                    $thumbUrl = $oeData['thumbnail_url'] ?? '';
                    if (phplayer_is_valid_remote_artist_image($thumbUrl)) {
                        return ['url' => $thumbUrl, 'source' => 'Spotify'];
                    }
                }
            }

            return ['url' => '', 'source' => 'none'];
        }
    }

    if (!function_exists('resolve_radio_stream_url')) {
        function resolve_radio_stream_url($url, $stationName = '') {
            $url = trim((string)$url);
            if (empty($url)) return '';

            // Mapa direto para os presets conhecidos do radios.com.br (que bloqueiam via Cloudflare 403)
            $knownMap = [
                '26885' => 'https://playerservices.streamtheworld.com/api/livestream-redirect/RADIO_KISSFM_ADP.aac',
                '93525' => 'https://playerservices.streamtheworld.com/api/livestream-redirect/RADIO_89FM_ADP.aac',
                '8800'  => 'https://stream.zeno.fm/vlcraijc6yiuv',
                '11927' => 'https://antenaone.crossradio.com.br/stream/1'
            ];
            foreach ($knownMap as $plId => $directStream) {
                if (strpos($url, '/' . $plId . '/') !== false) {
                    return $directStream;
                }
            }

            $lowerUrl = strtolower($url);
            $isPlaylistUrl = (strpos($lowerUrl, '.m3u') !== false && strpos($lowerUrl, '.m3u8') === false)
                || strpos($lowerUrl, '.pls') !== false
                || strpos($lowerUrl, '.asx') !== false
                || strpos($lowerUrl, 'radios.com.br') !== false;

            if ($isPlaylistUrl) {
                $text = false;
                if (function_exists('curl_init')) {
                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36');
                    $text = @curl_exec($ch);
                    $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
                    @curl_close($ch);
                    if ($httpCode >= 400) {
                        $text = false;
                    }
                }
                if ($text !== false && !empty($text)) {
                    $trimmedBody = ltrim($text);
                    // Ignorar páginas HTML de bloqueio (ex: Cloudflare)
                    if (stripos($trimmedBody, '<!doctype') !== 0 && stripos($trimmedBody, '<html') !== 0 && stripos($trimmedBody, '<head') !== 0) {
                        if (preg_match('/<ref\s+href\s*=\s*["\'](https?:\/\/[^"\']+)["\']/i', $text, $m)) {
                            return trim($m[1]);
                        }
                        $lines = preg_split('/\r\n|\r|\n/', $text);
                        foreach ($lines as $line) {
                            $t = trim($line);
                            if ($t === '' || strpos($t, '#') === 0) continue;
                            if (stripos($t, 'file') === 0 && strpos($t, '=') !== false) {
                                $parts = explode('=', $t, 2);
                                $cand = trim($parts[1] ?? '');
                                if (strpos($cand, 'http://') === 0 || strpos($cand, 'https://') === 0) {
                                    return $cand;
                                }
                            } elseif (strpos($t, 'http://') === 0 || strpos($t, 'https://') === 0) {
                                return $t;
                            }
                        }
                    }
                }

                // Se for link do radios.com.br ou playlist bloqueada e tivermos o nome da rádio, consultar Radio Browser API
                $searchQuery = trim($stationName);
                if (empty($searchQuery)) {
                    if (stripos($url, 'kiss') !== false) $searchQuery = 'Kiss FM';
                    elseif (stripos($url, 'jovem') !== false) $searchQuery = 'Jovem Pan News';
                    elseif (stripos($url, 'antena') !== false) $searchQuery = 'Antena 1';
                    elseif (stripos($url, 'rock') !== false) $searchQuery = '89 FM';
                }
                if (!empty($searchQuery) && function_exists('curl_init')) {
                    $rbUrl = 'https://de1.api.radio-browser.info/json/stations/search?name=' . rawurlencode($searchQuery) . '&hidebroken=true&limit=3';
                    $chRb = curl_init($rbUrl);
                    curl_setopt($chRb, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chRb, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($chRb, CURLOPT_TIMEOUT, 5);
                    curl_setopt($chRb, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($chRb, CURLOPT_USERAGENT, 'PHPlayer/1.4');
                    $rbRaw = @curl_exec($chRb);
                    @curl_close($chRb);
                    if (!empty($rbRaw)) {
                        $rbArr = @json_decode($rbRaw, true);
                        if (is_array($rbArr) && !empty($rbArr[0])) {
                            $resolvedCandidate = trim($rbArr[0]['url_resolved'] ?? $rbArr[0]['url'] ?? '');
                            if (!empty($resolvedCandidate)) {
                                return $resolvedCandidate;
                            }
                        }
                    }
                }
            }

            return $url;
        }
    }

    if (!function_exists('clean_rss_text')) {
        function clean_rss_text($str) {
            if (empty($str)) return '';
            $s = str_replace(['<![CDATA[', ']]>'], '', (string)$str);
            $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $s = preg_replace('/\s+/', ' ', $s);
            return trim($s);
        }
    }

    if (!function_exists('syncSinglePodcastFeed')) {
        function syncSinglePodcastFeed($pdo, $feedUrl, $maxEpisodesRaw, $podcastNameOverride = '') {
            $feedUrl = trim((string)$feedUrl);
            if (empty($feedUrl)) {
                return ['error' => 'O endereço feedUrl é obrigatório.', 'success' => false];
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_write_close();
            }
            @ignore_user_abort(true);

            $isAll = ($maxEpisodesRaw === 'all' || $maxEpisodesRaw === 0 || $maxEpisodesRaw === '0');
            $maxEpisodes = $isAll ? 0 : intval($maxEpisodesRaw);
            if (!$isAll && !in_array($maxEpisodes, [5, 10, 15])) {
                if ($maxEpisodes <= 5) $maxEpisodes = 5;
                else if ($maxEpisodes <= 10) $maxEpisodes = 10;
                else $maxEpisodes = 15;
            }

            try {
                @ini_set('max_execution_time', '300');
                @set_time_limit(300);
                @ini_set('memory_limit', '512M');
                @ini_set('pcre.backtrack_limit', '20000000');
                @ini_set('pcre.recursion_limit', '20000000');

                $syncStartTime = microtime(true);

                $xml = false;
                if (function_exists('curl_init')) {
                    $ch = curl_init($feedUrl);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_MAXREDIRS, 6);
                    curl_setopt($ch, CURLOPT_AUTOREFERER, true);
                    curl_setopt($ch, CURLOPT_ENCODING, ""); // Descompacta gzip/deflate automaticamente
                    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36');
                    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                    $xml = @curl_exec($ch);
                    @curl_close($ch);
                }

                if (($xml === false || empty($xml)) && ini_get('allow_url_fopen')) {
                    $opts = [
                        "http" => [
                            "method" => "GET",
                            "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\nAccept: application/rss+xml, application/xml, text/xml, */*\r\n",
                            "timeout" => 25,
                            "follow_location" => 1
                        ],
                        "ssl" => [
                            "verify_peer" => false,
                            "verify_peer_name" => false
                        ]
                    ];
                    $context = stream_context_create($opts);
                    $xml = @file_get_contents($feedUrl, false, $context);
                }

                if (!empty($xml) && substr($xml, 0, 2) === "\x1f\x8b" && function_exists('gzdecode')) {
                    $xml = @gzdecode($xml);
                }

                if ($xml === false || empty($xml)) {
                    return ['error' => 'Falha ao conectar e ler o feed RSS do Podcast no PHP. Verifique se a URL está acessível.', 'success' => false];
                }

                // Extrair cabeçalho do canal apenas antes do primeiro <item> (evita erro de PCRE backtrack em XMLs de 5MB+)
                $firstItemPos = stripos($xml, '<item');
                if ($firstItemPos === false) {
                    $firstItemPos = stripos($xml, '<entry');
                }
                $channelHeaderXml = ($firstItemPos !== false) ? substr($xml, 0, $firstItemPos) : substr($xml, 0, 65536);

                $podcastName = trim((string)$podcastNameOverride);
                if (empty($podcastName) && preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $channelHeaderXml, $tMatch)) {
                    $extracted = clean_rss_text($tMatch[1]);
                    if (!empty($extracted)) {
                        $podcastName = $extracted;
                    }
                }

                if (empty($podcastName)) {
                    $host = parse_url($feedUrl, PHP_URL_HOST);
                    $podcastName = $host ? "Podcast " . $host : "Podcast Desconhecido";
                }

                $safePodcastName = preg_replace('/[\/\\\?%*:|"<>]/', '-', $podcastName);
                $safePodcastName = trim($safePodcastName, " .-\t\n\r\0\x0B");
                if (empty($safePodcastName)) {
                    $safePodcastName = 'Podcast-' . substr(md5($feedUrl), 0, 8);
                }

                // Capa do canal (decodificando &amp; em atributos XML)
                $coverUrl = 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=450';
                if (preg_match('/<itunes:image\s+[^>]*href=["\']([^"\']+)["\']/i', $channelHeaderXml, $imgMatch)) {
                    $coverUrl = html_entity_decode(trim($imgMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                } else if (preg_match('/<image[^>]*>([\s\S]*?)<\/image>/i', $channelHeaderXml, $imgBlock)) {
                    if (preg_match('/<url[^>]*>([\s\S]*?)<\/url>/i', $imgBlock[1], $urlMatch)) {
                        $coverUrl = clean_rss_text($urlMatch[1]);
                    }
                } else if (preg_match('/<googleplay:image\s+[^>]*href=["\']([^"\']+)["\']/i', $channelHeaderXml, $gpMatch)) {
                    $coverUrl = html_entity_decode(trim($gpMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }

                // Autor / Artista do canal
                $authorName = $podcastName;
                if (preg_match('/<itunes:author[^>]*>([\s\S]*?)<\/itunes:author>/i', $channelHeaderXml, $authMatch)) {
                    $cleanedAuth = clean_rss_text($authMatch[1]);
                    if (!empty($cleanedAuth)) $authorName = $cleanedAuth;
                } else if (preg_match('/<author[^>]*>([\s\S]*?)<\/author>/i', $channelHeaderXml, $authMatch2)) {
                    $cleanedAuth2 = clean_rss_text($authMatch2[1]);
                    if (!empty($cleanedAuth2)) $authorName = $cleanedAuth2;
                }

                // Salvar feedUrl, limite, capa e artista nas configurações para nunca sumir
                try {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        setting_key VARCHAR(191) UNIQUE,
                        setting_value LONGTEXT
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    
                    $stmtSaveFeed = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmtSaveFeed->execute(["podcast_feed_" . $podcastName, $feedUrl]);
                    
                    $limitStr = $maxEpisodes === 0 ? "all" : strval($maxEpisodes);
                    $stmtSaveLimit = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmtSaveLimit->execute(["podcast_limit_" . $podcastName, $limitStr]);

                    $stmtSaveCover = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmtSaveCover->execute(["podcast_cover_" . $podcastName, $coverUrl]);

                    $stmtSaveArt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmtSaveArt->execute(["podcast_artist_" . $podcastName, $authorName]);
                } catch (Exception $e) {}

                // Diretório de armazenamento físico do podcast
                $podcastDir = (defined('PODCAST_DIR') && is_dir(PODCAST_DIR)) ? rtrim(PODCAST_DIR, '/\\') . '/' . $safePodcastName : rtrim(UPLOAD_DIR, '/\\') . '/podcast/' . $safePodcastName;
                if (!file_exists($podcastDir)) {
                    @mkdir($podcastDir, 0755, true);
                }

                // Extrair itens do RSS com stripos/substr (imune ao limite de 1MB do preg_match_all em feeds grandes)
                $targetCount = $maxEpisodes > 0 ? $maxEpisodes : 50;
                $itemsToProcess = [];
                $searchOffset = ($firstItemPos !== false) ? $firstItemPos : 0;
                $xmlLen = strlen($xml);

                while (count($itemsToProcess) < $targetCount && $searchOffset < $xmlLen) {
                    $itemStart = stripos($xml, '<item', $searchOffset);
                    $closeTag = '</item>';
                    if ($itemStart === false) {
                        $itemStart = stripos($xml, '<entry', $searchOffset);
                        $closeTag = '</entry>';
                    }
                    if ($itemStart === false) break;

                    // Garantir que é a tag <item> ou <item ...> e não <itunes:...>
                    $nextChar = substr($xml, $itemStart + 5, 1);
                    if ($closeTag === '</item>' && $nextChar !== '>' && $nextChar !== ' ' && $nextChar !== "\t" && $nextChar !== "\r" && $nextChar !== "\n") {
                        $searchOffset = $itemStart + 5;
                        continue;
                    }

                    $itemEnd = stripos($xml, $closeTag, $itemStart);
                    if ($itemEnd === false) break;

                    $itemsToProcess[] = substr($xml, $itemStart, $itemEnd - $itemStart);
                    $searchOffset = $itemEnd + strlen($closeTag);
                }

                $syncedEpisodesCount = 0;
                $downloadedFilesCount = 0;

                foreach ($itemsToProcess as $itemXml) {
                    $epTitleRaw = 'Episódio Desconhecido';
                    if (preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $itemXml, $epTitleMatch)) {
                        $cleanedEpTitle = clean_rss_text($epTitleMatch[1]);
                        if (!empty($cleanedEpTitle)) {
                            $epTitleRaw = $cleanedEpTitle;
                        }
                    }
                    $cleanEpTitle = preg_replace('/[\/\\\?%*:|"<>]/', '-', $epTitleRaw);
                    $cleanEpTitle = trim($cleanEpTitle, " .-\t\n\r\0\x0B");
                    if (empty($cleanEpTitle)) {
                        $cleanEpTitle = 'episodio-' . substr(md5($itemXml), 0, 8);
                    }

                    $mediaUrl = '';
                    $enclosureLength = 0;
                    if (preg_match('/<enclosure\s+[^>]*url=["\']([^"\']+)["\'][^>]*>/i', $itemXml, $encMatch)) {
                        $mediaUrl = html_entity_decode(trim($encMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (preg_match('/length=["\'](\d+)["\']/i', $encMatch[0], $lenMatch)) {
                            $enclosureLength = intval($lenMatch[1]);
                        }
                    } else if (preg_match('/<enclosure[\s\S]*?url=["\']([^"\']+)["\']/i', $itemXml, $fallbackEncMatch)) {
                        $mediaUrl = html_entity_decode(trim($fallbackEncMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    } else if (preg_match('/<media:content\s+[^>]*url=["\']([^"\']+)["\']/i', $itemXml, $mediaMatch)) {
                        $mediaUrl = html_entity_decode(trim($mediaMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }

                    if (empty($mediaUrl)) continue;

                    // Capa individual do episódio (se houver)
                    $epCoverUrl = $coverUrl;
                    if (preg_match('/<itunes:image\s+[^>]*href=["\']([^"\']+)["\']/i', $itemXml, $epImgMatch)) {
                        $candImg = html_entity_decode(trim($epImgMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (!empty($candImg)) $epCoverUrl = $candImg;
                    }

                    $episodeFileName = substr($cleanEpTitle, 0, 180) . '.mp3';
                    $filePath = $podcastDir . '/' . $episodeFileName;
                    $altFilePath = rtrim(UPLOAD_DIR, '/\\') . '/podcast/' . $safePodcastName . '/' . $episodeFileName;

                    // Sempre salvar arquivo sidecar .url para permitir streaming imediato mesmo se o MP3 for grande demais para baixar de uma vez
                    @file_put_contents($filePath . '.url', $mediaUrl);

                    $fileSize = $enclosureLength > 0 ? $enclosureLength : 15728640;

                    if (file_exists($filePath) && filesize($filePath) > 1000) {
                        $fileSize = filesize($filePath);
                    } elseif (file_exists($altFilePath) && filesize($altFilePath) > 1000) {
                        $fileSize = filesize($altFilePath);
                    } else {
                        // Baixar fisicamente dentro da janela segura de tempo da requisição HTTP (máx 10s totais) para evitar 504 Gateway Timeout
                        $elapsed = microtime(true) - $syncStartTime;
                        $shouldAttemptDownload = ($elapsed < 10.0) && ($enclosureLength === 0 || $enclosureLength <= 25 * 1024 * 1024);
                        if ($shouldAttemptDownload && function_exists('curl_init')) {
                            $fp = @fopen($filePath, 'w+b');
                            if ($fp) {
                                $remainingTime = max(4, intval(12 - $elapsed));
                                $ch = curl_init($mediaUrl);
                                curl_setopt($ch, CURLOPT_FILE, $fp);
                                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                                curl_setopt($ch, CURLOPT_MAXREDIRS, 6);
                                curl_setopt($ch, CURLOPT_AUTOREFERER, true);
                                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36');
                                curl_setopt($ch, CURLOPT_TIMEOUT, $remainingTime);
                                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                                $resExec = @curl_exec($ch);
                                $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
                                @curl_close($ch);
                                @fclose($fp);

                                if ($resExec && $httpCode >= 200 && $httpCode < 400 && file_exists($filePath) && filesize($filePath) > 1000) {
                                    $fileSize = filesize($filePath);
                                    $downloadedFilesCount++;
                                } else {
                                    @unlink($filePath);
                                }
                            }
                        }
                    }

                    $durationInSeconds = 1800;
                    if (preg_match('/<itunes:duration[^>]*>([\s\S]*?)<\/itunes:duration>/i', $itemXml, $durMatch)) {
                        $durStr = clean_rss_text($durMatch[1]);
                        if (strpos($durStr, ':') !== false) {
                            $pts = explode(':', $durStr);
                            if (count($pts) === 3) {
                                $durationInSeconds = intval($pts[0]) * 3600 + intval($pts[1]) * 60 + intval($pts[2]);
                            } else if (count($pts) === 2) {
                                $durationInSeconds = intval($pts[0]) * 60 + intval($pts[1]);
                            }
                        } else {
                            $val = intval($durStr);
                            if ($val > 0) $durationInSeconds = $val;
                        }
                    }

                    $relativeFileName = 'podcast/' . $safePodcastName . '/' . $episodeFileName;

                    $stmtCheck = $pdo->prepare("SELECT id FROM songs WHERE file_name = ? OR (genre = 'Podcast' AND album = ? AND title = ?) LIMIT 1");
                    $stmtCheck->execute([$relativeFileName, $podcastName, $epTitleRaw]);
                    $exists = $stmtCheck->fetchColumn();

                    if ($exists) {
                        $stmtUpd = $pdo->prepare("UPDATE songs SET title = ?, artist = ?, album = ?, genre = 'Podcast', file_name = ?, duration = ?, file_size = ?, cover_url = ? WHERE id = ?");
                        $stmtUpd->execute([$epTitleRaw, $authorName ?: $podcastName, $podcastName, $relativeFileName, $durationInSeconds, $fileSize, $epCoverUrl, $exists]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO songs (title, artist, album, genre, file_name, file_size, duration, cover_url) VALUES (?, ?, ?, 'Podcast', ?, ?, ?, ?)");
                        $stmtIns->execute([$epTitleRaw, $authorName ?: $podcastName, $podcastName, $relativeFileName, $fileSize, $durationInSeconds, $epCoverUrl]);
                    }
                    $syncedEpisodesCount++;
                }

                // Excluir episódios excedentes apenas se o limite for numérico e finito (> 0)
                if ($maxEpisodes > 0) {
                    try {
                        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM songs WHERE genre = 'Podcast' AND album = ?");
                        $stmtCount->execute([$podcastName]);
                        $totalEpisodes = intval($stmtCount->fetchColumn());

                        if ($totalEpisodes > $maxEpisodes) {
                            $stmtAll = $pdo->prepare("SELECT id, file_name FROM songs WHERE genre = 'Podcast' AND album = ? ORDER BY created_at DESC, id DESC");
                            $stmtAll->execute([$podcastName]);
                            $allEps = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

                            $epsToDelete = array_slice($allEps, $maxEpisodes);
                            foreach ($epsToDelete as $epToDelete) {
                                $epId = $epToDelete['id'];
                                $epFileName = $epToDelete['file_name'];

                                $pathsToDelete = [
                                    UPLOAD_DIR . '/' . $epFileName,
                                    UPLOAD_DIR . $epFileName,
                                    __DIR__ . '/' . $epFileName,
                                    (defined('PODCAST_DIR') ? PODCAST_DIR . preg_replace('#^podcast/#', '', $epFileName) : '')
                                ];
                                foreach ($pathsToDelete as $pDel) {
                                    if (!empty($pDel)) {
                                        if (file_exists($pDel) && is_file($pDel)) @unlink($pDel);
                                        if (file_exists($pDel . '.url') && is_file($pDel . '.url')) @unlink($pDel . '.url');
                                    }
                                }

                                $stmtDel = $pdo->prepare("DELETE FROM songs WHERE id = ?");
                                $stmtDel->execute([$epId]);
                            }
                        }
                    } catch (Exception $delErr) {}
                }

                return [
                    'success' => true,
                    'podcastName' => $podcastName,
                    'downloaded' => $syncedEpisodesCount,
                    'downloadedFiles' => $downloadedFilesCount,
                    'episodeCount' => $syncedEpisodesCount,
                    'feedUrl' => $feedUrl,
                    'coverUrl' => $coverUrl
                ];
            } catch (Throwable $e) {
                return ['error' => 'Erro ao sincronizar podcast: ' . $e->getMessage(), 'success' => false];
            }
        }
    }

    if (!function_exists('get_dir_size_and_subdirs')) {
        function get_dir_size_and_subdirs($dirPath) {
            $totalSize = 0;
            $directSubdirs = 0;
            $totalSubdirs = 0;
            $files = 0;

            if (!phplayer_dir_is_accessible($dirPath)) {
                return ['size' => 0, 'direct_subdirs' => 0, 'subdirs' => 0, 'total_subdirs' => 0, 'files' => 0];
            }

            // Contagem de subpastas diretas (nível imediato) via opendir/readdir
            $baseTrim = rtrim($dirPath, '/\\');
            if ($baseTrim === '' && substr($dirPath, 0, 1) === '/') {
                $baseTrim = '';
            }
            $immediate = phplayer_list_dir_entries($dirPath);
            foreach ($immediate as $item) {
                if (phplayer_is_system_ignored_dir($item)) continue;
                if (@is_dir($baseTrim . DIRECTORY_SEPARATOR . $item)) {
                    $directSubdirs++;
                }
            }

            // Cálculo recursivo seguro (suporta links simbólicos, montagens ACL/SMB e ignora pastas protegidas sem abortar)
            $visited = [];
            phplayer_walk_directory($dirPath, function($fullPath, $relPath, $entryName, $isDir) use (&$totalSubdirs, &$files, &$totalSize) {
                if ($isDir) {
                    $totalSubdirs++;
                } else {
                    $files++;
                    $sz = @filesize($fullPath);
                    if ($sz !== false) {
                        $totalSize += (int)$sz;
                    }
                }
            }, '', $visited, false, 0, 16);

            if ($totalSubdirs < $directSubdirs) {
                $totalSubdirs = $directSubdirs;
            }

            return [
                'size' => $totalSize,
                'direct_subdirs' => $directSubdirs,
                'subdirs' => $directSubdirs,
                'total_subdirs' => $totalSubdirs,
                'files' => $files
            ];
        }
    }

    switch ($route) {
    
        case 'list_users':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado para listar usuários']);
            exit;
        }
        $stmt = $pdo->query("SELECT username, role, can_download, can_share, dashboardLimit FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($users);
        break;

    case 'create_user':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'ouvinte';
        if (!$username || !$password) {
            http_response_code(400);
            echo json_encode(['error' => 'Nome e senha obrigatórios']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Erro ao criar usuário']);
        }
        break;

    case 'delete_user':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }
        $username = $_GET['username'] ?? '';
        if (strtolower($username) === 'admin') {
            http_response_code(400);
            echo json_encode(['error' => 'Admin não pode ser deletado']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE username = ?");
        $stmt->execute([$username]);
        echo json_encode(['success' => true]);
        break;
        
    case 'update_user':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }
        $username = $_GET['username'] ?? '';
        $can_download = $input['can_download'] ?? null;
        
        if ($can_download !== null) {
            $val = $can_download ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE users SET can_download = ? WHERE username = ?");
            $stmt->execute([$val, $username]);
        }
        
        $can_share = $input['can_share'] ?? null;
        if ($can_share !== null) {
            $val = $can_share ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE users SET can_share = ? WHERE username = ?");
            $stmt->execute([$val, $username]);
        }
        
        echo json_encode(['success' => true]);
        break;
        
    case 'create_share':
        if (!is_admin_user($pdo)) {
            $stmt = $pdo->prepare("SELECT can_share FROM users WHERE username = ?");
            $stmt->execute([$current_username]);
            $u = $stmt->fetch();
            if (!$u || $u['can_share'] == 0) {
                http_response_code(403);
                echo json_encode(['error' => 'Você não tem permissão para compartilhar.']);
                exit;
            }
        }
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS shares (
                share_hash VARCHAR(100) PRIMARY KEY,
                target_type VARCHAR(50),
                target_id VARCHAR(500),
                target_name VARCHAR(255),
                created_by VARCHAR(50) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $shareCols = $pdo->query("SHOW COLUMNS FROM `shares`");
            $existingCols = $shareCols ? $shareCols->fetchAll(PDO::FETCH_COLUMN) : [];
            if (!empty($existingCols)) {
                if (!in_array('created_by', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL");
                }
                if (!in_array('expires_at', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL");
                }
                if (!in_array('target_name', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL");
                }
            }
        } catch (Throwable $e) {
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL"); } catch(Throwable $te) {}
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL"); } catch(Throwable $te) {}
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL"); } catch(Throwable $te) {}
        }
        
        $hash = substr(md5(uniqid(rand(), true)), 0, 12);
        $type = $input['type'] ?? 'album';
        $id = $input['id'] ?? '';
        $name = $input['name'] ?? 'Compartilhamento';
        $expires = $input['expires_days'] ?? 7; // default 7 days
        
        $expires_at = null;
        if ($expires > 0) {
            $expires_at = date('Y-m-d H:i:s', strtotime("+$expires days"));
        }
        
        $stmt = $pdo->prepare("INSERT INTO shares (share_hash, target_type, target_id, target_name, created_by, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
        try {
            $stmt->execute([$hash, $type, $id, $name, $current_username, $expires_at]);
        } catch (Throwable $e) {
            exit(json_encode(['error' => $e->getMessage()]));
        }
        
        echo json_encode(['success' => true, 'hash' => $hash, 'url' => '?share=' . $hash]);
        break;

    case 'list_shares':
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS shares (
                share_hash VARCHAR(100) PRIMARY KEY,
                target_type VARCHAR(50),
                target_id VARCHAR(500),
                target_name VARCHAR(255),
                created_by VARCHAR(50) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            
            $shareCols = $pdo->query("SHOW COLUMNS FROM `shares`");
            $existingCols = $shareCols ? $shareCols->fetchAll(PDO::FETCH_COLUMN) : [];
            if (!empty($existingCols)) {
                if (!in_array('created_by', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL");
                }
                if (!in_array('expires_at', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL");
                }
                if (!in_array('target_name', $existingCols)) {
                    $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL");
                }
            }
        } catch (Throwable $e) {
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `created_by` VARCHAR(50) DEFAULT NULL"); } catch(Throwable $te) {}
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `expires_at` DATETIME DEFAULT NULL"); } catch(Throwable $te) {}
            try { $pdo->exec("ALTER TABLE `shares` ADD COLUMN `target_name` VARCHAR(255) DEFAULT NULL"); } catch(Throwable $te) {}
        }

        try {
            if (!is_admin_user($pdo)) {
                $stmt = $pdo->prepare("SELECT * FROM shares WHERE created_by = ? ORDER BY created_at DESC");
                $stmt->execute([$current_username]);
            } else {
                $stmt = $pdo->query("SELECT * FROM shares ORDER BY created_at DESC");
            }
            $shares = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            echo json_encode($shares);
        } catch (Throwable $e) {
            echo json_encode([]);
        }
        break;

    case 'delete_share':
        $hash = $_GET['hash'] ?? '';
        if (!is_admin_user($pdo)) {
            $stmt = $pdo->prepare("DELETE FROM shares WHERE share_hash = ? AND created_by = ?");
            $stmt->execute([$hash, $current_username]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM shares WHERE share_hash = ?");
            $stmt->execute([$hash]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'update_share':
        $hash = $_GET['hash'] ?? '';
        $expires = $input['expires_days'] ?? 7;
        
        $expires_at = null;
        if ($expires > 0) {
            $expires_at = date('Y-m-d H:i:s', strtotime("+$expires days"));
        }
        
        if (!is_admin_user($pdo)) {
            $stmt = $pdo->prepare("UPDATE shares SET expires_at = ? WHERE share_hash = ? AND created_by = ?");
            $stmt->execute([$expires_at, $hash, $current_username]);
        } else {
            $stmt = $pdo->prepare("UPDATE shares SET expires_at = ? WHERE share_hash = ?");
            $stmt->execute([$expires_at, $hash]);
        }
        echo json_encode(['success' => true]);
        break;

    

    

    

    
    case 'save_github_config':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $repo = trim($input['github_repo'] ?? 'leirson/phplayer');
        $branch = trim($input['github_branch'] ?? 'main');
        $token = trim($input['github_token'] ?? '');
        if ($repo === '') $repo = 'leirson/phplayer';
        if ($branch === '') $branch = 'main';
        // Remove full URL prefix if user pasted https://github.com/owner/repo
        $repo = preg_replace('#^https?://(www\.)?github\.com/#i', '', $repo);
        $repo = trim(preg_replace('#\.git$#i', '', $repo), '/');

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute(['github_repo', $repo]);
            $stmt->execute(['github_branch', $branch]);
            if ($token !== '__KEEP__') {
                $stmt->execute(['github_token', $token]);
            }
            echo json_encode(['success' => true, 'github_repo' => $repo, 'github_branch' => $branch, 'has_token' => ($token !== '' && $token !== '__KEEP__')]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;

    case 'check_update':
    case 'github_status':
    case 'check_github':
        if (!function_exists('phplayer_get_local_version')) {
            function phplayer_get_local_version() {
                $verFile = __DIR__ . '/version.php';
                if (file_exists($verFile)) {
                    $content = @file_get_contents($verFile);
                    if ($content && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $content, $m)) {
                        return trim($m[1]);
                    }
                }
                return defined('PHPLAYER_VERSION') ? PHPLAYER_VERSION : '2.0.5';
            }
        }

        if (!function_exists('phplayer_get_github_cfg')) {
            function phplayer_get_github_cfg($pdo) {
                $cfg = [
                    'repo' => 'leirson/phplayer',
                    'branch' => 'main',
                    'token' => ''
                ];
                try {
                    if ($pdo) {
                        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('github_repo', 'github_branch', 'github_token')");
                        if ($stmt) {
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                if ($row['setting_key'] === 'github_repo' && !empty(trim($row['setting_value']))) {
                                    $cfg['repo'] = trim($row['setting_value']);
                                } elseif ($row['setting_key'] === 'github_branch' && !empty(trim($row['setting_value']))) {
                                    $cfg['branch'] = trim($row['setting_value']);
                                } elseif ($row['setting_key'] === 'github_token' && !empty(trim($row['setting_value']))) {
                                    $cfg['token'] = trim($row['setting_value']);
                                }
                            }
                        }
                    }
                } catch (Throwable $e) {}

                if (!empty($_GET['repo'])) {
                    $r = preg_replace('#^https?://(www\.)?github\.com/#i', '', trim($_GET['repo']));
                    $cfg['repo'] = trim(preg_replace('#\.git$#i', '', $r), '/');
                }
                if (!empty($_GET['branch'])) {
                    $cfg['branch'] = trim($_GET['branch']);
                }
                return $cfg;
            }
        }

        if (!function_exists('phplayer_github_http')) {
            function phplayer_github_http($url, $timeout = 10, $token = '', $headOrRange = false) {
                $t0 = microtime(true);
                $ua = 'PHPlayer-Updater/' . phplayer_get_local_version() . ' (PHP/' . PHP_VERSION . ')';
                $headers = [
                    'User-Agent: ' . $ua,
                    'Accept: application/vnd.github+json, text/plain, */*',
                    'Cache-Control: no-cache'
                ];
                if (!empty($token)) {
                    $headers[] = 'Authorization: Bearer ' . $token;
                }
                if ($headOrRange) {
                    $headers[] = 'Range: bytes=0-1023';
                }

                $result = [
                    'ok' => false,
                    'http_code' => 0,
                    'body' => '',
                    'latency_ms' => 0,
                    'method_used' => 'none',
                    'error' => '',
                    'rate_limit_remaining' => null,
                    'rate_limit_limit' => null
                ];

                // 1) Tentar via cURL (recomendado na maioria das hospedagens PHP)
                if (function_exists('curl_init')) {
                    $respHeaders = [];
                    $ch = @curl_init($url);
                    if ($ch) {
                        @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                        @curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
                        @curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                        @curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(8, $timeout));
                        @curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        @curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                        @curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                        @curl_setopt($ch, CURLOPT_USERAGENT, $ua);
                        @curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($curl, $headerLine) use (&$respHeaders) {
                            $len = strlen($headerLine);
                            $parts = explode(':', $headerLine, 2);
                            if (count($parts) === 2) {
                                $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                            }
                            return $len;
                        });

                        $body = @curl_exec($ch);
                        $httpCode = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        $curlErr = @curl_error($ch);
                        @curl_close($ch);

                        $result['latency_ms'] = (int)round((microtime(true) - $t0) * 1000);
                        $result['method_used'] = 'curl';
                        $result['http_code'] = $httpCode;
                        if (isset($respHeaders['x-ratelimit-remaining'])) {
                            $result['rate_limit_remaining'] = (int)$respHeaders['x-ratelimit-remaining'];
                        }
                        if (isset($respHeaders['x-ratelimit-limit'])) {
                            $result['rate_limit_limit'] = (int)$respHeaders['x-ratelimit-limit'];
                        }

                        if ($body !== false && $httpCode >= 200 && $httpCode < 400) {
                            $result['ok'] = true;
                            $result['body'] = (string)$body;
                            return $result;
                        } else {
                            $result['body'] = is_string($body) ? $body : '';
                            $result['error'] = $curlErr ?: ('HTTP ' . $httpCode);
                            // Se recebeu resposta HTTP do GitHub (ex: 404, 403), não precisa repetir via stream
                            if ($httpCode >= 400) {
                                return $result;
                            }
                        }
                    }
                }

                // 2) Fallback para PHP Stream (file_get_contents) se allow_url_fopen estiver ativo
                if (ini_get('allow_url_fopen')) {
                    $t1 = microtime(true);
                    $ctx = stream_context_create([
                        'http' => [
                            'method' => 'GET',
                            'header' => implode("\r\n", $headers) . "\r\n",
                            'timeout' => $timeout,
                            'follow_location' => 1,
                            'max_redirects' => 5,
                            'ignore_errors' => true
                        ],
                        'ssl' => [
                            'verify_peer' => false,
                            'verify_peer_name' => false
                        ]
                    ]);

                    $body = @file_get_contents($url, false, $ctx);
                    $httpCode = 0;
                    if (isset($http_response_header) && is_array($http_response_header)) {
                        foreach ($http_response_header as $hdr) {
                            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdr, $m)) {
                                $httpCode = (int)$m[1];
                            } elseif (stripos($hdr, 'x-ratelimit-remaining:') === 0) {
                                $result['rate_limit_remaining'] = (int)trim(substr($hdr, strlen('x-ratelimit-remaining:')));
                            } elseif (stripos($hdr, 'x-ratelimit-limit:') === 0) {
                                $result['rate_limit_limit'] = (int)trim(substr($hdr, strlen('x-ratelimit-limit:')));
                            }
                        }
                    }

                    $result['latency_ms'] = (int)round((microtime(true) - $t1) * 1000);
                    $result['method_used'] = 'stream';
                    $result['http_code'] = $httpCode;

                    if ($body !== false && ($httpCode === 0 || ($httpCode >= 200 && $httpCode < 400))) {
                        $result['ok'] = true;
                        $result['body'] = (string)$body;
                        $result['error'] = '';
                        return $result;
                    } else {
                        $result['body'] = is_string($body) ? $body : '';
                        if (empty($result['error'])) {
                            $result['error'] = $httpCode > 0 ? ('HTTP ' . $httpCode) : 'Falha na conexão via stream (verifique DNS/Firewall/SSL)';
                        }
                    }
                } elseif ($result['method_used'] === 'none') {
                    $result['error'] = 'Nem cURL nem allow_url_fopen estão habilitados neste servidor PHP.';
                }

                return $result;
            }
        }

        if (!function_exists('phplayer_parse_changelog')) {
            function phplayer_parse_changelog($rawContent) {
                if (!is_string($rawContent) || trim($rawContent) === '') {
                    return '';
                }
                // Suporta LF (\n) e CRLF (\r\n)
                if (preg_match('/\$changelog\s*=\s*<<<[\'"]?EOT[\'"]?\r?\n(.*?)\r?\nEOT;/s', $rawContent, $m)) {
                    return trim($m[1]);
                }
                // Fallback caso o arquivo seja texto puro
                $cleaned = preg_replace('/^<\?php\s*/i', '', $rawContent);
                return trim($cleaned);
            }
        }

        $current_version = phplayer_get_local_version();
        $ghCfg = phplayer_get_github_cfg($pdo);
        $repo = $ghCfg['repo'];
        $branch = $ghCfg['branch'];
        $token = $ghCfg['token'];
        $cacheBust = time();

        // 1. Buscar version.php remoto (Raw -> Fallback GitHub API Contents)
        $verUrl = "https://raw.githubusercontent.com/{$repo}/{$branch}/version.php?t={$cacheBust}";
        $verReq = phplayer_github_http($verUrl, 10, $token);
        $remote_version = $current_version;
        $version_found = false;

        if ($verReq['ok'] && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $verReq['body'], $m)) {
            $remote_version = trim($m[1]);
            $version_found = true;
        } else {
            // Fallback via GitHub API Contents caso raw.githubusercontent.com seja bloqueado
            $apiVerUrl = "https://api.github.com/repos/{$repo}/contents/version.php?ref=" . rawurlencode($branch);
            $apiVerReq = phplayer_github_http($apiVerUrl, 10, $token);
            if ($apiVerReq['ok']) {
                $jsonVer = @json_decode($apiVerReq['body'], true);
                if (!empty($jsonVer['content'])) {
                    $decodedVer = base64_decode($jsonVer['content']);
                    if ($decodedVer && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $decodedVer, $m)) {
                        $remote_version = trim($m[1]);
                        $version_found = true;
                        $verReq = $apiVerReq;
                    }
                }
            }
        }

        // 2. Buscar changelog.php remoto (Raw -> Fallback GitHub API Contents)
        $chgUrl = "https://raw.githubusercontent.com/{$repo}/{$branch}/changelog.php?t={$cacheBust}";
        $chgReq = phplayer_github_http($chgUrl, 10, $token);
        $changelog = '';
        $changelog_found = false;

        if ($chgReq['ok']) {
            $parsedChg = phplayer_parse_changelog($chgReq['body']);
            if ($parsedChg !== '') {
                $changelog = $parsedChg;
                $changelog_found = true;
            }
        }
        if (!$changelog_found) {
            $apiChgUrl = "https://api.github.com/repos/{$repo}/contents/changelog.php?ref=" . rawurlencode($branch);
            $apiChgReq = phplayer_github_http($apiChgUrl, 10, $token);
            if ($apiChgReq['ok']) {
                $jsonChg = @json_decode($apiChgReq['body'], true);
                if (!empty($jsonChg['content'])) {
                    $decodedChg = base64_decode($jsonChg['content']);
                    $parsedChg = phplayer_parse_changelog($decodedChg);
                    if ($parsedChg !== '') {
                        $changelog = $parsedChg;
                        $changelog_found = true;
                        $chgReq = $apiChgReq;
                    }
                }
            }
        }

        if (!$changelog_found) {
            // Fallback para changelog local se existir, avisando motivo
            if (file_exists(__DIR__ . '/changelog.php')) {
                $localChgRaw = @file_get_contents(__DIR__ . '/changelog.php');
                $localChg = phplayer_parse_changelog($localChgRaw);
                $changelog = "[Aviso: Exibindo changelog local — GitHub retornou " . ($chgReq['error'] ?: 'erro') . "]\n\n" . $localChg;
            } else {
                $changelog = "Não foi possível carregar o changelog do GitHub (" . ($chgReq['error'] ?: 'Sem resposta') . ").";
            }
        }

        // Se a rota for check_update simples, já retorna os dados com telemetria de conexão
        if ($route === 'check_update') {
            echo json_encode([
                'success' => $version_found,
                'github_connected' => $version_found,
                'current_version' => $current_version,
                'remote_version' => $remote_version,
                'has_update' => version_compare($remote_version, $current_version, '>'),
                'changelog' => $changelog,
                'repo' => $repo,
                'branch' => $branch,
                'http_code' => $verReq['http_code'],
                'latency_ms' => $verReq['latency_ms'],
                'method_used' => $verReq['method_used'],
                'error' => $version_found ? null : ($verReq['error'] ?: 'Não foi possível ler version.php no repositório GitHub.')
            ]);
            exit;
        }

        // Rota completa de diagnóstico: github_status / check_github
        $apiRepoUrl = "https://api.github.com/repos/{$repo}";
        $repoReq = phplayer_github_http($apiRepoUrl, 10, $token);
        $repoInfo = $repoReq['ok'] ? (@json_decode($repoReq['body'], true) ?: []) : [];

        $apiCommitUrl = "https://api.github.com/repos/{$repo}/commits/" . rawurlencode($branch);
        $commitReq = phplayer_github_http($apiCommitUrl, 10, $token);
        $commitData = $commitReq['ok'] ? (@json_decode($commitReq['body'], true) ?: []) : [];
        $latestCommit = null;
        if (!empty($commitData['sha'])) {
            $latestCommit = [
                'sha' => substr($commitData['sha'], 0, 7),
                'full_sha' => $commitData['sha'],
                'message' => trim( strtok($commitData['commit']['message'] ?? 'Sem mensagem', "\n") ),
                'author' => $commitData['commit']['author']['name'] ?? ($commitData['author']['login'] ?? 'Desconhecido'),
                'date' => $commitData['commit']['author']['date'] ?? null,
                'html_url' => $commitData['html_url'] ?? "https://github.com/{$repo}/commit/{$commitData['sha']}"
            ];
        }

        $zipUrl = "https://github.com/{$repo}/archive/refs/heads/{$branch}.zip";
        $zipReq = phplayer_github_http($zipUrl, 12, $token, true);

        $envInfo = [
            'php_version' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'curl_enabled' => function_exists('curl_init'),
            'allow_url_fopen' => (bool)ini_get('allow_url_fopen'),
            'openssl_enabled' => extension_loaded('openssl'),
            'zip_enabled' => class_exists('ZipArchive'),
            'dir_writable' => is_writable(__DIR__),
            'temp_writable' => is_writable(sys_get_temp_dir())
        ];

        $checks = [
            'github_api' => [
                'name' => 'GitHub REST API (api.github.com)',
                'url' => $apiRepoUrl,
                'ok' => $repoReq['ok'],
                'http_code' => $repoReq['http_code'],
                'latency_ms' => $repoReq['latency_ms'],
                'method' => $repoReq['method_used'],
                'error' => $repoReq['error'],
                'details' => $repoReq['ok']
                    ? ('Repositório ' . (($repoInfo['private'] ?? false) ? 'Privado' : 'Público') . ' • Branch padrão: ' . ($repoInfo['default_branch'] ?? $branch))
                    : ('Falha: ' . ($repoReq['error'] ?: 'Inacessível'))
            ],
            'github_raw_version' => [
                'name' => 'Versão Remota (raw.githubusercontent.com)',
                'url' => "https://raw.githubusercontent.com/{$repo}/{$branch}/version.php",
                'ok' => $version_found,
                'http_code' => $verReq['http_code'],
                'latency_ms' => $verReq['latency_ms'],
                'method' => $verReq['method_used'],
                'error' => $verReq['error'],
                'details' => $version_found ? ("Versão detectada: v{$remote_version}") : ('Erro: ' . ($verReq['error'] ?: 'version.php inválido'))
            ],
            'github_raw_changelog' => [
                'name' => 'Changelog Remoto (changelog.php)',
                'url' => "https://raw.githubusercontent.com/{$repo}/{$branch}/changelog.php",
                'ok' => $changelog_found,
                'http_code' => $chgReq['http_code'],
                'latency_ms' => $chgReq['latency_ms'],
                'method' => $chgReq['method_used'],
                'error' => $chgReq['error'],
                'details' => $changelog_found ? ('Carregado (' . strlen($changelog) . ' bytes)') : ('Erro: ' . ($chgReq['error'] ?: 'changelog.php inacessível'))
            ],
            'github_commits' => [
                'name' => 'Histórico de Commits (' . $branch . ')',
                'url' => $apiCommitUrl,
                'ok' => ($latestCommit !== null),
                'http_code' => $commitReq['http_code'],
                'latency_ms' => $commitReq['latency_ms'],
                'method' => $commitReq['method_used'],
                'error' => $commitReq['error'],
                'details' => $latestCommit ? ('Commit #' . $latestCommit['sha'] . ' por ' . $latestCommit['author']) : ('Erro: ' . ($commitReq['error'] ?: 'Sem dados de commit'))
            ],
            'github_zip_archive' => [
                'name' => 'Pacote de Atualização (.zip)',
                'url' => $zipUrl,
                'ok' => $zipReq['ok'],
                'http_code' => $zipReq['http_code'],
                'latency_ms' => $zipReq['latency_ms'],
                'method' => $zipReq['method_used'],
                'error' => $zipReq['error'],
                'details' => $zipReq['ok'] ? 'Download ZIP acessível (Codeload GitHub OK)' : ('Erro: ' . ($zipReq['error'] ?: 'Falha ao testar pacote ZIP'))
            ]
        ];

        $allGithubOk = $version_found && ($repoReq['ok'] || $changelog_found);
        $avgLatency = (int)round(($verReq['latency_ms'] + $chgReq['latency_ms'] + $repoReq['latency_ms']) / 3);

        echo json_encode([
            'success' => $allGithubOk,
            'overall_status' => $allGithubOk ? 'connected' : ($version_found || $repoReq['ok'] ? 'partial' : 'offline'),
            'repo' => $repo,
            'branch' => $branch,
            'has_token' => !empty($token),
            'current_version' => $current_version,
            'remote_version' => $remote_version,
            'has_update' => version_compare($remote_version, $current_version, '>'),
            'changelog' => $changelog,
            'latest_commit' => $latestCommit,
            'rate_limit' => [
                'remaining' => $repoReq['rate_limit_remaining'] ?? $commitReq['rate_limit_remaining'],
                'limit' => $repoReq['rate_limit_limit'] ?? $commitReq['rate_limit_limit']
            ],
            'avg_latency_ms' => $avgLatency,
            'method_used' => $verReq['method_used'],
            'checks' => $checks,
            'environment' => $envInfo,
            'checked_at' => date('Y-m-d H:i:s')
        ]);
        exit;

    case 'do_update':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
        }
        if (!class_exists('ZipArchive')) {
            exit(json_encode(['success' => false, 'error' => 'A extensão ZipArchive não está habilitada no PHP.']));
        }

        $repo = 'leirson/phplayer';
        $branch = 'main';
        $token = '';
        try {
            if ($pdo) {
                $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('github_repo', 'github_branch', 'github_token')");
                if ($stmt) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        if ($row['setting_key'] === 'github_repo' && !empty(trim($row['setting_value']))) $repo = trim($row['setting_value']);
                        if ($row['setting_key'] === 'github_branch' && !empty(trim($row['setting_value']))) $branch = trim($row['setting_value']);
                        if ($row['setting_key'] === 'github_token' && !empty(trim($row['setting_value']))) $token = trim($row['setting_value']);
                    }
                }
            }
        } catch (Throwable $e) {}

        $zip_url = "https://github.com/{$repo}/archive/refs/heads/{$branch}.zip";
        $temp_zip = sys_get_temp_dir() . '/phplayer_update_' . time() . '.zip';

        $zip_content = false;
        $download_err = '';
        if (function_exists('curl_init')) {
            $ch = @curl_init($zip_url);
            @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            @curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            @curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            @curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            @curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            $hdrs = ['User-Agent: PHPlayer-Updater/1.0'];
            if (!empty($token)) $hdrs[] = 'Authorization: Bearer ' . $token;
            @curl_setopt($ch, CURLOPT_HTTPHEADER, $hdrs);
            $zip_content = @curl_exec($ch);
            $http_code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $download_err = @curl_error($ch);
            @curl_close($ch);
            if ($http_code < 200 || $http_code >= 400) {
                $zip_content = false;
                if (!$download_err) $download_err = "HTTP {$http_code}";
            }
        }

        if (!$zip_content && ini_get('allow_url_fopen')) {
            $hdrStr = "User-Agent: PHPlayer-Updater/1.0\r\n";
            if (!empty($token)) $hdrStr .= "Authorization: Bearer {$token}\r\n";
            $ctx = stream_context_create([
                'http' => ['timeout' => 60, 'header' => $hdrStr, 'follow_location' => 1],
                'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
            ]);
            $zip_content = @file_get_contents($zip_url, false, $ctx);
        }

        if (!$zip_content || strlen($zip_content) < 1000) {
            exit(json_encode([
                'success' => false,
                'error' => 'Não foi possível baixar o pacote de atualização do GitHub (' . ($download_err ?: 'pacote vazio ou inacessível') . ').'
            ]));
        }

        @file_put_contents($temp_zip, $zip_content);

        $zip = new ZipArchive;
        if ($zip->open($temp_zip) === TRUE) {
            $temp_extract_dir = sys_get_temp_dir() . '/phplayer_extract_' . time();
            @mkdir($temp_extract_dir, 0755, true);
            $zip->extractTo($temp_extract_dir);
            $zip->close();

            $extracted_folders = glob($temp_extract_dir . '/*', GLOB_ONLYDIR);
            $source_dir = $temp_extract_dir;
            if (is_array($extracted_folders) && count($extracted_folders) === 1) {
                $source_dir = $extracted_folders[0];
            }

            if (!function_exists('copy_dir_update')) {
                function copy_dir_update($src, $dst, $baseSrc = null) {
                    if ($baseSrc === null) $baseSrc = $src;
                    $protected_dirs = ['music', 'podcast', 'covers', 'uploads', 'images', 'backup', '.git'];
                    $dir = @opendir($src);
                    if (!$dir) return;
                    if (!is_dir($dst)) @mkdir($dst, 0755, true);
                    while (false !== ($file = readdir($dir))) {
                        if ($file === '.' || $file === '..') continue;
                        $srcFile = $src . '/' . $file;
                        $dstFile = $dst . '/' . $file;
                        $relPath = ltrim(str_replace($baseSrc, '', $srcFile), '/\\');

                        if ($relPath === 'config.php' && file_exists($dstFile)) {
                            continue;
                        }
                        $skip = false;
                        foreach ($protected_dirs as $pdir) {
                            if ($relPath === $pdir || strpos($relPath, $pdir . '/') === 0 || strpos($relPath, $pdir . '\\') === 0) {
                                if (file_exists($dstFile)) {
                                    $skip = true;
                                    break;
                                }
                            }
                        }
                        if ($skip) continue;

                        if (is_dir($srcFile)) {
                            copy_dir_update($srcFile, $dstFile, $baseSrc);
                        } else {
                            @copy($srcFile, $dstFile);
                        }
                    }
                    closedir($dir);
                }
            }

            copy_dir_update($source_dir, __DIR__);

            @unlink($temp_zip);
            if (!function_exists('delete_dir_update')) {
                function delete_dir_update($dir) {
                    if (empty($dir) || !file_exists($dir)) return;
                    if (!is_dir($dir)) { @unlink($dir); return; }
                    $files = @scandir($dir);
                    if ($files === false) return;
                    foreach (array_diff($files, ['.', '..']) as $file) {
                        $path = $dir . '/' . $file;
                        is_dir($path) ? delete_dir_update($path) : @unlink($path);
                    }
                    if (file_exists($dir) && is_dir($dir)) {
                        @rmdir($dir);
                    }
                }
            }
            delete_dir_update($temp_extract_dir);

            $new_ver = '1.0.0';
            if (file_exists(__DIR__ . '/version.php')) {
                $vc = @file_get_contents(__DIR__ . '/version.php');
                if ($vc && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $vc, $vm)) {
                    $new_ver = trim($vm[1]);
                }
            }

            echo json_encode(['success' => true, 'new_version' => $new_ver]);
        } else {
            @unlink($temp_zip);
            echo json_encode(['success' => false, 'error' => 'Falha ao extrair o arquivo de atualização (.zip).']);
        }
        exit;

    case 'system_backups_list':
    case 'system_backup_create':
    case 'system_backup_restore':
    case 'system_backup_delete':
    case 'system_backup_download':
        if (!function_exists('phplayer_is_valid_backup_name')) {
            function phplayer_is_valid_backup_name($name) {
                $name = (string)$name;
                if ($name === '' || strlen($name) > 120) return false;
                if (strpos($name, "\0") !== false || strpos($name, '/') !== false || strpos($name, '\\') !== false || strpos($name, '..') !== false) {
                    return false;
                }
                return (bool)preg_match('/^phplayer_backup_\d{8}_\d{6}(?:_v[0-9A-Za-z._-]{1,32})?(?:\.zip)?$/', $name);
            }
        }
        if (!function_exists('phplayer_get_backup_dir')) {
            function phplayer_get_backup_dir($createIfMissing = true) {
                $backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backup';
                if (!is_dir($backupDir)) {
                    if (!$createIfMissing) return false;
                    if (!@mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
                        return false;
                    }
                }
                // Bloquear listagem e acesso direto via HTTP na pasta backup/
                $htaccess = $backupDir . DIRECTORY_SEPARATOR . '.htaccess';
                if (!file_exists($htaccess) && @is_writable($backupDir)) {
                    @file_put_contents($htaccess, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\nOptions -Indexes\n");
                }
                $idxFile = $backupDir . DIRECTORY_SEPARATOR . 'index.php';
                if (!file_exists($idxFile) && @is_writable($backupDir)) {
                    @file_put_contents($idxFile, "<?php\nhttp_response_code(403);\nexit('Forbidden');\n");
                }
                return $backupDir;
            }
        }
        if (!function_exists('phplayer_get_images_dir_for_backup')) {
            function phplayer_get_images_dir_for_backup() {
                if (defined('IMAGES_DIR') && trim((string)IMAGES_DIR) !== '') {
                    return rtrim((string)IMAGES_DIR, '/\\');
                }
                return __DIR__ . DIRECTORY_SEPARATOR . 'images';
            }
        }
        if (!function_exists('phplayer_backup_disallowed_image_exts')) {
            function phplayer_backup_disallowed_image_exts() {
                return ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'shtml', 'cgi', 'pl', 'py', 'sh', 'exe', 'bat', 'cmd', 'js', 'mjs', 'htaccess'];
            }
        }
        if (!function_exists('phplayer_delete_backup_tree')) {
            function phplayer_delete_backup_tree($path) {
                if (empty($path) || !file_exists($path)) return true;
                if (!is_dir($path) || is_link($path)) {
                    return @unlink($path);
                }
                $items = @scandir($path);
                if (is_array($items)) {
                    foreach ($items as $it) {
                        if ($it === '.' || $it === '..') continue;
                        phplayer_delete_backup_tree($path . DIRECTORY_SEPARATOR . $it);
                    }
                }
                return @rmdir($path);
            }
        }
        if (!function_exists('phplayer_dir_size_and_count')) {
            function phplayer_dir_size_and_count($dir) {
                $bytes = 0;
                $count = 0;
                $items = @scandir($dir);
                if (!is_array($items)) return ['bytes' => 0, 'count' => 0];
                foreach ($items as $it) {
                    if ($it === '.' || $it === '..') continue;
                    $p = $dir . DIRECTORY_SEPARATOR . $it;
                    if (is_link($p)) continue;
                    if (is_dir($p)) {
                        $sub = phplayer_dir_size_and_count($p);
                        $bytes += $sub['bytes'];
                        $count += $sub['count'];
                    } elseif (is_file($p)) {
                        $bytes += (int)@filesize($p);
                        if (strtolower($it) !== 'backup_manifest.json') {
                            $count++;
                        }
                    }
                }
                return ['bytes' => $bytes, 'count' => $count];
            }
        }
        if (!function_exists('phplayer_list_system_backups')) {
            function phplayer_list_system_backups() {
                $backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backup';
                if (!is_dir($backupDir)) return [];
                $entries = @scandir($backupDir);
                if (!is_array($entries)) return [];
                $list = [];
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..') continue;
                    if (!phplayer_is_valid_backup_name($entry)) continue;
                    $fullPath = $backupDir . DIRECTORY_SEPARATOR . $entry;
                    if (is_link($fullPath)) continue;
                    $isZip = (substr(strtolower($entry), -4) === '.zip') && is_file($fullPath);
                    $isFolder = is_dir($fullPath);
                    if (!$isZip && !$isFolder) continue;

                    $mtime = (int)@filemtime($fullPath);
                    $sizeBytes = 0;
                    $fileCount = 0;
                    $imagesCount = 0;
                    $tablesCount = 0;
                    $rowsCount = 0;
                    $hasSql = false;
                    $version = '';
                    $createdAt = $mtime > 0 ? date('Y-m-d H:i:s', $mtime) : '';
                    $createdBy = '';
                    $note = 'Backup (/images + SQL)';

                    if (preg_match('/_v([0-9A-Za-z._-]+?)(?:\.zip)?$/', $entry, $vm)) {
                        $version = $vm[1];
                    }

                    $mData = null;
                    if ($isZip) {
                        $sizeBytes = (int)@filesize($fullPath);
                        if (class_exists('ZipArchive')) {
                            $z = new ZipArchive();
                            if ($z->open($fullPath) === true) {
                                $fileCount = max(0, (int)$z->numFiles);
                                $hasSql = ($z->locateName('database.sql') !== false);
                                $manifestRaw = $z->getFromName('backup_manifest.json');
                                if (is_string($manifestRaw) && $manifestRaw !== '') {
                                    $decoded = @json_decode($manifestRaw, true);
                                    if (is_array($decoded)) $mData = $decoded;
                                    if ($fileCount > 0) $fileCount--;
                                }
                                $z->close();
                            }
                        }
                    } else {
                        $stats = phplayer_dir_size_and_count($fullPath);
                        $sizeBytes = $stats['bytes'];
                        $fileCount = $stats['count'];
                        $hasSql = is_file($fullPath . DIRECTORY_SEPARATOR . 'database.sql');
                        $mFile = $fullPath . DIRECTORY_SEPARATOR . 'backup_manifest.json';
                        if (is_file($mFile)) {
                            $decoded = @json_decode((string)@file_get_contents($mFile), true);
                            if (is_array($decoded)) $mData = $decoded;
                        }
                    }

                    if (is_array($mData)) {
                        if (!empty($mData['version'])) $version = (string)$mData['version'];
                        if (!empty($mData['created_at'])) $createdAt = (string)$mData['created_at'];
                        if (!empty($mData['created_by'])) $createdBy = (string)$mData['created_by'];
                        if (!empty($mData['note'])) $note = (string)$mData['note'];
                        if (isset($mData['file_count'])) $fileCount = (int)$mData['file_count'];
                        if (isset($mData['images_count'])) $imagesCount = (int)$mData['images_count'];
                        if (isset($mData['tables_count'])) $tablesCount = (int)$mData['tables_count'];
                        if (isset($mData['rows_count'])) $rowsCount = (int)$mData['rows_count'];
                        if (isset($mData['has_sql'])) $hasSql = (bool)$mData['has_sql'];
                    }

                    $list[] = [
                        'filename' => $entry,
                        'format' => $isZip ? 'zip' : 'dir',
                        'version' => $version !== '' ? $version : 'desconhecida',
                        'size_bytes' => $sizeBytes,
                        'file_count' => $fileCount,
                        'images_count' => $imagesCount,
                        'tables_count' => $tablesCount,
                        'rows_count' => $rowsCount,
                        'has_sql' => $hasSql,
                        'mtime' => $mtime,
                        'created_at' => $createdAt,
                        'created_by' => $createdBy,
                        'note' => $note
                    ];
                }

                usort($list, function($a, $b) {
                    if ($a['mtime'] === $b['mtime']) {
                        return strcmp($b['filename'], $a['filename']);
                    }
                    return ($a['mtime'] > $b['mtime']) ? -1 : 1;
                });

                return $list;
            }
        }
        if (!function_exists('phplayer_prune_system_backups')) {
            function phplayer_prune_system_backups($maxKeep = 5) {
                $backupDir = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'backup');
                if ($backupDir === false || !is_dir($backupDir)) return 0;
                $all = phplayer_list_system_backups();
                if (count($all) <= $maxKeep) return 0;
                $toRemove = array_slice($all, $maxKeep);
                $pruned = 0;
                foreach ($toRemove as $old) {
                    $fname = (string)($old['filename'] ?? '');
                    if (!phplayer_is_valid_backup_name($fname)) continue;
                    $target = realpath($backupDir . DIRECTORY_SEPARATOR . $fname);
                    if ($target === false || !phplayer_path_is_within($target, $backupDir)) continue;
                    if (phplayer_delete_backup_tree($target)) {
                        $pruned++;
                    }
                }
                return $pruned;
            }
        }
        if (!function_exists('phplayer_collect_images_for_backup')) {
            function phplayer_collect_images_for_backup($imagesRoot, $relPrefix = '') {
                $results = [];
                if (!is_dir($imagesRoot)) return $results;
                $disallowed = phplayer_backup_disallowed_image_exts();
                $curDir = ($relPrefix === '') ? $imagesRoot : ($imagesRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPrefix));
                $entries = @scandir($curDir);
                if (!is_array($entries)) return $results;

                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..') continue;
                    if (strpos($entry, '.') === 0) continue;
                    $abs = $curDir . DIRECTORY_SEPARATOR . $entry;
                    if (is_link($abs)) continue;
                    $rel = ($relPrefix === '') ? $entry : ($relPrefix . '/' . $entry);
                    if (is_dir($abs)) {
                        $sub = phplayer_collect_images_for_backup($imagesRoot, $rel);
                        foreach ($sub as $sf) {
                            $results[] = $sf;
                        }
                    } elseif (is_file($abs) && is_readable($abs)) {
                        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                        if ($ext !== '' && in_array($ext, $disallowed, true)) continue;
                        $fsize = @filesize($abs);
                        if ($fsize === false || $fsize > 25 * 1024 * 1024) continue;
                        $results[] = ['abs' => $abs, 'rel' => 'images/' . $rel];
                    }
                }
                return $results;
            }
        }
        if (!function_exists('phplayer_validate_backup_image_relpath')) {
            function phplayer_validate_backup_image_relpath($rawRel) {
                $rel = str_replace('\\', '/', (string)$rawRel);
                $rel = ltrim($rel, '/');
                while (strpos($rel, './') === 0) {
                    $rel = substr($rel, 2);
                }
                if ($rel === '' || strpos($rel, "\0") !== false || preg_match('/^[A-Za-z]:/', $rel)) {
                    return false;
                }
                if (stripos($rel, 'images/') !== 0) {
                    return false;
                }
                $subRel = substr($rel, 7);
                if ($subRel === '' || substr($subRel, -1) === '/') {
                    return false;
                }
                $segments = explode('/', $subRel);
                foreach ($segments as $seg) {
                    if ($seg === '' || $seg === '.' || $seg === '..' || strpos($seg, '.') === 0) {
                        return false;
                    }
                }
                $baseName = end($segments);
                $ext = strtolower(pathinfo((string)$baseName, PATHINFO_EXTENSION));
                if ($ext !== '' && in_array($ext, phplayer_backup_disallowed_image_exts(), true)) {
                    return false;
                }
                return $subRel;
            }
        }
        if (!function_exists('phplayer_dump_sql_database_to_file')) {
            function phplayer_dump_sql_database_to_file($pdo, $destSqlPath) {
                if (!$pdo) {
                    return ['ok' => false, 'error' => 'Conexão com o banco de dados indisponível.', 'tables_count' => 0, 'rows_count' => 0];
                }
                $fp = @fopen($destSqlPath, 'wb');
                if (!$fp) {
                    return ['ok' => false, 'error' => 'Não foi possível criar arquivo temporário para o dump SQL.', 'tables_count' => 0, 'rows_count' => 0];
                }

                $tablesCount = 0;
                $rowsCount = 0;
                try {
                    fwrite($fp, "-- PHPlayer SQL Backup\n");
                    fwrite($fp, "-- Gerado em: " . date('Y-m-d H:i:s') . "\n\n");
                    fwrite($fp, "SET NAMES utf8mb4;\n");
                    fwrite($fp, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
                    fwrite($fp, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

                    $baseTables = [];
                    $views = [];
                    $stmtTables = $pdo->query("SHOW FULL TABLES");
                    if ($stmtTables) {
                        while ($rowT = $stmtTables->fetch(PDO::FETCH_NUM)) {
                            $tName = (string)($rowT[0] ?? '');
                            $tType = strtoupper((string)($rowT[1] ?? 'BASE TABLE'));
                            if ($tName === '') continue;
                            if ($tType === 'VIEW') {
                                $views[] = $tName;
                            } else {
                                $baseTables[] = $tName;
                            }
                        }
                    }

                    foreach ($baseTables as $tableName) {
                        $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
                        $stmtCreate = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
                        $createRow = $stmtCreate ? $stmtCreate->fetch(PDO::FETCH_NUM) : false;
                        if (!$createRow || empty($createRow[1])) continue;

                        $tablesCount++;
                        fwrite($fp, "-- Tabela: {$tableName}\n");
                        fwrite($fp, "DROP TABLE IF EXISTS {$quotedTable};\n");
                        fwrite($fp, $createRow[1] . ";\n\n");

                        $stmtData = $pdo->query("SELECT * FROM {$quotedTable}");
                        if ($stmtData) {
                            $colCount = $stmtData->columnCount();
                            $colNamesQuoted = [];
                            for ($c = 0; $c < $colCount; $c++) {
                                $meta = $stmtData->getColumnMeta($c);
                                $colN = (string)($meta['name'] ?? '');
                                $colNamesQuoted[] = '`' . str_replace('`', '``', $colN) . '`';
                            }
                            $insertPrefix = "INSERT INTO {$quotedTable} (" . implode(', ', $colNamesQuoted) . ") VALUES\n";

                            $batchValues = [];
                            $batchBytes = 0;
                            while ($rData = $stmtData->fetch(PDO::FETCH_NUM)) {
                                $vals = [];
                                foreach ($rData as $val) {
                                    if ($val === null) {
                                        $vals[] = 'NULL';
                                    } else {
                                        $vals[] = $pdo->quote((string)$val);
                                    }
                                }
                                $tuple = '(' . implode(', ', $vals) . ')';
                                $batchValues[] = $tuple;
                                $batchBytes += strlen($tuple);
                                $rowsCount++;

                                if (count($batchValues) >= 100 || $batchBytes >= 200000) {
                                    fwrite($fp, $insertPrefix . implode(",\n", $batchValues) . ";\n");
                                    $batchValues = [];
                                    $batchBytes = 0;
                                }
                            }
                            if (!empty($batchValues)) {
                                fwrite($fp, $insertPrefix . implode(",\n", $batchValues) . ";\n");
                            }
                            fwrite($fp, "\n");
                        }
                    }

                    foreach ($views as $viewName) {
                        $quotedView = '`' . str_replace('`', '``', $viewName) . '`';
                        $stmtCreateV = $pdo->query("SHOW CREATE VIEW {$quotedView}");
                        $createVRow = $stmtCreateV ? $stmtCreateV->fetch(PDO::FETCH_NUM) : false;
                        if ($createVRow && !empty($createVRow[1])) {
                            fwrite($fp, "DROP VIEW IF EXISTS {$quotedView};\n");
                            fwrite($fp, $createVRow[1] . ";\n\n");
                        }
                    }

                    fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
                    fclose($fp);
                    return ['ok' => true, 'tables_count' => $tablesCount, 'rows_count' => $rowsCount];
                } catch (Throwable $eDump) {
                    @fclose($fp);
                    @unlink($destSqlPath);
                    return ['ok' => false, 'error' => 'Erro ao exportar banco SQL: ' . $eDump->getMessage(), 'tables_count' => $tablesCount, 'rows_count' => $rowsCount];
                }
            }
        }
        if (!function_exists('phplayer_restore_sql_from_file')) {
            function phplayer_restore_sql_from_file($pdo, $sqlFilePath) {
                if (!$pdo || !is_file($sqlFilePath) || !is_readable($sqlFilePath)) {
                    return ['ok' => false, 'error' => 'Arquivo database.sql não encontrado no backup.', 'statements' => 0];
                }
                $fp = @fopen($sqlFilePath, 'rb');
                if (!$fp) {
                    return ['ok' => false, 'error' => 'Não foi possível ler database.sql.', 'statements' => 0];
                }

                $executed = 0;
                $buffer = '';
                $inSingle = false;
                $inDouble = false;
                $inBacktick = false;
                $inBlockComment = false;
                $escapeNext = false;

                try {
                    $pdo->exec("SET NAMES utf8mb4");
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

                    while (!feof($fp)) {
                        $line = fgets($fp);
                        if ($line === false) break;

                        // Remover UTF-8 BOM na primeira linha
                        if ($executed === 0 && $buffer === '' && substr($line, 0, 3) === "\xEF\xBB\xBF") {
                            $line = substr($line, 3);
                        }

                        $len = strlen($line);
                        $i = 0;
                        while ($i < $len) {
                            $ch = $line[$i];
                            $next = ($i + 1 < $len) ? $line[$i + 1] : '';

                            if ($inBlockComment) {
                                if ($ch === '*' && $next === '/') {
                                    $inBlockComment = false;
                                    $i += 2;
                                    continue;
                                }
                                $i++;
                                continue;
                            }

                            if ($inSingle) {
                                $buffer .= $ch;
                                if ($escapeNext) {
                                    $escapeNext = false;
                                } elseif ($ch === '\\') {
                                    $escapeNext = true;
                                } elseif ($ch === "'") {
                                    if ($next === "'") {
                                        $buffer .= $next;
                                        $i += 2;
                                        continue;
                                    }
                                    $inSingle = false;
                                }
                                $i++;
                                continue;
                            }

                            if ($inDouble) {
                                $buffer .= $ch;
                                if ($escapeNext) {
                                    $escapeNext = false;
                                } elseif ($ch === '\\') {
                                    $escapeNext = true;
                                } elseif ($ch === '"') {
                                    $inDouble = false;
                                }
                                $i++;
                                continue;
                            }

                            if ($inBacktick) {
                                $buffer .= $ch;
                                if ($ch === '`') {
                                    $inBacktick = false;
                                }
                                $i++;
                                continue;
                            }

                            // Comentários fora de strings
                            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($line[$i + 2]))) {
                                break;
                            }
                            if ($ch === '#') {
                                break;
                            }
                            if ($ch === '/' && $next === '*') {
                                $after = ($i + 2 < $len) ? $line[$i + 2] : '';
                                if ($after !== '!') {
                                    $inBlockComment = true;
                                    $i += 2;
                                    continue;
                                }
                            }

                            if ($ch === "'") {
                                $inSingle = true;
                                $buffer .= $ch;
                                $i++;
                                continue;
                            }
                            if ($ch === '"') {
                                $inDouble = true;
                                $buffer .= $ch;
                                $i++;
                                continue;
                            }
                            if ($ch === '`') {
                                $inBacktick = true;
                                $buffer .= $ch;
                                $i++;
                                continue;
                            }

                            if ($ch === ';') {
                                $stmtSql = trim($buffer);
                                $buffer = '';
                                if ($stmtSql !== '') {
                                    $pdo->exec($stmtSql);
                                    $executed++;
                                }
                                $i++;
                                continue;
                            }

                            $buffer .= $ch;
                            $i++;
                        }
                    }

                    $rem = trim($buffer);
                    if ($rem !== '') {
                        $pdo->exec($rem);
                        $executed++;
                    }

                    fclose($fp);
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                    return ['ok' => true, 'statements' => $executed];
                } catch (Throwable $eImp) {
                    @fclose($fp);
                    try { $pdo->exec("SET FOREIGN_KEY_CHECKS = 1"); } catch (Throwable $eFk) {}
                    return ['ok' => false, 'error' => 'Erro ao restaurar banco SQL: ' . $eImp->getMessage(), 'statements' => $executed];
                }
            }
        }

        $MAX_SYSTEM_BACKUPS = 5;

        if ($route === 'system_backups_list') {
            $backupsList = phplayer_list_system_backups();
            echo json_encode([
                'success' => true,
                'backup_dir' => 'backup/',
                'max_backups' => $MAX_SYSTEM_BACKUPS,
                'zip_supported' => class_exists('ZipArchive'),
                'backups' => $backupsList
            ]);
            exit;
        }

        if ($route === 'system_backup_download') {
            $reqFilename = trim((string)($_GET['filename'] ?? ''));
            if (!phplayer_is_valid_backup_name($reqFilename) || substr(strtolower($reqFilename), -4) !== '.zip') {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Arquivo de backup inválido para download.']));
            }
            $backupDirReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'backup');
            if ($backupDirReal === false || !is_dir($backupDirReal)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Pasta backup/ não encontrada.']));
            }
            $rawTarget = $backupDirReal . DIRECTORY_SEPARATOR . $reqFilename;
            $targetReal = realpath($rawTarget);
            if ($targetReal === false || is_link($rawTarget) || !is_file($targetReal) || !phplayer_path_is_within($targetReal, $backupDirReal)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Backup não encontrado na pasta backup/.']));
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_write_close();
            }
            while (ob_get_level()) {
                @ob_end_clean();
            }
            $fSize = @filesize($targetReal);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($reqFilename) . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            if ($fSize !== false) {
                header('Content-Length: ' . $fSize);
            }
            readfile($targetReal);
            exit;
        }

        if ($route === 'system_backup_create') {
            if ($method !== 'POST') {
                http_response_code(405);
                exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
            }
            @set_time_limit(300);
            $backupDir = phplayer_get_backup_dir(true);
            if ($backupDir === false || !@is_writable($backupDir)) {
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => 'Não foi possível criar ou gravar na pasta backup/. Verifique as permissões do servidor.']));
            }

            $curVer = '1.0.0';
            if (file_exists(__DIR__ . '/version.php')) {
                $vc = @file_get_contents(__DIR__ . '/version.php');
                if ($vc && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $vc, $vm)) {
                    $curVer = trim($vm[1]);
                }
            }
            $verSafe = preg_replace('/[^0-9A-Za-z._-]/', '', $curVer);
            if ($verSafe === '') $verSafe = '1.0.0';

            $stamp = date('Ymd_His');
            $baseName = "phplayer_backup_{$stamp}_v{$verSafe}";
            $useZip = class_exists('ZipArchive');
            $extSuffix = $useZip ? '.zip' : '';
            $finalName = $baseName . $extSuffix;
            $finalPath = $backupDir . DIRECTORY_SEPARATOR . $finalName;
            if (file_exists($finalPath)) {
                sleep(1);
                $stamp = date('Ymd_His');
                $baseName = "phplayer_backup_{$stamp}_v{$verSafe}";
                $finalName = $baseName . $extSuffix;
                $finalPath = $backupDir . DIRECTORY_SEPARATOR . $finalName;
            }

            // 1. Gerar dump completo do banco de dados SQL
            $tempSqlPath = $backupDir . DIRECTORY_SEPARATOR . '.tmp_dump_' . bin2hex(random_bytes(6)) . '.sql';
            $sqlDump = phplayer_dump_sql_database_to_file($pdo, $tempSqlPath);
            if (empty($sqlDump['ok'])) {
                @unlink($tempSqlPath);
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => (string)($sqlDump['error'] ?? 'Falha ao exportar banco SQL.')]));
            }

            // 2. Coletar somente os arquivos da pasta /images/*
            $imagesDir = phplayer_get_images_dir_for_backup();
            $imageFiles = phplayer_collect_images_for_backup($imagesDir);

            $adminActor = trim((string)($_GET['admin_username'] ?? ($_SESSION['username'] ?? 'admin')));
            $noteRaw = trim((string)($input['note'] ?? 'Backup (/images + SQL)'));
            $noteClean = mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $noteRaw), 0, 120, 'UTF-8');
            if ($noteClean === '') $noteClean = 'Backup (/images + SQL)';

            $manifest = [
                'type' => 'images_and_sql',
                'version' => $curVer,
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $adminActor,
                'note' => $noteClean,
                'has_sql' => true,
                'tables_count' => (int)$sqlDump['tables_count'],
                'rows_count' => (int)$sqlDump['rows_count'],
                'images_count' => count($imageFiles),
                'file_count' => count($imageFiles) + 1,
                'php_version' => PHP_VERSION
            ];
            $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            $addedImages = 0;
            if ($useZip) {
                $zip = new ZipArchive();
                if ($zip->open($finalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    @unlink($tempSqlPath);
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Falha ao criar arquivo .zip na pasta backup/.']));
                }
                $zip->addFromString('backup_manifest.json', (string)$manifestJson);
                $zip->addFile($tempSqlPath, 'database.sql');
                foreach ($imageFiles as $imgF) {
                    if ($zip->addFile($imgF['abs'], $imgF['rel'])) {
                        $addedImages++;
                    }
                }
                $closed = $zip->close();
                @unlink($tempSqlPath);
                if (!$closed || !is_file($finalPath) || @filesize($finalPath) < 50) {
                    @unlink($finalPath);
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Erro ao finalizar o arquivo de backup (.zip).']));
                }
            } else {
                if (!@mkdir($finalPath, 0755, true)) {
                    @unlink($tempSqlPath);
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Falha ao criar pasta de backup em backup/.']));
                }
                @file_put_contents($finalPath . DIRECTORY_SEPARATOR . 'backup_manifest.json', (string)$manifestJson);
                @rename($tempSqlPath, $finalPath . DIRECTORY_SEPARATOR . 'database.sql');
                foreach ($imageFiles as $imgF) {
                    $dest = $finalPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imgF['rel']);
                    $destDir = dirname($dest);
                    if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
                    if (@copy($imgF['abs'], $dest)) {
                        $addedImages++;
                    }
                }
            }

            $prunedCount = phplayer_prune_system_backups($MAX_SYSTEM_BACKUPS);
            $updatedList = phplayer_list_system_backups();

            echo json_encode([
                'success' => true,
                'filename' => $finalName,
                'version' => $curVer,
                'images_count' => $addedImages,
                'tables_count' => (int)$sqlDump['tables_count'],
                'rows_count' => (int)$sqlDump['rows_count'],
                'file_count' => $addedImages + 1,
                'pruned_count' => $prunedCount,
                'max_backups' => $MAX_SYSTEM_BACKUPS,
                'backups' => $updatedList
            ]);
            exit;
        }

        if ($route === 'system_backup_restore') {
            if ($method !== 'POST') {
                http_response_code(405);
                exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
            }
            @set_time_limit(300);
            $reqFilename = trim((string)($input['filename'] ?? ''));
            if (!phplayer_is_valid_backup_name($reqFilename)) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Nome de arquivo de backup inválido.']));
            }

            $backupDirReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'backup');
            if ($backupDirReal === false || !is_dir($backupDirReal)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Pasta backup/ não encontrada.']));
            }
            $rawTarget = $backupDirReal . DIRECTORY_SEPARATOR . $reqFilename;
            $targetReal = realpath($rawTarget);
            if ($targetReal === false || !phplayer_path_is_within($targetReal, $backupDirReal) || is_link($rawTarget)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Backup não encontrado na pasta backup/.']));
            }

            $imagesDir = phplayer_get_images_dir_for_backup();
            if (!is_dir($imagesDir)) {
                @mkdir($imagesDir, 0755, true);
            }
            $imagesDirReal = realpath($imagesDir);
            if ($imagesDirReal === false || !is_dir($imagesDirReal)) {
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => 'Pasta images/ inacessível para restauração.']));
            }

            $restoredImages = 0;
            $restoredStatements = 0;
            $hasSql = false;
            $tempRestoreSql = null;

            if (is_file($targetReal) && substr(strtolower($reqFilename), -4) === '.zip') {
                if (!class_exists('ZipArchive')) {
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Extensão PHP ZipArchive não está habilitada para restaurar arquivo .zip.']));
                }
                $zip = new ZipArchive();
                if ($zip->open($targetReal) !== true) {
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Não foi possível abrir o arquivo de backup (.zip).']));
                }

                // 1. Extrair database.sql para arquivo temporário (se existir)
                if ($zip->locateName('database.sql') !== false) {
                    $sqlStream = $zip->getStream('database.sql');
                    if ($sqlStream) {
                        $tempRestoreSql = $backupDirReal . DIRECTORY_SEPARATOR . '.tmp_restore_' . bin2hex(random_bytes(6)) . '.sql';
                        $outSql = @fopen($tempRestoreSql, 'wb');
                        if ($outSql) {
                            @stream_copy_to_stream($sqlStream, $outSql);
                            @fclose($outSql);
                            $hasSql = true;
                        }
                        @fclose($sqlStream);
                    }
                }

                // 2. Restaurar somente arquivos de /images/*
                for ($zi = 0; $zi < $zip->numFiles; $zi++) {
                    $entryName = $zip->getNameIndex($zi);
                    if (!is_string($entryName) || substr($entryName, -1) === '/') continue;
                    $safeImgSub = phplayer_validate_backup_image_relpath($entryName);
                    if ($safeImgSub === false) continue;

                    $destFile = $imagesDirReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safeImgSub);
                    $destDir = dirname($destFile);
                    if (!is_dir($destDir)) {
                        @mkdir($destDir, 0755, true);
                    }
                    $destDirReal = realpath($destDir);
                    if ($destDirReal === false || !phplayer_path_is_within($destDirReal, $imagesDirReal)) {
                        continue;
                    }
                    if (@is_link($destFile)) continue;

                    $stream = $zip->getStream($entryName);
                    if (!$stream) continue;
                    $outFp = @fopen($destFile, 'wb');
                    if ($outFp) {
                        @stream_copy_to_stream($stream, $outFp);
                        @fclose($outFp);
                        $restoredImages++;
                    }
                    @fclose($stream);
                }
                $zip->close();
            } elseif (is_dir($targetReal)) {
                $folderSql = $targetReal . DIRECTORY_SEPARATOR . 'database.sql';
                if (is_file($folderSql) && !is_link($folderSql)) {
                    $tempRestoreSql = $folderSql;
                    $hasSql = true;
                }
                $folderImages = $targetReal . DIRECTORY_SEPARATOR . 'images';
                if (is_dir($folderImages) && !is_link($folderImages)) {
                    $restoreImgDirFn = function($srcDir, $relPrefix = '') use (&$restoreImgDirFn, $imagesDirReal, &$restoredImages) {
                        $entries = @scandir($srcDir);
                        if (!is_array($entries)) return;
                        foreach ($entries as $entry) {
                            if ($entry === '.' || $entry === '..') continue;
                            $srcPath = $srcDir . DIRECTORY_SEPARATOR . $entry;
                            if (is_link($srcPath)) continue;
                            $rel = ($relPrefix === '') ? $entry : ($relPrefix . '/' . $entry);
                            if (is_dir($srcPath)) {
                                $restoreImgDirFn($srcPath, $rel);
                            } elseif (is_file($srcPath)) {
                                $safeImgSub = phplayer_validate_backup_image_relpath('images/' . $rel);
                                if ($safeImgSub === false) continue;
                                $destFile = $imagesDirReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safeImgSub);
                                $destDir = dirname($destFile);
                                if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
                                $destDirReal = realpath($destDir);
                                if ($destDirReal === false || !phplayer_path_is_within($destDirReal, $imagesDirReal)) continue;
                                if (@is_link($destFile)) continue;
                                if (@copy($srcPath, $destFile)) {
                                    $restoredImages++;
                                }
                            }
                        }
                    };
                    $restoreImgDirFn($folderImages, '');
                }
            } else {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Formato de backup não suportado.']));
            }

            // 3. Importar database.sql no banco de dados
            if ($hasSql && $tempRestoreSql !== null) {
                $sqlRes = phplayer_restore_sql_from_file($pdo, $tempRestoreSql);
                if (is_file($targetReal)) {
                    @unlink($tempRestoreSql);
                }
                if (empty($sqlRes['ok'])) {
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => (string)($sqlRes['error'] ?? 'Erro ao restaurar banco SQL.')]));
                }
                $restoredStatements = (int)($sqlRes['statements'] ?? 0);
            } elseif (!$hasSql && $restoredImages === 0) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Este backup não contém database.sql nem arquivos de /images/ para restaurar.']));
            }

            echo json_encode([
                'success' => true,
                'filename' => $reqFilename,
                'restored_images' => $restoredImages,
                'restored_statements' => $restoredStatements,
                'has_sql' => $hasSql
            ]);
            exit;
        }

        if ($route === 'system_backup_delete') {
            if ($method !== 'POST') {
                http_response_code(405);
                exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
            }
            $reqFilename = trim((string)($input['filename'] ?? ''));
            if (!phplayer_is_valid_backup_name($reqFilename)) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Nome de backup inválido.']));
            }
            $backupDirReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'backup');
            if ($backupDirReal === false || !is_dir($backupDirReal)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Pasta backup/ não encontrada.']));
            }
            $targetReal = realpath($backupDirReal . DIRECTORY_SEPARATOR . $reqFilename);
            if ($targetReal === false || !phplayer_path_is_within($targetReal, $backupDirReal)) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Backup não encontrado.']));
            }
            if (!phplayer_delete_backup_tree($targetReal)) {
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => 'Não foi possível excluir o backup selecionado.']));
            }
            echo json_encode([
                'success' => true,
                'deleted' => $reqFilename,
                'max_backups' => $MAX_SYSTEM_BACKUPS,
                'backups' => phplayer_list_system_backups()
            ]);
            exit;
        }
        exit;

    case 'proxy_radio':
        $url = trim($_GET['url'] ?? '');
        $stationName = trim($_GET['name'] ?? '');
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL) || (stripos($url, 'http://') !== 0 && stripos($url, 'https://') !== 0)) {
            http_response_code(400);
            exit("URL inválida");
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        // Resolver links de playlists (.m3u, .pls, .asx) e links do radios.com.br
        $url = resolve_radio_stream_url($url, $stationName);

        while (ob_get_level()) {
            @ob_end_clean();
        }

        @ini_set('zlib.output_compression', 'Off');
        @ini_set('output_buffering', 'Off');
        @ini_set('implicit_flush', 1);
        @ob_implicit_flush(true);
        @set_time_limit(0);
        @ini_set('max_execution_time', 0);

        header("Access-Control-Allow-Origin: *");
        header("Cache-Control: no-cache, no-store, must-revalidate");
        header("Pragma: no-cache");
        header("X-Accel-Buffering: no");
        header("Connection: close");

        if (function_exists('curl_init')) {
            $headersSent = false;
            $detectedContentType = 'audio/mpeg';

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 0);
            curl_setopt($ch, CURLOPT_HTTP200ALIASES, ['ICY 200 OK', 'ICY 400 Server Full']);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: */*',
                'Icy-MetaData: 0'
            ]);
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($ch, $headerLine) use (&$detectedContentType) {
                $len = strlen($headerLine);
                if (stripos($headerLine, 'content-type:') === 0) {
                    $ctVal = trim(substr($headerLine, 13));
                    if (stripos($ctVal, 'audio/') !== false || stripos($ctVal, 'application/ogg') !== false || stripos($ctVal, 'video/mp2t') !== false) {
                        $detectedContentType = $ctVal;
                    }
                }
                return $len;
            });
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $data) use (&$headersSent, &$detectedContentType) {
                if (connection_aborted()) {
                    return 0;
                }
                $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
                // Ignorar corpos HTML/texto de redirecionamentos (301/302/307/308) para não corromper o cabeçalho do áudio
                if ($httpCode >= 300 && $httpCode < 400) {
                    return strlen($data);
                }
                if ($httpCode >= 400) {
                    return 0;
                }
                if (!$headersSent) {
                    $headersSent = true;
                    header("Content-Type: " . $detectedContentType);
                }
                echo $data;
                @flush();
                return strlen($data);
            });
            @curl_exec($ch);
            @curl_close($ch);
            exit;
        }

        header("Content-Type: audio/mpeg");
        $opts = [
            "http" => [
                "method" => "GET",
                "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\nAccept: */*\r\nIcy-MetaData: 0\r\n",
                "timeout" => 15,
                "follow_location" => 1
            ],
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false
            ]
        ];
        
        $context = stream_context_create($opts);
        $fp = @fopen($url, 'rb', false, $context);
        if (!$fp) {
            http_response_code(502);
            exit("Falha ao abrir stream de rádio");
        }

        while (!feof($fp) && !connection_aborted()) {
            $buffer = fread($fp, 8192);
            if ($buffer === false) {
                break;
            }
            echo $buffer;
            flush();
        }
        fclose($fp);
        exit;

    case 'login':
        $loginData = $input;
        if (empty($loginData) && !empty($_POST)) {
            $loginData = $_POST;
        }
        $username = trim((string)($loginData['username'] ?? ''));
        $rawPassword = (string)($loginData['password'] ?? '');
        $trimmedPassword = trim($rawPassword);
        if ($username === '' || ($rawPassword === '' && $trimmedPassword === '')) {
            http_response_code(401);
            echo json_encode(['error' => 'Usuário ou senha incorretos']);
            break;
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        $passwordOk = $user && (
            password_verify($rawPassword, $user['password']) ||
            ($trimmedPassword !== $rawPassword && password_verify($trimmedPassword, $user['password']))
        );
        if ($passwordOk) {
            echo json_encode([
                'success' => true,
                'username' => $user['username'],
                'role' => $user['role'],
                'theme' => $user['theme'] ?? 'default',
                'sidebarBg' => $user['sidebarBg'] ?? '',
                'footerBg' => $user['footerBg'] ?? '',
                'topBg' => $user['topBg'] ?? ''
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Usuário ou senha incorretos']);
        }
        break;

    case 'users':
        $requestUser = $_SERVER['HTTP_X_USERNAME'] ?? $_GET['admin_username'] ?? '';
        if ($method === 'GET' || $method === 'POST' || $method === 'DELETE') {
            if (!is_admin_user($pdo)) {
                http_response_code(403);
                exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
            }
        }

        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT id, username, role, theme, sidebarBg, footerBg, topBg, can_download, dashboardLimit FROM users ORDER BY username ASC");
            echo json_encode($stmt->fetchAll());
        } elseif ($method === 'POST') {
            $username = trim($input['username'] ?? '');
            $password = trim($input['password'] ?? '');
            $role = trim($input['role'] ?? 'ouvinte');
            $theme = trim($input['theme'] ?? 'default');
            if (empty($username) || empty($password)) {
                http_response_code(400);
                exit(json_encode(['error' => 'Nome e senha vazios']));
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, theme) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hash, $role, $theme]);
            echo json_encode(['success' => true]);
        } elseif ($method === 'PUT') {
            $username = trim($_GET['username'] ?? '');
            $password = trim($input['password'] ?? '');
            $role = trim($input['role'] ?? '');
            $theme = trim($input['theme'] ?? '');

            // Verificação de autorização para edição de perfis
            $isEditingSelf = (strtolower($username) === strtolower($requestUser));
            $isAdmin = is_admin_user($pdo);

            if (!$isEditingSelf && !$isAdmin) {
                http_response_code(403);
                exit(json_encode(['error' => 'Acesso negado: Você não pode editar dados de outro usuário.', 'success' => false]));
            }

            if (!empty($role) && !$isAdmin) {
                http_response_code(403);
                exit(json_encode(['error' => 'Acesso negado: Apenas administradores podem modificar cargos de usuários.', 'success' => false]));
            }

            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE username = ?")->execute([$hash, $username]);
            }
            if ($role) {
                $pdo->prepare("UPDATE users SET role = ? WHERE username = ?")->execute([$role, $username]);
            }
            if ($theme) {
                $pdo->prepare("UPDATE users SET theme = ? WHERE username = ?")->execute([$theme, $username]);
            }
            if (isset($input['can_download']) && $isAdmin) {
                $can_download = $input['can_download'] ? 1 : 0;
                $pdo->prepare("UPDATE users SET can_download = ? WHERE username = ?")->execute([$can_download, $username]);
            }
            if (isset($input['dashboardLimit'])) {
                $limit = (int)$input['dashboardLimit'];
                $pdo->prepare("UPDATE users SET dashboardLimit = ? WHERE username = ?")->execute([$limit, $username]);
            }
            if (isset($input['sidebarBg'])) {
                $sidebarBg = trim($input['sidebarBg']);
                $pdo->prepare("UPDATE users SET sidebarBg = ?, footerBg = ?, topBg = ? WHERE username = ?")->execute([$sidebarBg, $sidebarBg, $sidebarBg, $username]);
            }
            echo json_encode(['success' => true]);
        } elseif ($method === 'DELETE') {
            $username = trim($_GET['username'] ?? '');
            if ($username === 'admin') {
                http_response_code(400);
                exit(json_encode(['error' => 'O administrador master não pode ser excluído']));
            }
            $pdo->prepare("DELETE FROM users WHERE username = ?")->execute([$username]);
            echo json_encode(['success' => true]);
        }
        break;

    case 'favorites':
        $username = trim($_GET['username'] ?? '');
        $stmt = $pdo->prepare("SELECT song_id FROM favorites WHERE username = ?");
        $stmt->execute([$username]);
        echo json_encode(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
        break;

    case 'favorites_toggle':
        $username = trim($input['username'] ?? '');
        $trackId = intval($input['trackId'] ?? 0);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE username = ? AND song_id = ?");
        $stmt->execute([$username, $trackId]);
        if ($stmt->fetchColumn() > 0) {
            $pdo->prepare("DELETE FROM favorites WHERE username = ? AND song_id = ?")->execute([$username, $trackId]);
        } else {
            $pdo->prepare("INSERT INTO favorites (username, song_id) VALUES (?, ?)")->execute([$username, $trackId]);
        }
        $stmt = $pdo->prepare("SELECT song_id FROM favorites WHERE username = ?");
        $stmt->execute([$username]);
        echo json_encode(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
        break;

    case 'scan_log':
        $logType = strtolower(trim((string)($_GET['type'] ?? $input['type'] ?? 'music')));
        $logMeta = phplayer_get_media_log_meta($logType);
        $logFile = $logMeta['file'];

        if ($method === 'DELETE') {
            phplayer_write_media_log(
                $logMeta['key'],
                '',
                true,
                '=== LOG DE ' . mb_strtoupper($logMeta['label'], 'UTF-8') . ' REINICIADO PELO ADMINISTRADOR ==='
            );
            echo json_encode([
                'success' => true,
                'type' => $logMeta['key'],
                'label' => $logMeta['label'],
                'message' => 'Log de ' . $logMeta['label'] . ' limpo com sucesso.'
            ]);
            break;
        }

        // Download direto do arquivo .log (somente arquivos da allowlist fixa de mídia)
        if (!empty($_GET['download'])) {
            $dlContent = (file_exists($logFile)) ? (string)@file_get_contents($logFile) : '';
            if ($dlContent === '') {
                $dlContent = "Nenhum log gerado ainda para a pasta " . $logMeta['label'] . ".\n";
            }
            if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
            while (ob_get_level()) { @ob_end_clean(); }
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $logMeta['file_name'] . '"');
            header('Content-Length: ' . strlen($dlContent));
            echo $dlContent;
            exit;
        }

        $content = '';
        if (file_exists($logFile)) {
            $content = (string)@file_get_contents($logFile);
        }
        if (trim($content) === '') {
            $content = "Nenhum log de varredura gerado ainda para a pasta " . $logMeta['label'] . ".\nClique em \"Escanear\" na pasta correspondente para gerar o relatório completo.";
        }

        $logsStatus = [];
        foreach (['music', 'shows', 'clips'] as $kType) {
            $m = phplayer_get_media_log_meta($kType);
            $existsLog = file_exists($m['file']);
            $logsStatus[$kType] = [
                'exists' => $existsLog,
                'file_name' => $m['file_name'],
                'label' => $m['label'],
                'size' => $existsLog ? (int)@filesize($m['file']) : 0,
                'last_modified' => $existsLog ? date('Y-m-d H:i:s', @filemtime($m['file'])) : null
            ];
        }

        echo json_encode([
            'success' => true,
            'type' => $logMeta['key'],
            'label' => $logMeta['label'],
            'file_name' => $logMeta['file_name'],
            'content' => $content,
            'size' => file_exists($logFile) ? (int)@filesize($logFile) : 0,
            'last_modified' => file_exists($logFile) ? date('Y-m-d H:i:s', @filemtime($logFile)) : null,
            'logs_status' => $logsStatus
        ]);
        break;

    case 'repair_db':
        try {
            $tables = get_songs_tables($pdo);
            foreach ($tables as $t) {
                // Remove NULL characters (CHAR(0))
                $pdo->query("UPDATE `" . $t . "` SET title = REPLACE(title, CHAR(0), '') WHERE title LIKE '%\0%'");
                $pdo->query("UPDATE `" . $t . "` SET genre = REPLACE(genre, CHAR(0), '') WHERE genre LIKE '%\0%'");
                $pdo->query("UPDATE `" . $t . "` SET artist = REPLACE(artist, CHAR(0), '') WHERE artist LIKE '%\0%'");
                $pdo->query("UPDATE `" . $t . "` SET album = REPLACE(album, CHAR(0), '') WHERE album LIKE '%\0%'");

                // Remove interrogaçoes
                $pdo->query("UPDATE `" . $t . "` SET title = REPLACE(title, '?', '') WHERE title LIKE '%?%'");
                $pdo->query("UPDATE `" . $t . "` SET genre = REPLACE(genre, '?', '') WHERE genre LIKE '%?%'");
                $pdo->query("UPDATE `" . $t . "` SET artist = REPLACE(artist, '?', '') WHERE artist LIKE '%?%'");
                $pdo->query("UPDATE `" . $t . "` SET album = REPLACE(album, '?', '') WHERE album LIKE '%?%'");
                
                // Corrige generos em branco
                $pdo->query("UPDATE `" . $t . "` SET genre = 'Desconhecido' WHERE genre IS NULL OR TRIM(genre) = ''");

                // Limpa 'no_cover' das URLs de capa
                $pdo->query("UPDATE `" . $t . "` SET cover_url = REPLACE(cover_url, 'no_cover', '')");
            }

            // Recuperar artistas não identificados usando o nome da pasta /music/ARTISTA/ALBUM
            $recoveredArtists = phplayer_fix_unknown_artists_from_folders($pdo);
            $extraMsg = $recoveredArtists > 0
                ? " {$recoveredArtists} faixa(s) com artista não identificado foram atualizadas com o nome da pasta em /music/ARTISTA/ALBUM."
                : "";

            echo json_encode([
                'status' => 'ok',
                'artists_recovered' => $recoveredArtists,
                'message' => 'Reparação realizada com sucesso! Limpeza concluída de caracteres nulos e falhas de encoding.' . $extraMsg
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao realizar a reparação: ' . $e->getMessage()]);
        }
        break;

    case 'verify_album_covers':
        if ($method !== 'POST' && $method !== 'GET') {
            http_response_code(405);
            exit(json_encode(['error' => 'Método não permitido.']));
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        @set_time_limit(0);

        try {
            $tables = get_songs_tables($pdo);
            $mediaCfgCheck = phplayer_get_media_dirs_config($pdo);
            $musicRootCheck = !empty($mediaCfgCheck['music_dir']) ? phplayer_resolve_dir_path($mediaCfgCheck['music_dir']) : (__DIR__ . '/music');
            $imagesRoot = defined('IMAGES_DIR') ? rtrim(IMAGES_DIR, '/\\') : (__DIR__ . '/images');

            $totalSongsChecked = 0;
            $uniqueCoversChecked = 0;
            $validLocalCount = 0;
            $missingLocalCount = 0;
            $externalUrlsCount = 0;
            $clearedSongsCount = 0;
            $clearedAlbumsMap = [];
            $missingItems = [];
            $coverExistsCache = [];

            $checkLocalCoverExists = function($rawUrl) use (&$coverExistsCache, $imagesRoot, $musicRootCheck) {
                if (array_key_exists($rawUrl, $coverExistsCache)) {
                    return $coverExistsCache[$rawUrl];
                }
                $trimmed = trim((string)$rawUrl);
                if ($trimmed === '' || strtolower($trimmed) === 'no_cover' || strtolower($trimmed) === 'no_photo') {
                    return $coverExistsCache[$rawUrl] = ['type' => 'missing', 'reason' => 'placeholder'];
                }
                if (stripos($trimmed, 'data:image/') === 0) {
                    return $coverExistsCache[$rawUrl] = ['type' => 'external'];
                }
                if (stripos($trimmed, 'http://') === 0 || stripos($trimmed, 'https://') === 0) {
                    return $coverExistsCache[$rawUrl] = ['type' => 'external'];
                }

                $clean = preg_replace('/[?#].*$/', '', $trimmed);
                $clean = str_replace('\\', '/', $clean);
                $rel = ltrim($clean, '/');
                if (strpos($rel, './') === 0) {
                    $rel = substr($rel, 2);
                }
                $relDecoded = rawurldecode($rel);

                $candidates = [];
                if ($rel !== '') {
                    $candidates[] = __DIR__ . '/' . $rel;
                    if ($relDecoded !== $rel) {
                        $candidates[] = __DIR__ . '/' . $relDecoded;
                    }
                    if (stripos($rel, 'images/') === 0) {
                        $sub = substr($rel, 7);
                        $candidates[] = $imagesRoot . '/' . $sub;
                        if ($relDecoded !== $rel) {
                            $candidates[] = $imagesRoot . '/' . substr($relDecoded, 7);
                        }
                    } else {
                        $candidates[] = $imagesRoot . '/' . $rel;
                        if ($musicRootCheck) {
                            $candidates[] = rtrim($musicRootCheck, '/\\') . '/' . $rel;
                            if ($relDecoded !== $rel) {
                                $candidates[] = rtrim($musicRootCheck, '/\\') . '/' . $relDecoded;
                            }
                        }
                    }
                }
                if ($clean !== '' && (strpos($clean, '/') === 0 || preg_match('/^[A-Za-z]:\//', $clean))) {
                    $candidates[] = $clean;
                }

                foreach ($candidates as $cand) {
                    if ($cand !== '' && @is_file($cand) && @filesize($cand) > 0) {
                        return $coverExistsCache[$rawUrl] = ['type' => 'valid', 'path' => $cand];
                    }
                }
                return $coverExistsCache[$rawUrl] = ['type' => 'missing', 'reason' => 'not_found'];
            };

            $seenUrls = [];
            foreach ($tables as $t) {
                $stmt = $pdo->query("SELECT cover_url, artist, album, COUNT(*) AS cnt FROM `" . $t . "` WHERE cover_url IS NOT NULL AND TRIM(cover_url) != '' GROUP BY cover_url, artist, album");
                if (!$stmt) continue;
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmtClear = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = NULL WHERE cover_url = ?");
                $clearedInThisTable = [];

                foreach ($rows as $row) {
                    $rawCover = (string)($row['cover_url'] ?? '');
                    $cnt = (int)($row['cnt'] ?? 0);
                    $totalSongsChecked += $cnt;

                    $status = $checkLocalCoverExists($rawCover);
                    if ($status['type'] === 'external') {
                        if (!isset($seenUrls[$rawCover])) {
                            $seenUrls[$rawCover] = 'external';
                            $externalUrlsCount++;
                        }
                        continue;
                    }

                    if (!isset($seenUrls[$rawCover])) {
                        $seenUrls[$rawCover] = $status['type'];
                        $uniqueCoversChecked++;
                        if ($status['type'] === 'valid') {
                            $validLocalCount++;
                        } else {
                            $missingLocalCount++;
                        }
                    }

                    if ($status['type'] === 'missing') {
                        if (!isset($clearedInThisTable[$rawCover])) {
                            $stmtClear->execute([$rawCover]);
                            $clearedSongsCount += $stmtClear->rowCount();
                            $clearedInThisTable[$rawCover] = true;
                        }
                        $artName = trim((string)($row['artist'] ?? ''));
                        $albName = trim((string)($row['album'] ?? ''));
                        $albKey = mb_strtolower($artName . '||' . $albName, 'UTF-8');
                        $clearedAlbumsMap[$albKey] = true;

                        if (count($missingItems) < 120) {
                            $missingItems[] = [
                                'artist' => $artName ?: 'Desconhecido',
                                'album' => $albName ?: 'Single',
                                'cover_url' => $rawCover,
                                'tracks' => $cnt,
                                'table' => $t
                            ];
                        }
                    }
                }
            }

            $clearedAlbumsCount = count($clearedAlbumsMap);
            $msg = $clearedSongsCount > 0
                ? "Verificação concluída! {$missingLocalCount} capa(s) ausente(s) no diretório foram removidas do banco ({$clearedSongsCount} música(s) em {$clearedAlbumsCount} álbum(ns) liberada(s) para baixar novamente)."
                : "Verificação concluída! Todas as {$validLocalCount} capa(s) local(is) registradas no banco existem no diretório.";

            echo json_encode([
                'success' => true,
                'status' => 'ok',
                'total_songs_checked' => $totalSongsChecked,
                'unique_local_checked' => $uniqueCoversChecked,
                'valid_files' => $validLocalCount,
                'missing_files' => $missingLocalCount,
                'external_urls' => $externalUrlsCount,
                'cleared_songs' => $clearedSongsCount,
                'cleared_albums' => $clearedAlbumsCount,
                'missing_items' => $missingItems,
                'message' => $msg
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'status' => 'error',
                'error' => 'Erro ao verificar capas de álbuns: ' . $e->getMessage(),
                'message' => 'Erro ao verificar capas de álbuns: ' . $e->getMessage()
            ]);
        }
        break;

    case 'register_play':
        $id = intval($input['id'] ?? $_GET['id'] ?? 0);
        if ($id > 0) {
            $table = get_song_table_by_id($pdo, $id);
            $stmt = $pdo->prepare("UPDATE `" . $table . "` SET play_count = play_count + 1, last_played = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'id' => $id]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID inválido']);
        }
        break;

    case 'export_backup':
        $backup = [
            'playlists' => $pdo->query("SELECT * FROM playlists")->fetchAll(PDO::FETCH_ASSOC),
            'playlist_songs' => $pdo->query("SELECT * FROM playlist_songs")->fetchAll(PDO::FETCH_ASSOC),
            'favorites' => $pdo->query("SELECT * FROM favorites")->fetchAll(PDO::FETCH_ASSOC),
            'settings' => $pdo->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC)
        ];
        header('Content-disposition: attachment; filename=phplayer_backup_' . date('Y-m-d') . '.json');
        header('Content-type: application/json');
        echo json_encode($backup, JSON_PRETTY_PRINT);
        exit;

    case 'import_backup':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Método POST requerido']));
        }
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || (!isset($data['playlists']) && !isset($data['favorites']))) {
            http_response_code(400);
            exit(json_encode(['error' => 'Dados de backup inválidos ou vazios']));
        }
        
        $pdo->beginTransaction();
        try {
            if (isset($data['playlists']) && is_array($data['playlists'])) {
                // Remove playlists antigas para reimportar limpo
                $pdo->exec("DELETE FROM playlist_songs");
                $pdo->exec("DELETE FROM playlists");
                
                foreach ($data['playlists'] as $pl) {
                    $stmt = $pdo->prepare("INSERT INTO playlists (id, name, username, created_at) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$pl['id'], $pl['name'], $pl['username'], $pl['created_at'] ?? date('Y-m-d H:i:s')]);
                }
            }
            if (isset($data['playlist_songs']) && is_array($data['playlist_songs'])) {
                foreach ($data['playlist_songs'] as $ps) {
                    // Verifica integridade da referência
                    $table = get_song_table_by_id($pdo, $ps['song_id']);
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM `" . $table . "` WHERE id = ?");
                    $chk->execute([$ps['song_id']]);
                    if ($chk->fetchColumn() > 0) {
                        $stmt = $pdo->prepare("INSERT INTO playlist_songs (playlist_id, song_id, position) VALUES (?, ?, ?)");
                        $stmt->execute([$ps['playlist_id'], $ps['song_id'], $ps['position']]);
                    }
                }
            }
            if (isset($data['favorites']) && is_array($data['favorites'])) {
                $pdo->exec("DELETE FROM favorites");
                foreach ($data['favorites'] as $fav) {
                    $table = get_song_table_by_id($pdo, $fav['song_id']);
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM `" . $table . "` WHERE id = ?");
                    $chk->execute([$fav['song_id']]);
                    if ($chk->fetchColumn() > 0) {
                        $stmt = $pdo->prepare("INSERT INTO favorites (username, song_id) VALUES (?, ?)");
                        $stmt->execute([$fav['username'], $fav['song_id']]);
                    }
                }
            }
            if (isset($data['settings']) && is_array($data['settings'])) {
                foreach ($data['settings'] as $st) {
                    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmt->execute([$st['setting_key'], $st['setting_value']]);
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Backup restaurado com sucesso!']);
        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Falha ao restaurar backup: ' . $e->getMessage()]);
        }
        break;

    case 'deduplicate_songs':
        $reqArtistDedup = trim((string)($_REQUEST['artist'] ?? $_REQUEST['folder'] ?? $_REQUEST['path'] ?? ''));
        $baseMusicDirDedup = phplayer_get_music_dir($pdo);
        $musicDirDedup = rtrim($baseMusicDirDedup, "/\\") . '/';
        $isSelDedup = ($reqArtistDedup !== '' && $reqArtistDedup !== '.' && $reqArtistDedup !== 'root' && $reqArtistDedup !== 'music');
        $selPrefDedup = $isSelDedup ? trim(preg_replace('#^music/#i', '', str_replace('\\', '/', $reqArtistDedup)), '/') : '';
        write_scan_log("=== Limpeza manual de músicas duplicadas no banco de dados" . ($isSelDedup ? " (escopo: '$selPrefDedup')" : " (todo o catálogo)") . " ===", false);
        try {
            $dedupRemovedManual = phplayer_deduplicate_songs_db($pdo, $musicDirDedup, $isSelDedup, $selPrefDedup);
            $totalAfterDedup = get_songs_count($pdo);
            write_scan_log("=== Limpeza manual concluída! Duplicidades removidas: $dedupRemovedManual, Total no banco: $totalAfterDedup ===");
            echo json_encode([
                'success' => true,
                'duplicates_removed' => $dedupRemovedManual,
                'total' => intval($totalAfterDedup)
            ]);
        } catch (Throwable $eDedupMan) {
            write_scan_log("ERRO na limpeza manual de duplicidades: " . $eDedupMan->getMessage());
            echo json_encode([
                'success' => false,
                'error' => 'Falha ao remover duplicidades: ' . $eDedupMan->getMessage()
            ]);
        }
        break;

    case 'scan':
        $reqSubpath = isset($_REQUEST['path']) ? (string)$_REQUEST['path'] : (isset($_REQUEST['folder']) ? (string)$_REQUEST['folder'] : '');
        $reqArtist = isset($_REQUEST['artist']) ? (string)$_REQUEST['artist'] : '';
        
        $mediaCfgScan = phplayer_get_media_dirs_config($pdo);
        $baseMusicDir = phplayer_get_music_dir($pdo);
        
        $targetScanDir = $baseMusicDir;
        $isSelectiveScan = false;
        $selectivePrefix = '';
        $scanTargetDisplay = '/' . ltrim(str_replace('\\', '/', $mediaCfgScan['music_dir']), '/');

        $requestedSub = '';
        $reqSubTrim = trim($reqSubpath);
        if ($reqSubTrim !== '' && $reqSubTrim !== '.' && $reqSubTrim !== 'root' && $reqSubTrim !== 'music') {
            $cleanSub = trim(str_replace('\\', '/', $reqSubpath), '/');
            if (strpos($cleanSub, 'music/') === 0) {
                $cleanSub = substr($cleanSub, 6);
            } elseif ($cleanSub === 'music') {
                $cleanSub = '';
            }
            $requestedSub = $cleanSub;
        } elseif (trim($reqArtist) !== '') {
            $requestedSub = trim(str_replace('\\', '/', $reqArtist), '/');
        }

        if ($requestedSub !== '' && strpos($requestedSub, "\0") === false) {
            $subSegs = array_values(array_filter(explode('/', $requestedSub), function($s) {
                return $s !== '' && $s !== '.';
            }));
            $validSub = (count($subSegs) > 0);
            $curScanDir = $baseMusicDir;
            $matchedScanSegs = [];
            foreach ($subSegs as $seg) {
                if ($seg === '..') {
                    $validSub = false;
                    break;
                }
                $child = phplayer_resolve_child_entry($curScanDir, $seg);
                if ($child === false || !phplayer_dir_is_accessible($child['path'])) {
                    $validSub = false;
                    break;
                }
                $curScanDir = $child['path'];
                $matchedScanSegs[] = $child['name'];
            }
            if ($validSub) {
                $baseCanon = @realpath($baseMusicDir) ?: $baseMusicDir;
                $targetCanon = @realpath($curScanDir);
                $allowedScanTarget = ($targetCanon === false)
                    || phplayer_path_is_within($targetCanon, $baseCanon)
                    || phplayer_path_is_within($targetCanon, $baseMusicDir)
                    || phplayer_is_safe_symlink_target($targetCanon);
                if ($allowedScanTarget) {
                    $targetScanDir = $curScanDir;
                    $isSelectiveScan = true;
                    $selectivePrefix = implode('/', $matchedScanSegs);
                    $scanTargetDisplay = $scanTargetDisplay . '/' . $selectivePrefix;
                }
            }
        }

        $musicDir = rtrim($baseMusicDir, "/\\") . '/';
        $allowedAudioExts = ['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'];
        
        write_scan_log("", !$isSelectiveScan); // se for scan global limpa log, se for seletivo registra append ou novo cabeçalho
        write_scan_log("Iniciando varredura " . ($isSelectiveScan ? "específica na pasta '$scanTargetDisplay'..." : "global no diretório de músicas ('{$mediaCfgScan['music_dir']}')..."));
        write_scan_log("Caminho resolvido no servidor: " . str_replace('\\', '/', $targetScanDir));
        
        $newTracks = 0;
        $removedTracksCount = 0;
        $duplicatesRemovedCount = 0;
        $coverOptions = [
            'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=400',
            'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?w=400',
            'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=400'
        ];

        // 1. Clean up removed files and folders from the database
        write_scan_log("Etapa 1: Limpeza de músicas cujos arquivos físicos foram removidos (" . ($isSelectiveScan ? "somente para o escopo '$scanTargetDisplay'" : "todo o catálogo") . ").");
        $allSongs = [];
        $tables = get_songs_tables($pdo);
        write_scan_log("Tabelas de músicas particionadas identificadas: " . implode(', ', $tables));
        
        foreach ($tables as $t) {
            write_scan_log("Verificando integridade dos arquivos registrados na tabela '$t'...");
            $stmtAll = $pdo->query("SELECT id, file_name, genre FROM `" . $t . "`");
            if ($stmtAll) {
                while ($song = $stmtAll->fetch()) {
                    $song['_table'] = $t;
                    $allSongs[] = $song;
                }
            }
        }
        
        write_scan_log("Total de " . count($allSongs) . " registros encontrados no banco. Validando correspondência no disco...");
        foreach ($allSongs as $song) {
            $fName = $song['file_name'];
            $isPodcast = (isset($song['genre']) && strcasecmp($song['genre'], 'Podcast') === 0) || strpos($fName, 'podcast/') === 0;
            if (strpos($fName, 'http') === 0 || strpos($fName, 'music_') === 0 || $isPodcast) {
                continue; // Skip seed streams, web uploads e faixas de podcasts da limpeza de musicDir
            }

            // Se for varredura seletiva de artista/pasta, verificar apenas arquivos deste escopo
            if ($isSelectiveScan && !empty($selectivePrefix)) {
                $fNameNorm = trim(str_replace('\\', '/', $fName), '/');
                if ($fNameNorm !== $selectivePrefix && strpos($fNameNorm, $selectivePrefix . '/') !== 0) {
                    continue; // Pular arquivos fora do escopo desta pasta/artista
                }
            }

            if (!file_exists($musicDir . $fName)) {
                $t = $song['_table'];
                $pdo->prepare("DELETE FROM `" . $t . "` WHERE id = ?")->execute([$song['id']]);
                $removedTracksCount++;
                write_scan_log("Aviso: Arquivo físico '$fName' ausente. Registro excluído do BD (Tabela '$t', ID: {$song['id']}).");
            }
        }
        write_scan_log("Concluido! Músicas órfãs removidas do Banco: $removedTracksCount registros.");

        // Coletar todos os arquivos recursivamente (suporta subpastas aninhadas, links simbólicos e montagens NAS/Docker/ACL sem abortar em subpastas restritas)
        $scannedPhysicalFiles = [];
        $scannedSubdirsCount = 0;
        if (phplayer_dir_is_accessible($targetScanDir)) {
            $visitedScan = [];
            phplayer_walk_directory($targetScanDir, function($fullPath, $relFromWalk, $entryName, $isDir) use (&$scannedPhysicalFiles, &$scannedSubdirsCount, $selectivePrefix) {
                $relPath = ($selectivePrefix !== '') ? ($selectivePrefix . '/' . $relFromWalk) : $relFromWalk;
                if ($isDir) {
                    $scannedSubdirsCount++;
                    write_scan_log("Subpasta localizada: '{$relPath}'");
                    return;
                }
                $scannedPhysicalFiles[] = [
                    'abs' => $fullPath,
                    'rel' => $relPath,
                    'name' => $entryName
                ];
            }, '', $visitedScan, true, 0, 16);
            write_scan_log("Descoberta de diretórios concluída: {$scannedSubdirsCount} subpasta(s) e " . count($scannedPhysicalFiles) . " arquivo(s) localizado(s).");
        } else {
            write_scan_log("ERRO: Diretório de músicas '{$targetScanDir}' não pôde ser aberto para leitura.");
        }

        // 1.5 Pre-scan folder to identify compilation directories (where different tracks have different artists)
        write_scan_log("Etapa 1.5: Identificando pastas com múltiplos artistas (coletâneas)...");
        $folderArtistsMap = [];
        foreach ($scannedPhysicalFiles as $pEntry) {
            $pExt = strtolower(pathinfo($pEntry['name'], PATHINFO_EXTENSION));
            if (in_array($pExt, $allowedAudioExts, true)) {
                $pAbs = $pEntry['abs'];
                $pRel = $pEntry['rel'];
                if (stripos($pRel, 'podcast/') === 0) {
                    continue;
                }
                $dPath = dirname($pRel);
                $pFolderArtist = phplayer_extract_artist_from_path($pRel, true);
                
                // Default guess artist from folder (/music/ARTISTA/ALBUM)
                $pArtist = $pFolderArtist !== '' ? $pFolderArtist : 'Artista Desconhecido';
                
                // Overwrite with MP3 Tag only when valid (not unknown)
                if ($pExt === 'mp3') {
                    $pMeta = $getMp3Meta($pAbs);
                    if (!empty($pMeta['tag_artist']) && !phplayer_is_unknown_artist($pMeta['tag_artist'])) {
                        $pArtist = $pMeta['tag_artist'];
                    }
                }
                
                if (!isset($folderArtistsMap[$dPath])) {
                    $folderArtistsMap[$dPath] = [];
                }
                $folderArtistsMap[$dPath][] = $pArtist;
            }
        }
        write_scan_log("Etapa 1.5 Concluída! Pastas mapeadas: " . count($folderArtistsMap));

        // 2. Scan folders
        write_scan_log("Etapa 2: Analisando pasta física '" . ($isSelectiveScan ? $scanTargetDisplay : "/music") . "' recursivamente para novas adições...");
        if (phplayer_dir_is_accessible($targetScanDir)) {
            try {
                $totalPhysicalFiles = 0;
                $processedFiles = 0;
                
                foreach ($scannedPhysicalFiles as $fileEntry) {
                    if (true) {
                        $totalPhysicalFiles++;
                        $absolutePath = $fileEntry['abs'];
                        $ext = strtolower(pathinfo($fileEntry['name'], PATHINFO_EXTENSION));
                        $relativePath = $fileEntry['rel'];
                        if (stripos($relativePath, 'podcast/') === 0) {
                            continue;
                        }
                        
                        // Let's log any file that is ignored but is in /music
                        if (!in_array($ext, $allowedAudioExts, true)) {
                            write_scan_log("Filtro: Arquivo '$relativePath' ignorado. Extensão (.$ext) não suportada.");
                            continue;
                        }
                        
                        $processedFiles++;
                        
                        // Check if file is already in BD (match exato ou caminho normalizado com / vs \, caixa diferente ou barra inicial)
                        $file_exists_in_db = false;
                        $existing_table = '';
                        $existing_id = null;
                        $existing_title = '';
                        $existing_artist = '';
                        $existing_year = null;
                        $existing_genre = '';
                        $existing_track_number = null;
                        $relPathNormScan = ltrim(preg_replace('#/+#', '/', str_replace('\\', '/', trim($relativePath))), '/');
                        $relPathBackslashScan = str_replace('/', '\\', $relPathNormScan);
                        foreach ($tables as $t) {
                            $stmtCheck = $pdo->prepare("SELECT id, title, artist, album_year, genre, track_number FROM `" . $t . "` WHERE file_name = ? OR file_name = ? OR LOWER(REPLACE(TRIM(LEADING '/' FROM file_name), '\\\\', '/')) = LOWER(?) LIMIT 1");
                            $stmtCheck->execute([$relativePath, $relPathBackslashScan, $relPathNormScan]);
                            $row = $stmtCheck->fetch();
                            if ($row) {
                                $file_exists_in_db = true;
                                $existing_table = $t;
                                $existing_id = $row['id'];
                                $existing_title = $row['title'];
                                $existing_artist = $row['artist'] ?? '';
                                $existing_year = $row['album_year'];
                                $existing_genre = $row['genre'];
                                $existing_track_number = $row['track_number'];
                                break;
                            }
                        }

                        if ($file_exists_in_db) {
                            write_scan_log("Já Registrado: '$relativePath' (Tabela: '$existing_table'). Verificando metadata para artista, número da faixa, ano e gênero...");
                            $updateClauses = [];
                            $updateParams = [];
                            $meta = [];

                            if ($ext === 'mp3') {
                                try {
                                    $meta = $getMp3Meta($absolutePath);

                                    if (!empty($meta['tag_track_number'])) {
                                        $meta_track_num = (int)$meta['tag_track_number'];
                                        $title_needs_update = false;
                                        $new_title = trim($existing_title);

                                        // Set track number if it doesn't exist
                                        if (empty($existing_track_number) && $meta_track_num > 0) {
                                            $updateClauses[] = "track_number = ?";
                                            $updateParams[] = $meta_track_num;
                                            write_scan_log("- Número da faixa necessita atualização para: '{$meta_track_num}'");
                                        }

                                        // Strip track number from the start of the title
                                        $pattern1 = '/^' . preg_quote(str_pad($meta_track_num, 2, '0', STR_PAD_LEFT), '/') . '\s*-\s*/';
                                        $pattern2 = '/^' . preg_quote($meta_track_num, '/') . '\s*-\s*/';
                                        
                                        if (preg_match($pattern1, $new_title)) {
                                            $new_title = preg_replace($pattern1, '', $new_title);
                                            $title_needs_update = true;
                                        } else if (preg_match($pattern2, $new_title)) {
                                            $new_title = preg_replace($pattern2, '', $new_title);
                                            $title_needs_update = true;
                                        }

                                        if ($title_needs_update) {
                                            $updateClauses[] = "title = ?";
                                            $updateParams[] = $new_title;
                                            write_scan_log("- Título necessita atualização (removendo número da faixa): '$new_title'");
                                        }
                                    }
                                    
                                    if (empty($existing_year) && !empty($meta['tag_year'])) {
                                        $updateClauses[] = "album_year = ?";
                                        $updateParams[] = $meta['tag_year'];
                                        write_scan_log("- Ano necessita atualização para: '{$meta['tag_year']}'");
                                    }
                                    
                                    if ((empty($existing_genre) || $existing_genre === 'Local Scan') && !empty($meta['tag_genre']) && $meta['tag_genre'] !== 'Local Scan') {
                                        $updateClauses[] = "genre = ?";
                                        $updateParams[] = $meta['tag_genre'];
                                        write_scan_log("- Gênero necessita atualização para: '{$meta['tag_genre']}'");
                                    }
                                } catch (Exception $id3Exc) {
                                    write_scan_log("- Aviso: Falha ao ler ID3 do MP3 já existente: " . $id3Exc->getMessage());
                                }
                            }

                            // Verificar se a pasta possui múltiplos artistas ou se o artista salvo no banco está desconhecido / tem mais de um artista
                            $dPathExisting = dirname($relativePath);
                            $folderArtistExisting = phplayer_extract_artist_from_path($relativePath, true);
                            $isFolderMultiExisting = isset($folderArtistsMap[$dPathExisting]) && (count(array_unique(array_map('strtolower', array_map('trim', $folderArtistsMap[$dPathExisting])))) > 1);

                            if (phplayer_is_unknown_artist($existing_artist)) {
                                $resolvedExistingArtist = phplayer_resolve_artist_name($meta['tag_artist'] ?? '', $relativePath, '');
                                if ($resolvedExistingArtist !== '') {
                                    $updateClauses[] = "artist = ?";
                                    $updateParams[] = $resolvedExistingArtist;
                                    write_scan_log("- Artista não identificado recuperado pela pasta/tag para: '$resolvedExistingArtist'");
                                }
                            } elseif ((phplayer_has_multiple_artists($existing_artist) || $isFolderMultiExisting) && $folderArtistExisting !== '' && trim($existing_artist) !== $folderArtistExisting) {
                                $updateClauses[] = "artist = ?";
                                $updateParams[] = $folderArtistExisting;
                                write_scan_log("- Múltiplos artistas detectados ('$existing_artist'): ajustado para o nome da pasta do artista '$folderArtistExisting'");
                            }

                            if (count($updateClauses) > 0) {
                                $updateParams[] = $existing_id;
                                $pdo->prepare("UPDATE `" . $existing_table . "` SET " . implode(", ", $updateClauses) . " WHERE id = ?")->execute($updateParams);
                                write_scan_log("- Metadados atualizados com sucesso!");
                            }
                        } else {
                            write_scan_log("Sincronizando novo arquivo: '$relativePath'");
                            $parts = explode('/', $relativePath);
                            $dPath = dirname($relativePath);
                            $folderArtist = phplayer_extract_artist_from_path($relativePath, true);
                            
                            // Check if this folder has multiple different artists
                            $isFolderMultiArtist = isset($folderArtistsMap[$dPath]) && (count(array_unique(array_map('strtolower', array_map('trim', $folderArtistsMap[$dPath])))) > 1);
                            
                            // Set artist from the main/top folder under /music (/music/ARTISTA/ALBUM)
                            $artist = $folderArtist !== '' ? $folderArtist : 'Artista Desconhecido';
                            
                            // Se houver mais de um artista na pasta, priorizar o nome da pasta do artista (/music/ARTISTA/ALBUM)
                            if ($isFolderMultiArtist) {
                                $album = count($parts) >= 3 ? $parts[count($parts) - 2] : ($dPath !== '.' ? basename($dPath) : 'Single');
                                $artist = $folderArtist !== '' ? $folderArtist : 'Varios Artistas';
                            } else {
                                $album = count($parts) >= 3 ? $parts[count($parts) - 2] : 'Single';
                            }
                            
                            $lastName = basename($relativePath);
                            $title = pathinfo($lastName, PATHINFO_FILENAME);
                            $title = str_replace(['_', '-'], ' ', $title);
                            $randomCover = $coverOptions[array_rand($coverOptions)];
                            
                            $genre = 'Local Scan';
                            $duration = 210;
                            $meta = [];
                            $albumYear = null;
                            
                            write_scan_log("- Guesses iniciais pelo Caminho do Arquivo -> Artista: '$artist', Álbum: '$album', Título: '$title'");
 
                            // Apply ID3 tag reader
                            if ($ext === 'mp3') {
                                try {
                                    write_scan_log("- Lendo ID3 Metadata do arquivo MP3...");
                                    $meta = $getMp3Meta($absolutePath);
                                    
                                    if (!empty($meta['tag_genre'])) {
                                        $genre = $meta['tag_genre'];
                                    }
                                    if (!empty($meta['tag_duration'])) {
                                        $duration = $meta['tag_duration'];
                                    }
                                    if (!empty($meta['tag_title'])) {
                                        $title = $meta['tag_title'];
                                    }

                                    if (!empty($meta['tag_track_number'])) {
                                        $meta_track_num = (int)$meta['tag_track_number'];
                                        $pattern1 = '/^' . preg_quote(str_pad($meta_track_num, 2, '0', STR_PAD_LEFT), '/') . '\s*-\s*/';
                                        $pattern2 = '/^' . preg_quote($meta_track_num, '/') . '\s*-\s*/';
                                        $pattern3 = '/^\d+\s*-\s*/'; // Fallback to strip any preceding number

                                        if (preg_match($pattern1, trim($title))) {
                                            $title = preg_replace($pattern1, '', trim($title));
                                        } else if (preg_match($pattern2, trim($title))) {
                                            $title = preg_replace($pattern2, '', trim($title));
                                        } else {
                                            $title = preg_replace($pattern3, '', trim($title));
                                        }
                                    } else {
                                        // Still try to strip leading numbers from filename if track_number is empty
                                        $title = preg_replace('/^\d+\s*-\s*/', '', trim($title));
                                    }

                                    if (!empty($meta['tag_year'])) {
                                        $albumYear = $meta['tag_year'];
                                    }

                                    // Usar a tag ID3 de artista somente quando for válida e de artista único;
                                    // quando houver mais de um artista (na tag ou na pasta), manter o nome da pasta do artista (/music/ARTISTA/ALBUM)
                                    if (!$isFolderMultiArtist && !empty($meta['tag_artist']) && !phplayer_is_unknown_artist($meta['tag_artist'])) {
                                        if (phplayer_has_multiple_artists($meta['tag_artist']) && $folderArtist !== '') {
                                            $artist = $folderArtist;
                                        } else {
                                            $artist = $meta['tag_artist'];
                                        }
                                    }
                                    
                                    // If NOT a multi-artist folder, use ID3 tag_album if possible.
                                    // Otherwise, keep album from directory and artist from the artist folder.
                                    if (!$isFolderMultiArtist) {
                                        if (($album === 'Single' || empty($album)) && !empty($meta['tag_album'])) {
                                            $album = $meta['tag_album'];
                                        }
                                    } else {
                                        $album = count($parts) >= 3 ? $parts[count($parts) - 2] : ($dPath !== '.' ? basename($dPath) : 'Single');
                                        $artist = $folderArtist !== '' ? $folderArtist : 'Varios Artistas';
                                    }
                                    write_scan_log("- Metadata obtido -> Título: '$title', Artista: '$artist', Álbum: '$album', Ano: '$albumYear', Gênero: '$genre', Duração: {$duration}s");
                                } catch (Exception $id3Exc) {
                                    write_scan_log("- Aviso: Falha ao ler ID3 do MP3: " . $id3Exc->getMessage());
                                }
                            }

                            // Garantia final: se o artista não foi identificado ou tiver múltiplos artistas, extrair da pasta /music/ARTISTA/ALBUM
                            $artist = phplayer_resolve_artist_name($artist, $relativePath, 'Artista Desconhecido', true);
 
                            // Evitar reinserir duplicidade lógica já existente no banco (ex.: cópia física no mesmo álbum/pasta)
                            $candArtNorm = phplayer_dedup_norm_artist($artist, $relativePath);
                            $candAlbNorm = phplayer_dedup_norm_album($album);
                            $candTitNorm = phplayer_dedup_norm_title($title);
                            $candDirNorm = dirname(phplayer_dedup_norm_path($relativePath));
                            if ($candDirNorm === '.') $candDirNorm = '';
                            $isDupBeforeInsert = false;
                            if ($candTitNorm !== '') {
                                foreach ($tables as $tDupChk) {
                                    $stDupChk = $pdo->prepare("SELECT id, title, artist, album, file_name FROM `" . $tDupChk . "` WHERE LOWER(artist) = LOWER(?) OR file_name LIKE ? LIMIT 200");
                                    $dirLike = $candDirNorm !== '' ? ($candDirNorm . '/%') : '%';
                                    $stDupChk->execute([$artist, $dirLike]);
                                    while ($dRow = $stDupChk->fetch(PDO::FETCH_ASSOC)) {
                                        $dTit = phplayer_dedup_norm_title($dRow['title'] ?? '');
                                        if ($dTit !== $candTitNorm) continue;
                                        $dPath = phplayer_dedup_norm_path($dRow['file_name'] ?? '');
                                        $dDir = dirname($dPath);
                                        if ($dDir === '.') $dDir = '';
                                        $dArt = phplayer_dedup_norm_artist($dRow['artist'] ?? '', $dRow['file_name'] ?? '');
                                        $dAlb = phplayer_dedup_norm_album($dRow['album'] ?? '');
                                        if (($candDirNorm !== '' && $dDir === $candDirNorm) || ($candArtNorm !== '' && $dArt === $candArtNorm && $dAlb === $candAlbNorm)) {
                                            $isDupBeforeInsert = true;
                                            write_scan_log("- Duplicidade ignorada na varredura: '$relativePath' já registrada como ID {$dRow['id']} ('{$dRow['artist']} - {$dRow['title']}').");
                                            break 2;
                                        }
                                    }
                                }
                            }
                            if ($isDupBeforeInsert) {
                                continue;
                            }

                            $insertTable = get_insert_song_table($pdo);
                            write_scan_log("- Persistindo no banco de dados na tabela '$insertTable'...");
                            
                            $albumYearVal = isset($albumYear) ? $albumYear : null;
                            $trackNumberVal = !empty($meta['tag_track_number']) ? (int)$meta['tag_track_number'] : null;
                            $pdo->prepare("INSERT INTO `" . $insertTable . "` (title, artist, album, genre, file_name, file_size, duration, cover_url, album_year, track_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                                ->execute([$title, $artist, $album, $genre, $relativePath, (int)@filesize($absolutePath), $duration, $randomCover, $albumYearVal, $trackNumberVal]);
                            $newTracks++;
                            write_scan_log("- Sucesso: Sincronizado com êxito! Registro inserido.");
                            
                            // Atualiza a lista de tabelas caso uma nova tenha sido adicionada
                            $tables = get_songs_tables($pdo);
                        }
                    }
                }
                write_scan_log("Fim da Varredura física. Arquivos físicos totais analisados: $totalPhysicalFiles, arquivos de som: $processedFiles");
            } catch (Exception $scanExc) {
                write_scan_log("ERRO FATAL NA VARREDURA FÍSICA: " . $scanExc->getMessage());
            }
        } else {
            write_scan_log("Erro: Diretório /music não pôde ser listado ou não existe.");
        }

        // 2.5 Check and remove duplicate songs in the database across all partitioned song tables
        write_scan_log("Etapa 2.5: Verificando músicas repetidas no banco de dados e removendo duplicidades (" . ($isSelectiveScan ? "escopo '$scanTargetDisplay'" : "todo o catálogo") . ")...");
        try {
            $duplicatesRemovedCount = phplayer_deduplicate_songs_db($pdo, $musicDir, $isSelectiveScan, $selectivePrefix);
            $tables = get_songs_tables($pdo);
            write_scan_log("Etapa 2.5 Concluída! Total de músicas duplicadas removidas do banco: $duplicatesRemovedCount registro(s).");
        } catch (Throwable $dedupExc) {
            write_scan_log("Aviso: Falha ao verificar duplicidades no banco: " . $dedupExc->getMessage());
        }

        // Align genres within the same album (propagate the most specific ID3 genre to all tracks in each album)
        write_scan_log("Etapa 3: Alinhando gêneros de álbuns de forma inteligente para todo o catálogo...");
        try {
            $albumQueries = [];
            foreach ($tables as $t) {
                $albumQueries[] = "SELECT DISTINCT album FROM `" . $t . "` WHERE album != '' AND album IS NOT NULL";
            }
            $albumsList = $pdo->query("SELECT DISTINCT album FROM (" . implode(" UNION ALL ", $albumQueries) . ") AS u_alb")->fetchAll(PDO::FETCH_COLUMN);

            write_scan_log("Total de " . count($albumsList) . " álbuns identificados para alinhamento de gênero.");
            foreach ($albumsList as $albName) {
                $validGenre = null;
                foreach ($tables as $t) {
                    $stmtGenre = $pdo->prepare("SELECT genre FROM `" . $t . "` WHERE album = ? AND genre NOT IN ('Local Scan', 'Desconhecido', 'Single', 'Unknown', 'Upload', '') AND genre IS NOT NULL LIMIT 1");
                    $stmtGenre->execute([$albName]);
                    $genreVal = $stmtGenre->fetchColumn();
                    if ($genreVal) {
                        $validGenre = $genreVal;
                        break;
                    }
                }
                if ($validGenre) {
                    write_scan_log("- Álbum '$albName' -> Propagando gênero '$validGenre' para todas as faixas do álbum.");
                    foreach ($tables as $t) {
                        $stmtUpdate = $pdo->prepare("UPDATE `" . $t . "` SET genre = ? WHERE album = ?");
                        $stmtUpdate->execute([$validGenre, $albName]);
                    }
                }
            }
        } catch (Exception $genreExc) {
            write_scan_log("Aviso: Falha ao alinhar gêneros: " . $genreExc->getMessage());
        }

        $total = get_songs_count($pdo);
        write_scan_log("=== " . ($isSelectiveScan ? "VARREDURA ESPECÍFICA DE '{$scanTargetDisplay}' CONCLUÍDA!" : "VARREDURA COMPLETA CONCLUÍDA COM SUCESSO!") . " Novas faixas adicionadas: $newTracks, Órfãs removidas: $removedTracksCount, Duplicidades removidas: $duplicatesRemovedCount, Total no banco: $total ===");
        
        echo json_encode([
            'success' => true,
            'is_selective' => $isSelectiveScan,
            'target' => $scanTargetDisplay,
            'count' => $newTracks,
            'removed' => $removedTracksCount,
            'duplicates_removed' => $duplicatesRemovedCount,
            'total' => intval($total)
        ]);
        break;

    case 'genres':
    case 'gentes':
    case 'generos':
        try {
            if (!isset($pdo) || !$pdo) {
                echo json_encode([]);
                break;
            }
            $tables = get_songs_tables($pdo);
            $genres = [];
            foreach ($tables as $t) {
                try {
                    $stmt = $pdo->query("SELECT DISTINCT TRIM(genre) as genre_name FROM `" . $t . "` WHERE genre IS NOT NULL AND TRIM(genre) != ''");
                    if ($stmt) {
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $g = trim($row['genre_name'] ?? '');
                            if (!empty($g) && !in_array($g, $genres)) {
                                $genres[] = $g;
                            }
                        }
                    }
                } catch (Throwable $e) {}
            }
            sort($genres, SORT_NATURAL | SORT_FLAG_CASE);
            echo json_encode($genres);
        } catch (Throwable $e) {
            echo json_encode([]);
        }
        break;

    case 'tracks':
        if ($method === 'GET') {
            try {
                if (!isset($pdo) || !$pdo) {
                    throw new Exception("Falha de infraestrutura: Conexão PDO com o Banco de Dados não foi iniciada. Verifique suas credenciais de acesso no arquivo config.php.");
                }
                $tables = get_songs_tables($pdo);

                // Garantir alinhamento de colunas em todas as tabelas
                $songColsToEnsure = [
                    "play_count INT DEFAULT 0",
                    "last_played DATETIME DEFAULT NULL",
                    "album_year VARCHAR(10) DEFAULT NULL",
                    "album_type VARCHAR(50) DEFAULT 'album'",
                    "track_number INT DEFAULT NULL"
                ];
                foreach ($tables as $st) {
                    foreach ($songColsToEnsure as $colDef) {
                        try { $pdo->exec("ALTER TABLE `" . $st . "` ADD COLUMN " . $colDef); } catch (Exception $ex) {}
                    }
                }

                $cols = "id, title, artist, album, genre, file_name, file_size, duration, cover_url, created_at, play_count, last_played, album_year, album_type, track_number";
                $query = null;
                $songs = null;
                
                if (count($tables) === 1) {
                    $t = $tables[0];
                    $unionSql = "SELECT " . $cols . " FROM `" . $t . "` ORDER BY created_at DESC";
                    try {
                        $query = $pdo->query($unionSql);
                    } catch (Throwable $queryExc) {
                        $unionSqlFallback1 = "SELECT " . $cols . " FROM `" . $t . "` ORDER BY id DESC";
                        try {
                            $query = $pdo->query($unionSqlFallback1);
                        } catch (Throwable $fExc1) {
                            $unionSqlFallback2 = "SELECT " . $cols . " FROM `" . $t . "`";
                            try {
                                $query = $pdo->query($unionSqlFallback2);
                            } catch (Throwable $fExc2) {}
                        }
                    }
                } else {
                    $parts = [];
                    foreach ($tables as $t) {
                        $parts[] = "SELECT " . $cols . " FROM `" . $t . "`";
                    }
                    $unionSql = "SELECT * FROM (" . implode(" UNION ALL ", $parts) . ") AS union_songs ORDER BY created_at DESC";
                    try {
                        $query = $pdo->query($unionSql);
                    } catch (Throwable $queryExc) {
                        $unionSqlFallback1 = "SELECT * FROM (" . implode(" UNION ALL ", $parts) . ") AS union_songs ORDER BY id DESC";
                        try {
                            $query = $pdo->query($unionSqlFallback1);
                        } catch (Throwable $fExc1) {
                            $unionSqlFallback2 = "SELECT * FROM (" . implode(" UNION ALL ", $parts) . ") AS union_songs";
                            try {
                                $query = $pdo->query($unionSqlFallback2);
                            } catch (Throwable $fExc2) {}
                        }
                    }
                }

                if ($query && $query !== false) {
                    $songs = $query->fetchAll();
                } else {
                    // Fallback definitivo em PHP caso a instrução SQL UNION falhe
                    $songs = [];
                    foreach ($tables as $t) {
                        try {
                            $st = $pdo->query("SELECT * FROM `" . $t . "`");
                            if ($st) {
                                $rows = $st->fetchAll();
                                if ($rows && is_array($rows)) {
                                    $songs = array_merge($songs, $rows);
                                }
                            }
                        } catch (Throwable $tblEx) {}
                    }
                    // Ordenar por created_at / id em PHP
                    usort($songs, function($a, $b) {
                        $ta = strtotime($a['created_at'] ?? '1970-01-01');
                        $tb = strtotime($b['created_at'] ?? '1970-01-01');
                        if ($ta == $tb) {
                            return intval($b['id'] ?? 0) - intval($a['id'] ?? 0);
                        }
                        return $tb - $ta;
                    });
                }

                if (is_array($songs)) {
                    $registeredPodcastNames = [];
                    try {
                        $stPod = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'podcast_feed_%' OR setting_key LIKE 'podcast_artist_%'");
                        if ($stPod) {
                            while ($rPod = $stPod->fetch(PDO::FETCH_ASSOC)) {
                                $kPod = $rPod['setting_key'] ?? '';
                                if (strpos($kPod, 'podcast_feed_') === 0) {
                                    $pName = strtolower(trim(substr($kPod, strlen('podcast_feed_'))));
                                    if ($pName !== '') $registeredPodcastNames[$pName] = true;
                                } elseif (strpos($kPod, 'podcast_artist_') === 0) {
                                    $pArt = strtolower(trim($rPod['setting_value'] ?? ''));
                                    if ($pArt !== '') $registeredPodcastNames[$pArt] = true;
                                }
                            }
                        }
                    } catch (Throwable $ePod) {}

                    $songs = array_values(array_filter($songs, function($s) use ($registeredPodcastNames) {
                        $genre = strtolower(trim($s['genre'] ?? ''));
                        $artist = strtolower(trim($s['artist'] ?? ''));
                        $album = strtolower(trim($s['album'] ?? ''));
                        $fName = strtolower(ltrim(str_replace('\\', '/', trim($s['file_name'] ?? '')), '/'));
                        if ($genre === 'podcast' || $genre === 'podcasts' || strpos($genre, 'podcast') !== false) return false;
                        if ($artist === 'podcast' || $artist === 'podcasts') return false;
                        if ($album === 'podcast' || $album === 'podcasts') return false;
                        if (strpos($fName, 'podcast/') === 0 || strpos($fName, '/podcast/') !== false) return false;
                        if (!empty($registeredPodcastNames[$artist]) || !empty($registeredPodcastNames[$album])) return false;
                        return true;
                    }));

                    // Se alguma faixa estiver com artista não identificado, com múltiplos artistas na tag ou em pasta com múltiplos artistas,
                    // resolver pelo nome da pasta do artista (/music/ARTISTA/ALBUM) e persistir no banco
                    $dirDistinctArtists = [];
                    foreach ($songs as $s) {
                        $normF = ltrim(str_replace('\\', '/', trim((string)($s['file_name'] ?? ''))), '/');
                        $dirK = dirname($normF);
                        $artN = mb_strtolower(trim((string)($s['artist'] ?? '')), 'UTF-8');
                        if ($dirK !== '' && $dirK !== '.' && $artN !== '' && !phplayer_is_unknown_artist($artN)) {
                            $dirDistinctArtists[$dirK][$artN] = true;
                        }
                    }

                    $artistsToPersist = [];
                    foreach ($songs as $idx => $s) {
                        $curArt = trim((string)($s['artist'] ?? ''));
                        $rawF = (string)($s['file_name'] ?? '');
                        $folderArtist = phplayer_extract_artist_from_path($rawF, true);
                        if ($folderArtist === '') continue;

                        $normF = ltrim(str_replace('\\', '/', trim($rawF)), '/');
                        $dirK = dirname($normF);
                        $isMultiInDir = ($dirK !== '' && $dirK !== '.' && isset($dirDistinctArtists[$dirK]) && count($dirDistinctArtists[$dirK]) > 1);

                        if (phplayer_is_unknown_artist($curArt) || phplayer_has_multiple_artists($curArt) || $isMultiInDir) {
                            if ($curArt !== $folderArtist) {
                                $songs[$idx]['artist'] = $folderArtist;
                                if (!empty($s['id'])) {
                                    $artistsToPersist[] = ['id' => intval($s['id']), 'artist' => $folderArtist];
                                }
                            }
                        }
                    }
                    if (!empty($artistsToPersist)) {
                        try {
                            foreach ($artistsToPersist as $fixItem) {
                                $fixTable = get_song_table_by_id($pdo, $fixItem['id']);
                                $stmtFixArt = $pdo->prepare("UPDATE `" . $fixTable . "` SET artist = ? WHERE id = ?");
                                $stmtFixArt->execute([$fixItem['artist'], $fixItem['id']]);
                            }
                        } catch (Throwable $eFixArt) {}
                    }
                }

                while (ob_get_level()) {
                    @ob_end_clean();
                }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($songs ?: []);
            } catch (Throwable $e) {
                while (ob_get_level()) {
                    @ob_end_clean();
                }
                header('Content-Type: application/json; charset=utf-8');
                // Não usamos http_response_code 500 para evitar que servidores Nginx/Apache interceptem e descartem o JSON de erro em favor de páginas HTML nativas
                echo json_encode(['error' => 'Falha ao buscar músicas: ' . $e->getMessage()]);
            }
        } elseif ($method === 'POST') {
            if (!isset($_FILES['audio'])) {
                http_response_code(400);
                exit(json_encode(['error' => 'Arquivo de áudio não configurado.']));
            }
            
            $uploadedCount = 0;
            $failedCount = 0;
            $files = [];

            if (is_array($_FILES['audio']['name'])) {
                $fileCount = count($_FILES['audio']['name']);
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($_FILES['audio']['error'][$i] === UPLOAD_ERR_OK) {
                        $files[] = [
                            'name' => $_FILES['audio']['name'][$i],
                            'tmp_name' => $_FILES['audio']['tmp_name'][$i],
                            'size' => $_FILES['audio']['size'][$i]
                        ];
                    } else {
                        $failedCount++;
                    }
                }
            } else {
                if ($_FILES['audio']['error'] === UPLOAD_ERR_OK) {
                    $files[] = [
                        'name' => $_FILES['audio']['name'],
                        'tmp_name' => $_FILES['audio']['tmp_name'],
                        'size' => $_FILES['audio']['size']
                    ];
                } else {
                    $failedCount++;
                }
            }

            if (empty($files)) {
                http_response_code(400);
                exit(json_encode(['error' => 'Nenhum arquivo de áudio recebido com sucesso.']));
            }

            foreach ($files as $file) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['mp3', 'wav', 'ogg', 'aac', 'm4a'])) {
                    $failedCount++;
                    continue;
                }
                $newFileName = 'music_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newFileName)) {
                    // Default values
                    $title = str_replace(['_', '-'], ' ', pathinfo($file['name'], PATHINFO_FILENAME));
                    $artist = trim($_POST['artist'] ?? '') ?: 'Artista Desconhecido';
                    $album = trim($_POST['album'] ?? '') ?: 'Álbum Desconhecido';
                    $genre = trim($_POST['genre'] ?? '') ?: 'Upload';
                    $duration = 180;
                    $cover = 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=400';
                    
                    $trackNumberVal = null;
                    if ($ext === 'mp3') {
                        $meta = $getMp3Meta(UPLOAD_DIR . $newFileName);
                        if (!empty($meta['tag_title'])) {
                            $title = $meta['tag_title'];
                        }

                        if (!empty($meta['tag_track_number'])) {
                            $trackNumberVal = (int)$meta['tag_track_number'];
                            $pattern1 = '/^' . preg_quote(str_pad($trackNumberVal, 2, '0', STR_PAD_LEFT), '/') . '\s*-\s*/';
                            $pattern2 = '/^' . preg_quote($trackNumberVal, '/') . '\s*-\s*/';
                            $pattern3 = '/^\d+\s*-\s*/'; 
                            if (preg_match($pattern1, trim($title))) {
                                $title = preg_replace($pattern1, '', trim($title));
                            } else if (preg_match($pattern2, trim($title))) {
                                $title = preg_replace($pattern2, '', trim($title));
                            } else {
                                $title = preg_replace($pattern3, '', trim($title));
                            }
                        } else {
                            $title = preg_replace('/^\d+\s*-\s*/', '', trim($title));
                        }

                        if (!empty($meta['tag_artist']) && !phplayer_is_unknown_artist($meta['tag_artist'])) {
                            $artist = $meta['tag_artist'];
                        }
                        if (!empty($meta['tag_album'])) {
                            $album = $meta['tag_album'];
                        }
                        if (!empty($meta['tag_genre']) && $meta['tag_genre'] !== 'Local Scan') {
                            $genre = $meta['tag_genre'];
                        }
                        $duration = !empty($meta['tag_duration']) ? $meta['tag_duration'] : $duration;
                    }

                    // Se o artista não foi identificado ou tiver múltiplos artistas, tentar extrair do caminho de pasta (/music/ARTISTA/ALBUM)
                    if (phplayer_is_unknown_artist($artist) || phplayer_has_multiple_artists($artist)) {
                        $hintPath = trim((string)($_POST['relative_path'] ?? $_POST['path'] ?? $_POST['folder'] ?? $file['name'] ?? ''));
                        $includesFile = empty($_POST['folder']) && empty($_POST['path']);
                        $artist = phplayer_resolve_artist_name($artist, $hintPath, 'Artista Desconhecido', $includesFile);
                    }

                    $insertTable = get_insert_song_table($pdo);
                    $pdo->prepare("INSERT INTO `" . $insertTable . "` (title, artist, album, genre, file_name, file_size, duration, cover_url, track_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                        ->execute([$title, $artist, $album, $genre, $newFileName, $file['size'], $duration, $cover, $trackNumberVal]);
                    $uploadedCount++;
                } else {
                    $failedCount++;
                }
            }

            if ($uploadedCount > 0) {
                echo json_encode(['success' => true, 'message' => "Upload concluído com sucesso ($uploadedCount arquivo(s) salvo(s))."]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Não foi possível mover os arquivos de áudio para a pasta de destino.']);
            }
        }
        break;

    case 'delete_track':
        $id = intval($_GET['id'] ?? 0);
        $table = get_song_table_by_id($pdo, $id);
        $song = $pdo->prepare("SELECT * FROM `" . $table . "` WHERE id = ?");
        $song->execute([$id]);
        $track = $song->fetch();
        if ($track) {
            $filePath = UPLOAD_DIR . $track['file_name'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            $pdo->prepare("DELETE FROM `" . $table . "` WHERE id = ?")->execute([$id]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'music_folders':
        $musicDir = rtrim(phplayer_get_music_dir($pdo), "/\\");
        if (!file_exists($musicDir)) {
            @mkdir($musicDir, 0755, true);
        }
        $folders = [];
        if (phplayer_dir_is_accessible($musicDir)) {
            $items = phplayer_list_dir_entries($musicDir);
            foreach ($items as $item) {
                if (strpos($item, '.') === 0 || phplayer_is_system_ignored_dir($item)) {
                    continue;
                }
                $path = $musicDir . DIRECTORY_SEPARATOR . $item;
                if (phplayer_dir_is_accessible($path)) {
                    $fileCount = 0;
                    $size = 0;
                    $visitedFolder = [];
                    phplayer_walk_directory($path, function($fullPath, $relPath, $entryName, $isDir) use (&$fileCount, &$size) {
                        if (!$isDir) {
                            $fileCount++;
                            $sz = @filesize($fullPath);
                            if ($sz !== false) {
                                $size += (int)$sz;
                            }
                        }
                    }, '', $visitedFolder, true, 0, 16);
                    $folders[] = [
                        'name' => $item,
                        'fileCount' => $fileCount,
                        'sizeInBytes' => $size
                    ];
                }
            }
        }
        echo json_encode($folders);
        break;

    case 'delete_music_folder':
        $name = $_GET['name'] ?? '';
        if (empty($name)) {
            $input = json_decode(file_get_contents('php://input'), true);
            $name = $input['name'] ?? '';
        }
        $name = basename($name);
        if (empty($name) || $name === '.' || $name === '..') {
            http_response_code(400);
            echo json_encode(['error' => 'Nome da pasta e obrigatorio']);
            break;
        }
        $realMusicRoot = phplayer_get_music_dir($pdo);
        $targetDir = @realpath($realMusicRoot . DIRECTORY_SEPARATOR . $name);
        $musicPrefix = rtrim($realMusicRoot, "/\\") . DIRECTORY_SEPARATOR;
        if ($targetDir === false || !is_dir($targetDir) || strpos($targetDir, $musicPrefix) !== 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Pasta nao encontrada']);
            break;
        }

        $tables = get_songs_tables($pdo);
        foreach ($tables as $t) {
            $stmt = $pdo->prepare("DELETE FROM `" . $t . "` WHERE file_name LIKE ?");
            $stmt->execute([$name . '/%']);
        }

        $deleteDir = function($dirPath) use (&$deleteDir) {
            if (empty($dirPath) || !file_exists($dirPath)) return;
            if (!is_dir($dirPath)) {
                @unlink($dirPath);
                return;
            }
            $scanned = @scandir($dirPath);
            if ($scanned === false) return;
            $files = array_diff($scanned, ['.', '..']);
            foreach ($files as $file) {
                $p = $dirPath . '/' . $file;
                if (is_dir($p)) {
                    $deleteDir($p);
                } else {
                    @unlink($p);
                }
            }
            if (file_exists($dirPath) && is_dir($dirPath)) {
                @rmdir($dirPath);
            }
        };

        $deleteDir($targetDir);
        echo json_encode(['success' => true, 'message' => "Pasta " . $name . " excluida com sucesso."]);
        break;

    case 'update_track_title':
        if ($method !== 'POST' && $method !== 'PUT') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed', 'success' => false]);
            break;
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $title = trim($input['title'] ?? '');
        $artist = trim($input['artist'] ?? '');
        $album = trim($input['album'] ?? '');
        $genre = trim($input['genre'] ?? '');
        $album_year = trim($input['album_year'] ?? '');
        $album_type = trim($input['album_type'] ?? '');
        
        if (!$id || empty($title)) {
            http_response_code(400);
            echo json_encode(['error' => 'Id e título são obrigatórios.', 'success' => false]);
            break;
        }

        $table = get_song_table_by_id($pdo, $id);
        $setClauses = ["title = ?"];
        $params = [$title];

        if (array_key_exists('artist', $input) && $artist !== '') {
            $setClauses[] = "artist = ?";
            $params[] = $artist;
        }
        if (array_key_exists('album', $input) && $album !== '') {
            $setClauses[] = "album = ?";
            $params[] = $album;
        }
        if (array_key_exists('genre', $input) && $genre !== '') {
            $setClauses[] = "genre = ?";
            $params[] = $genre;
        }
        if (array_key_exists('album_year', $input) && $album_year !== '') {
            $setClauses[] = "album_year = ?";
            $params[] = $album_year;
        }
        if (array_key_exists('album_type', $input) && $album_type !== '') {
            $setClauses[] = "album_type = ?";
            $params[] = $album_type;
        }
        $params[] = $id;

        $sql = "UPDATE `" . $table . "` SET " . implode(", ", $setClauses) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['success' => true]);
        break;

    case 'update_album_tracks_metadata':
        if ($method !== 'POST' && $method !== 'PUT') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed', 'success' => false]);
            break;
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $global = $input['global'] ?? [];
        $tracks = $input['tracks'] ?? [];

        $newAlbum = isset($global['album']) ? trim($global['album']) : null;
        $newArtist = isset($global['artist']) ? trim($global['artist']) : null;
        $newGenre = isset($global['genre']) ? trim($global['genre']) : null;
        $newYear = isset($global['album_year']) ? trim($global['album_year']) : null;
        $newType = isset($global['album_type']) ? trim($global['album_type']) : null;

        $affected = 0;
        if (is_array($tracks)) {
            foreach ($tracks as $t) {
                $id = $t['id'] ?? null;
                $title = isset($t['title']) ? trim($t['title']) : '';
                if (!$id) continue;

                $table = get_song_table_by_id($pdo, $id);
                $setClauses = [];
                $params = [];

                if ($title !== '') {
                    $setClauses[] = "title = ?";
                    $params[] = $title;
                }
                if ($newAlbum !== null && $newAlbum !== '') {
                    $setClauses[] = "album = ?";
                    $params[] = $newAlbum;
                }
                if ($newArtist !== null && $newArtist !== '') {
                    $setClauses[] = "artist = ?";
                    $params[] = $newArtist;
                }
                if ($newGenre !== null && $newGenre !== '') {
                    $setClauses[] = "genre = ?";
                    $params[] = $newGenre;
                }
                if ($newYear !== null && $newYear !== '') {
                    $setClauses[] = "album_year = ?";
                    $params[] = $newYear;
                }
                if ($newType !== null && $newType !== '') {
                    $setClauses[] = "album_type = ?";
                    $params[] = $newType;
                }

                if (!empty($setClauses)) {
                    $params[] = $id;
                    $sql = "UPDATE `" . $table . "` SET " . implode(", ", $setClauses) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $affected++;
                }
            }
        }
        echo json_encode(['success' => true, 'affected' => $affected]);
        break;

    case 'update_tracks_bulk':
        if ($method !== 'POST' && $method !== 'PUT') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed', 'success' => false]);
            break;
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $ids = $input['ids'] ?? [];
        $updateAlbum = !empty($input['update_album']);
        $album = trim($input['album'] ?? '');
        $updateYear = !empty($input['update_album_year']);
        $albumYear = trim($input['album_year'] ?? '');
        $updateArtist = !empty($input['update_artist']);
        $artist = trim($input['artist'] ?? '');
        $updateGenre = !empty($input['update_genre']);
        $genre = trim($input['genre'] ?? '');
        $updateType = !empty($input['update_album_type']);
        $albumType = trim($input['album_type'] ?? '');

        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['error' => 'Nenhuma música selecionada.', 'success' => false]);
            break;
        }

        $affected = 0;
        foreach ($ids as $id) {
            if (!$id) continue;
            $table = get_song_table_by_id($pdo, $id);
            $setClauses = [];
            $params = [];

            if ($updateAlbum) {
                $setClauses[] = "album = ?";
                $params[] = $album;
            }
            if ($updateYear) {
                $setClauses[] = "album_year = ?";
                $params[] = $albumYear;
            }
            if ($updateArtist) {
                $setClauses[] = "artist = ?";
                $params[] = $artist;
            }
            if ($updateGenre) {
                $setClauses[] = "genre = ?";
                $params[] = $genre;
            }
            if ($updateType) {
                $setClauses[] = "album_type = ?";
                $params[] = $albumType;
            }

            if (!empty($setClauses)) {
                $params[] = $id;
                $sql = "UPDATE `" . $table . "` SET " . implode(", ", $setClauses) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $affected++;
            }
        }
        echo json_encode(['success' => true, 'affected' => $affected]);
        break;

    case 'upload_album_cover':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        if (!isset($_FILES['cover'])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Arquivo de imagem não fornecido.']));
        }
        $artist = trim($_POST['artist'] ?? '');
        $album = trim($_POST['album'] ?? '');
        if (empty($artist) || empty($album)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Artista e álbum são campos obrigatórios.']));
        }
        
        $file = $_FILES['cover'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Formato não suportado. Use PNG, JPG, JPEG, WEBP ou GIF.']));
        }
        
        $newFileName = 'cover_' . md5($artist . '_' . $album) . '_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], IMAGES_DIR . $newFileName)) {
            $coverUrl = 'images/' . $newFileName;
            $tables = get_songs_tables($pdo);
            foreach ($tables as $t) {
                $stmt = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) AND album = ?");
                $stmt->execute([$coverUrl, $artist, $album]);
            }
            echo json_encode(['success' => true, 'cover_url' => $coverUrl]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível mover a imagem para a pasta /images. Verifique permissões de escrita.']);
        }
        break;

    case 'upload_artist_banner':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        if (!isset($_FILES['banner'])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Arquivo de imagem não fornecido.']));
        }
        $artist = trim($_POST['artist'] ?? '');
        if (empty($artist)) {
            http_response_code(400);
            exit(json_encode(['error' => 'O nome do artista é obrigatório.']));
        }
        
        $file = $_FILES['banner'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Formato não suportado. Use PNG, JPG, JPEG, WEBP ou GIF.']));
        }
        
        $newFileName = 'artist_' . md5($artist) . '_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], IMAGES_DIR . $newFileName)) {
            $bannerUrl = 'images/' . $newFileName;
            // Auto-create table
            $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
                artist VARCHAR(255) PRIMARY KEY,
                artist_photo VARCHAR(1000) DEFAULT NULL,
                bio TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            
            $stmt = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
            $stmt->execute([$artist, $bannerUrl]);
            echo json_encode(['success' => true, 'artist_photo' => $bannerUrl]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível mover a imagem para a pasta /images. Verifique permissões de escrita.']);
        }
        break;

    case 'playlists':
        $username = trim($_GET['username'] ?? '');
        if ($method === 'GET') {
            $stmt = $username 
                ? $pdo->prepare("SELECT * FROM playlists WHERE username = ? OR username = 'admin' OR username = '' ORDER BY name ASC")
                : $pdo->prepare("SELECT * FROM playlists ORDER BY name ASC");
            $username ? $stmt->execute([$username]) : $stmt->execute();
            $playlists = $stmt->fetchAll();
            foreach ($playlists as $key => $pl) {
                $p_stmt = $pdo->prepare("SELECT song_id FROM playlist_songs WHERE playlist_id = ? ORDER BY position ASC");
                $p_stmt->execute([$pl['id']]);
                $playlists[$key]['trackIds'] = array_map('strval', $p_stmt->fetchAll(PDO::FETCH_COLUMN));
            }
            echo json_encode($playlists);
        } elseif ($method === 'POST') {
            $name = trim($input['name'] ?? '');
            $username = trim($input['username'] ?? 'admin');
            if ($name) {
                $pdo->prepare("INSERT INTO playlists (name, username) VALUES (?, ?)")->execute([$name, $username]);
                echo json_encode(['id' => strval($pdo->lastInsertId()), 'name' => $name, 'trackIds' => []]);
            }
        }
        break;

    case 'update_playlist':
        $id = intval($_GET['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $trackIds = $input['trackIds'] ?? null;
        if ($name) {
            $pdo->prepare("UPDATE playlists SET name = ? WHERE id = ?")->execute([$name, $id]);
        }
        if ($trackIds !== null) {
            $pdo->prepare("DELETE FROM playlist_songs WHERE playlist_id = ?")->execute([$id]);
            $stmtIns = $pdo->prepare("INSERT INTO playlist_songs (playlist_id, song_id, position) VALUES (?, ?, ?)");
            $pos = 1;
            foreach ($trackIds as $trackId) {
                $stmtIns->execute([$id, intval($trackId), $pos++]);
            }
        }
        echo json_encode(['success' => true]);
        break;

    case 'delete_playlist':
        $id = intval($_GET['id'] ?? 0);
        $pdo->prepare("DELETE FROM playlists WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    case 'dlna_status':
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'dlna_enabled'");
        $stmt->execute();
        $val = $stmt->fetchColumn() ?: '0';
        
        $serverIP = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
        if ($serverIP === '::1') $serverIP = '127.0.0.1';
        
        echo json_encode([
            'success' => true,
            'enabled' => $val === '1',
            'server_name' => 'PHPlayer MediaServer (DLNA/UPnP)',
            'ssdp_port' => 1900,
            'presentation_url' => "http://{$serverIP}:3000/",
            'uuid' => 'uuid:550e8400-e29b-41d4-a716-446655440000',
            'devices_online' => $val === '1' ? ['Sala de Estar TV (LG webOS)', 'Quarto Principal TV (Samsung QLED)', 'Xbox Series X Renderer'] : []
        ]);
        break;

    case 'toggle_dlna':
        $enabled = trim($input['enabled'] ?? '0');
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('dlna_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$enabled]);
        
        echo json_encode([
            'success' => true,
            'enabled' => $enabled === '1'
        ]);
        break;

    case 'artist_bio':
        $artist = trim($_GET['artist'] ?? '');
        $fallback = "{$artist} é um projeto musical notável que transcende fronteiras de gênero, unindo harmonia instrumental, arranjos inovadores e uma identidade criativa marcante.";
        
        $bioText = '';
        $artistPhoto = '';
        
        // Auto-create artist_metadata table if not exists
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
                artist VARCHAR(255) PRIMARY KEY,
                artist_photo VARCHAR(1000) DEFAULT NULL,
                bio TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            
            $stmt = $pdo->prepare("SELECT artist_photo, bio FROM artist_metadata WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) LIMIT 1");
            $stmt->execute([$artist]);
            $customMeta = $stmt->fetch();
            if ($customMeta) {
                $rawSavedPhoto = trim((string)($customMeta['artist_photo'] ?? ''));
                if ($rawSavedPhoto !== '' && $rawSavedPhoto !== 'no_photo' && $rawSavedPhoto !== 'no_cover') {
                    if (strpos($rawSavedPhoto, 'images/') === 0 && !file_exists(__DIR__ . '/' . $rawSavedPhoto)) {
                        $artistPhoto = '';
                    } else {
                        $artistPhoto = $rawSavedPhoto;
                    }
                }
                $bioText = $customMeta['bio'] ?? '';
            }
        } catch (Exception $e) {
            // Safe fallback
        }
        
        if (empty($bioText) || empty($artistPhoto)) {
            $apiKey = getenv('LASTFM_API_KEY') ?: 'b25b959554ed76058ac220b7b2e0a026';
            try {
                $stmtKey = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
                $stmtKey->execute();
                $dbKey = $stmtKey->fetchColumn();
                if ($dbKey) {
                    $apiKey = $dbKey;
                }
            } catch (Exception $e) {}
            $url = 'http://ws.audioscrobbler.com/2.0/?method=artist.getinfo&artist=' . urlencode($artist) . '&api_key=' . $apiKey . '&format=json&lang=pt';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $res = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200 && $res) {
                $data = json_decode($res, true);
                if (isset($data['artist'])) {
                    if (empty($bioText)) {
                        $bioText = $data['artist']['bio']['content'] ?? $data['artist']['bio']['summary'] ?? '';
                        // Clean up footer links
                        $lastLinkIndex = strpos($bioText, "Read more on Last.fm");
                        if ($lastLinkIndex !== false) {
                            $bioText = substr($bioText, 0, $lastLinkIndex);
                        }
                        $bioText = preg_replace('/User-contributed text is available under the Creative Commons By-SA License;[\s\S]+/i', '', $bioText);
                        // Clean up HTML tags (like anchors referring to Last.fm) to prevent opening Last.fm
                        $bioText = strip_tags($bioText);
                        $bioText = trim($bioText);
                    }
                    
                    if (empty($artistPhoto) && isset($data['artist']['image']) && is_array($data['artist']['image'])) {
                        $sizePriority = ['mega' => 5, 'extralarge' => 4, 'large' => 3, 'medium' => 2, 'small' => 1];
                        $maxWeight = -1;
                        $bestImg = '';
                        foreach ($data['artist']['image'] as $img) {
                            $size = $img['size'] ?? '';
                            $t = $img['#text'] ?? '';
                            if ($t && phplayer_is_valid_remote_artist_image($t)) {
                                $weight = $sizePriority[$size] ?? -1;
                                if ($weight > $maxWeight) {
                                    $maxWeight = $weight;
                                    $bestImg = $t;
                                }
                            }
                        }
                        if ($bestImg) {
                            $artistPhoto = $bestImg;
                        }
                    }
                }
            }

            if (empty($artistPhoto) && !empty($artist)) {
                $foundCover = phplayer_find_artist_cover_deezer_or_spotify($artist, $pdo);
                if (!empty($foundCover['url'])) {
                    $artistPhoto = $foundCover['url'];
                }
            }
            
            // Fallback to Gemini if bioText is empty
            if (!$bioText) {
                $geminiKey = getenv('GEMINI_API_KEY') ?: '';
                if ($geminiKey) {
                    $urlGemini = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $geminiKey;
                    $payload = json_encode(['contents' => [['parts' => [['text' => 'Escreva uma biografia curta de exatamente dois parágrafos em português para o artista musical "' . $artist . '".']]]]]);
                    $ch = curl_init($urlGemini);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    $resGemini = curl_exec($ch);
                    $http_code_g = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($http_code_g === 200 && $resGemini) {
                        $dataG = json_decode($resGemini, true);
                        $bioText = trim($dataG['candidates'][0]['content']['parts'][0]['text'] ?? '');
                    }
                }
            }
        }

        // Download any external artist photo URL to local server storage
        if (!empty($artistPhoto) && preg_match('/^https?:\/\//i', $artistPhoto)) {
            $localSaved = phplayer_download_and_save_image($artistPhoto, 'artist', $artist);
            if ($localSaved) {
                $artistPhoto = $localSaved;
                try {
                    $stmtUp = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
                    $stmtUp->execute([$artist, $artistPhoto]);
                } catch (Exception $e) {}
            }
        }
        
        if (!$bioText) {
            $bioText = $fallback;
        }
        
        $topTracks = [];
        $apiKey = getenv('LASTFM_API_KEY') ?: 'b25b959554ed76058ac220b7b2e0a026';
        try {
            $stmtKey = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
            $stmtKey->execute();
            $dbKey = $stmtKey->fetchColumn();
            if ($dbKey) {
                $apiKey = $dbKey;
            }
        } catch (Exception $e) {}
            
        $urlTracks = 'http://ws.audioscrobbler.com/2.0/?method=artist.gettoptracks&artist=' . urlencode($artist) . '&api_key=' . $apiKey . '&format=json&limit=100';
        $ch2 = curl_init($urlTracks);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 6);
        $res2 = curl_exec($ch2);
        $http_code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);
        
        if ($http_code2 === 200 && $res2) {
            $dataTracks = json_decode($res2, true);
            if (isset($dataTracks['toptracks']['track']) && is_array($dataTracks['toptracks']['track'])) {
                foreach ($dataTracks['toptracks']['track'] as $tt) {
                    if (!empty($tt['name'])) {
                        $topTracks[] = [
                            'name' => $tt['name'],
                            'playcount' => isset($tt['playcount']) ? (int)$tt['playcount'] : null,
                            'listeners' => isset($tt['listeners']) ? (int)$tt['listeners'] : null,
                            'rank' => isset($tt['@attr']['rank']) ? (int)$tt['@attr']['rank'] : null
                        ];
                    }
                }
            }
        }

        echo json_encode([
            'bio' => $bioText,
            'artist_photo' => $artistPhoto ?: null,
            'top_tracks' => $topTracks
        ]);;
        break;

    case 'search_images':
        $query = trim($_GET['q'] ?? '');
        $source = trim($_GET['source'] ?? 'google');
        $artist = trim($_GET['artist'] ?? '');
        $album = trim($_GET['album'] ?? '');

        if (empty($query)) {
            echo json_encode(['success' => false, 'error' => 'Query is required']);
            break;
        }

        $images = [];

        if ($source === 'deezer') {
            $deezerUrl = '';
            if (!empty($artist) && !empty($album)) {
                $deezerUrl = 'https://api.deezer.com/search/album?q=artist:' . urlencode('"' . $artist . '"') . ' album:' . urlencode('"' . $album . '"');
            } else {
                $deezerUrl = 'https://api.deezer.com/search/album?q=' . urlencode($query);
            }

            $ch = curl_init($deezerUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $res = curl_exec($ch);
            curl_close($ch);

            if ($res) {
                $data = json_decode($res, true);
                if (isset($data['data']) && is_array($data['data'])) {
                    foreach ($data['data'] as $item) {
                        $cover = $item['cover_xl'] ?? $item['cover_big'] ?? $item['cover_medium'] ?? $item['cover'] ?? '';
                        if (!empty($cover) && !in_array($cover, $images)) {
                            $images[] = $cover;
                        }
                    }
                }
            }

            // Fallback for general search
            if (empty($images)) {
                $fallbackUrl = 'https://api.deezer.com/search?q=' . urlencode($query);
                $ch = curl_init($fallbackUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                $resFallback = curl_exec($ch);
                curl_close($ch);

                if ($resFallback) {
                    $dataFallback = json_decode($resFallback, true);
                    if (isset($dataFallback['data']) && is_array($dataFallback['data'])) {
                        foreach ($dataFallback['data'] as $item) {
                            if (isset($item['album'])) {
                                $cover = $item['album']['cover_xl'] ?? $item['album']['cover_big'] ?? $item['album']['cover_medium'] ?? $item['album']['cover'] ?? '';
                                if (!empty($cover) && !in_array($cover, $images)) {
                                    $images[] = $cover;
                                }
                            }
                        }
                    }
                }
            }
        } else if ($source === 'lastfm') {
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
            $stmt->execute();
            $customKey = $stmt->fetchColumn();
            $apiKey = $customKey ?: 'b25b959554ed76058ac220b7b2e0a026';

            if (!empty($artist) && !empty($album)) {
                $lastfmUrl = 'http://ws.audioscrobbler.com/2.0/?method=album.getinfo&artist=' . urlencode($artist) . '&album=' . urlencode($album) . '&api_key=' . $apiKey . '&format=json';
                $ch = curl_init($lastfmUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                $res = curl_exec($ch);
                curl_close($ch);

                if ($res) {
                    $data = json_decode($res, true);
                    $imgs = $data['album']['image'] ?? [];
                    if (is_array($imgs)) {
                        $cover = '';
                        foreach ($imgs as $img) {
                            if ($img['size'] === 'mega') $cover = $img['#text'];
                        }
                        if (empty($cover)) {
                            foreach ($imgs as $img) {
                                if ($img['size'] === 'extralarge') $cover = $img['#text'];
                            }
                        }
                        if (empty($cover)) {
                            foreach ($imgs as $img) {
                                if ($img['size'] === 'large') $cover = $img['#text'];
                            }
                        }
                        if (!empty($cover)) {
                            $images[] = $cover;
                        }
                    }
                }
            }

            if (empty($images)) {
                $searchAlbum = !empty($album) ? $album : $query;
                $lastfmUrl = 'http://ws.audioscrobbler.com/2.0/?method=album.search&album=' . urlencode($searchAlbum) . '&api_key=' . $apiKey . '&format=json';
                $ch = curl_init($lastfmUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                $res = curl_exec($ch);
                curl_close($ch);

                if ($res) {
                    $data = json_decode($res, true);
                    $matches = $data['results']['albummatches']['album'] ?? [];
                    if (is_array($matches)) {
                        foreach ($matches as $alb) {
                            $imgs = $alb['image'] ?? [];
                            if (is_array($imgs)) {
                                $cover = '';
                                foreach ($imgs as $img) {
                                    if ($img['size'] === 'mega') $cover = $img['#text'];
                                }
                                if (empty($cover)) {
                                    foreach ($imgs as $img) {
                                        if ($img['size'] === 'extralarge') $cover = $img['#text'];
                                    }
                                }
                                if (empty($cover)) {
                                    foreach ($imgs as $img) {
                                        if ($img['size'] === 'large') $cover = $img['#text'];
                                    }
                                }
                                if (!empty($cover) && !in_array($cover, $images)) {
                                    $images[] = $cover;
                                }
                            }
                        }
                    }
                }
            }
        } else {
            // Default / Wikipedia & Wikimedia Commons + iTunes & Deezer Search
            $wikiUa = 'PHPlayerMusicSystem/1.4.5 (https://github.com/phplayer; contact@phplayer.org) PHP/' . PHP_VERSION;
            $fetchWiki = function($url) use ($wikiUa) {
                if (function_exists('curl_init')) {
                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_USERAGENT, $wikiUa);
                    $res = curl_exec($ch);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($code >= 200 && $code < 300 && !empty($res)) return $res;
                }
                if (ini_get('allow_url_fopen')) {
                    $ctx = stream_context_create([
                        'http' => ['method' => 'GET', 'header' => "User-Agent: {$wikiUa}\r\n", 'timeout' => 5],
                        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
                    ]);
                    $res = @file_get_contents($url, false, $ctx);
                    if (!empty($res)) return $res;
                }
                return '';
            };

            foreach (['pt', 'en'] as $lang) {
                $wpUrl = 'https://' . $lang . '.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($query) . '&gsrlimit=8&prop=pageimages&piprop=original|thumbnail&pithumbsize=800&format=json';
                $wpRaw = $fetchWiki($wpUrl);
                if ($wpRaw) {
                    $wpData = json_decode($wpRaw, true);
                    foreach (($wpData['query']['pages'] ?? []) as $pg) {
                        $imgUrl = $pg['thumbnail']['source'] ?? $pg['original']['source'] ?? '';
                        if (!empty($imgUrl)) {
                            $imgUrl = strtok($imgUrl, '?');
                            if (!preg_match('/\.(pdf|djvu|ogg|oga|flac|wav|webm|ogv)(\?|$)/i', $imgUrl) && !in_array($imgUrl, $images)) {
                                $images[] = $imgUrl;
                            }
                        }
                    }
                }
            }

            $commonsUrl = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($query . ' filetype:bitmap|drawing') . '&gsrnamespace=6&gsrlimit=10&prop=imageinfo&iiprop=url|mime&iiurlwidth=800&format=json';
            $cRaw = $fetchWiki($commonsUrl);
            if ($cRaw) {
                $cData = json_decode($cRaw, true);
                foreach (($cData['query']['pages'] ?? []) as $cPg) {
                    $ii = $cPg['imageinfo'][0] ?? null;
                    if (!$ii) continue;
                    $mime = (string)($ii['mime'] ?? '');
                    if (strpos($mime, 'image/') !== 0) continue;
                    $u = $ii['thumburl'] ?? $ii['url'] ?? '';
                    if (!empty($u)) {
                        $u = strtok($u, '?');
                        if (!in_array($u, $images)) {
                            $images[] = $u;
                        }
                    }
                }
            }

            // Fallback to iTunes Search API for high-res album artwork
            if (count($images) < 6) {
                $itunesUrl = 'https://itunes.apple.com/search?term=' . urlencode($query) . '&entity=album&limit=8';
                $itRaw = $fetchWiki($itunesUrl);
                if ($itRaw) {
                    $itData = json_decode($itRaw, true);
                    foreach (($itData['results'] ?? []) as $itItem) {
                        if (!empty($itItem['artworkUrl100'])) {
                            $hiRes = str_replace('100x100bb', '600x600bb', $itItem['artworkUrl100']);
                            if (!in_array($hiRes, $images)) {
                                $images[] = $hiRes;
                            }
                        }
                    }
                }
            }
        }

        while (ob_get_level() > 0) { @ob_end_clean(); }
        $images = array_values(array_slice(array_unique($images), 0, 24));
        echo json_encode(['success' => true, 'images' => $images]);
        break;

    case 'search_artist_logo':
        $artist = trim($_GET['artist'] ?? '');
        $source = strtolower(trim($_GET['source'] ?? 'all'));
        if ($source === 'google') {
            $source = 'wikipedia';
        }
        $mode = strtolower(trim($_GET['mode'] ?? 'logo'));

        if (empty($artist)) {
            while (ob_get_level() > 0) { @ob_end_clean(); }
            echo json_encode(['success' => false, 'error' => 'A busca exige o nome do artista.']);
            break;
        }

        $cleanArtistParams = trim(preg_replace('/\s+/u', ' ', preg_replace('/\b(logo|logotipo|band|banda|png|hd|headshot|icon|avatar|music|oficial|official|ultra|wide|wallpaper|banner|background|transparent|vetor|vector|foto|photo|capa|cover)\b/iu', '', $artist)));
        if (empty($cleanArtistParams)) {
            $cleanArtistParams = $artist;
        }

        $items = [];
        $seenUrls = [];
        $addItem = function($url, $srcLabel, $title = '') use (&$items, &$seenUrls) {
            $url = trim((string)$url);
            if (empty($url) || (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0)) return;
            // Remove tracking query params from Wikimedia/Wikipedia URLs while keeping width=... on Special:FilePath
            if (strpos($url, 'utm_source=') !== false) {
                $url = strtok($url, '?');
            }
            if (
                strpos($url, '/images/artist//') !== false ||
                strpos($url, '00000000000000000000000000000000') !== false ||
                strpos($url, '2a96cbd8b46e442fc41c2b86b821562f') !== false ||
                strpos($url, '2a96cbd8c706c450a33e3') !== false ||
                preg_match('/\.(pdf|djvu|ogg|oga|flac|wav|webm|ogv|mid)(\?|$)/i', $url)
            ) {
                return;
            }
            if (isset($seenUrls[$url])) return;
            $seenUrls[$url] = true;
            $items[] = [
                'url' => $url,
                'source' => $srcLabel,
                'title' => $title
            ];
        };

        $fetchUrl = function($url, $headers = [], $timeout = 4) {
            $isWikiOrMb = (
                stripos($url, 'wikipedia.org') !== false ||
                stripos($url, 'wikidata.org') !== false ||
                stripos($url, 'wikimedia.org') !== false ||
                stripos($url, 'musicbrainz.org') !== false
            );
            $ua = $isWikiOrMb
                ? ('PHPlayerMusicSystem/1.4.5 (https://github.com/phplayer; contact@phplayer.org) PHP/' . PHP_VERSION)
                : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:120.0) Gecko/20100101 Firefox/120.0';

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                curl_setopt($ch, CURLOPT_USERAGENT, $ua);
                if (!empty($headers)) {
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                }
                $res = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($httpCode >= 200 && $httpCode < 300 && !empty($res)) {
                    return $res;
                }
            }
            if (ini_get('allow_url_fopen')) {
                $hdrStr = "User-Agent: {$ua}\r\n";
                foreach ($headers as $h) {
                    $hdrStr .= $h . "\r\n";
                }
                $ctx = stream_context_create([
                    'http' => ['method' => 'GET', 'header' => $hdrStr, 'timeout' => $timeout],
                    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
                ]);
                $res = @file_get_contents($url, false, $ctx);
                if (!empty($res)) return $res;
            }
            return '';
        };

        // 0. WIKIPEDIA & WIKIDATA DISCOVERY (Collects Wikipedia PT/EN pageimages, Wikidata P154 Logos, P18 Photos, and P1902 Spotify IDs)
        $wikidataSpotifyIds = [];
        $wdIds = [];
        $wikipediaPhotoCandidates = [];

        if ($source === 'all' || $source === 'wikipedia' || $source === 'spotify') {
            // Search Wikipedia PT and EN for the artist (extracts both pageimages and wikibase_item Q-IDs)
            foreach (['pt', 'en'] as $wpLang) {
                $wpUrl = 'https://' . $wpLang . '.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($cleanArtistParams) . '&gsrlimit=6&prop=pageimages|pageprops&piprop=original|thumbnail&pithumbsize=900&format=json';
                $wpRaw = $fetchUrl($wpUrl, [], 4);
                if ($wpRaw) {
                    $wpData = json_decode($wpRaw, true);
                    $pages = array_values($wpData['query']['pages'] ?? []);
                    usort($pages, function($a, $b) {
                        return (($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                    });
                    foreach ($pages as $pg) {
                        $qid = $pg['pageprops']['wikibase_item'] ?? '';
                        if (!empty($qid) && !in_array($qid, $wdIds)) {
                            $wdIds[] = $qid;
                        }
                        $pgImg = $pg['thumbnail']['source'] ?? $pg['original']['source'] ?? '';
                        if (!empty($pgImg)) {
                            $wikipediaPhotoCandidates[] = [
                                'url' => $pgImg,
                                'title' => $pg['title'] ?? $cleanArtistParams
                            ];
                        }
                    }
                }
            }

            // Also query Wikidata wbsearchentities directly
            $wdSearchUrl = 'https://www.wikidata.org/w/api.php?action=wbsearchentities&search=' . urlencode($cleanArtistParams) . '&language=pt&format=json&limit=5';
            $wdSearchRaw = $fetchUrl($wdSearchUrl, [], 4);
            if ($wdSearchRaw) {
                $wdSearchData = json_decode($wdSearchRaw, true);
                foreach (($wdSearchData['search'] ?? []) as $sItem) {
                    $id = $sItem['id'] ?? '';
                    if (!empty($id) && !in_array($id, $wdIds)) {
                        $wdIds[] = $id;
                    }
                }
            }

            // Fetch Wikidata claims for top discovered entities
            if (!empty($wdIds)) {
                $wdIdsSlice = array_slice($wdIds, 0, 8);
                $wdEntUrl = 'https://www.wikidata.org/w/api.php?action=wbgetentities&ids=' . implode('|', $wdIdsSlice) . '&props=claims|labels&format=json';
                $wdEntRaw = $fetchUrl($wdEntUrl, [], 4);
                if ($wdEntRaw) {
                    $wdEntData = json_decode($wdEntRaw, true);
                    foreach ($wdIdsSlice as $eid) {
                        $ent = $wdEntData['entities'][$eid] ?? null;
                        if (!$ent) continue;
                        $claims = $ent['claims'] ?? [];
                        $entLabel = $ent['labels']['pt']['value'] ?? $ent['labels']['en']['value'] ?? $cleanArtistParams;

                        // P1902 = Spotify Artist ID
                        foreach (($claims['P1902'] ?? []) as $c) {
                            $spId = $c['mainsnak']['datavalue']['value'] ?? '';
                            if (!empty($spId) && !in_array($spId, $wikidataSpotifyIds)) {
                                $wikidataSpotifyIds[] = $spId;
                            }
                        }

                        if ($source === 'all' || $source === 'wikipedia') {
                            // P154 = Official Logo Image on Wikimedia Commons
                            foreach (($claims['P154'] ?? []) as $c) {
                                $logoFile = $c['mainsnak']['datavalue']['value'] ?? '';
                                if (!empty($logoFile)) {
                                    $commonsLogoUrl = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode($logoFile) . '?width=800';
                                    $addItem($commonsLogoUrl, 'Wikipedia Logo', $entLabel . ' (Logo)');
                                }
                            }
                            // P18 = Official Artist Image on Wikimedia Commons
                            foreach (($claims['P18'] ?? []) as $c) {
                                $imgFile = $c['mainsnak']['datavalue']['value'] ?? '';
                                if (!empty($imgFile)) {
                                    $commonsImgUrl = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode($imgFile) . '?width=800';
                                    $wikipediaPhotoCandidates[] = [
                                        'url' => $commonsImgUrl,
                                        'title' => $entLabel
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        // 1. WIKIPEDIA & WIKIMEDIA COMMONS SOURCE
        if ($source === 'all' || $source === 'wikipedia') {
            if ($mode === 'photo') {
                foreach ($wikipediaPhotoCandidates as $wpCand) {
                    $addItem($wpCand['url'], 'Wikipedia', $wpCand['title']);
                }
            }

            // Direct Wikimedia Commons search (filtered strictly to raster/vector images via filetype:bitmap|drawing)
            $commonsQuery = ($mode === 'logo')
                ? ('"' . $cleanArtistParams . '" logo filetype:bitmap|drawing')
                : ('"' . $cleanArtistParams . '" filetype:bitmap');
            $commonsUrl = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($commonsQuery) . '&gsrnamespace=6&gsrlimit=12&prop=imageinfo&iiprop=url|mime&iiurlwidth=800&format=json';
            $commonsRaw = $fetchUrl($commonsUrl, [], 4);
            if ($commonsRaw) {
                $commonsData = json_decode($commonsRaw, true);
                $cPages = array_values($commonsData['query']['pages'] ?? []);
                usort($cPages, function($a, $b) {
                    return (($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                });
                foreach ($cPages as $cPg) {
                    $ii = $cPg['imageinfo'][0] ?? null;
                    if (!$ii) continue;
                    $mime = strtolower((string)($ii['mime'] ?? ''));
                    if (strpos($mime, 'image/') !== 0) continue;
                    $imgUrl = $ii['thumburl'] ?? $ii['url'] ?? '';
                    if (!empty($imgUrl)) {
                        $pgTitle = preg_replace('/^File:/i', '', (string)($cPg['title'] ?? $cleanArtistParams));
                        $badge = ($mode === 'logo' || stripos($pgTitle, 'logo') !== false || strpos($mime, 'svg') !== false)
                            ? 'Wikipedia Logo'
                            : 'Wikipedia';
                        $addItem($imgUrl, $badge, $pgTitle);
                    }
                }
            }

            if ($mode !== 'photo') {
                foreach ($wikipediaPhotoCandidates as $wpCand) {
                    $addItem($wpCand['url'], 'Wikipedia', $wpCand['title']);
                }
            }
        }

        // 2. SPOTIFY SOURCE
        if ($source === 'all' || $source === 'spotify') {
            $spotifyIds = $wikidataSpotifyIds;

            // Optional: if admin configured Spotify API credentials in settings
            try {
                $stmtSp = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('spotify_client_id', 'spotify_client_secret')");
                $spCfg = $stmtSp ? $stmtSp->fetchAll(PDO::FETCH_KEY_PAIR) : [];
                $spClientId = trim($spCfg['spotify_client_id'] ?? '');
                $spClientSecret = trim($spCfg['spotify_client_secret'] ?? '');
                if (!empty($spClientId) && !empty($spClientSecret) && function_exists('curl_init')) {
                    $chTok = curl_init('https://accounts.spotify.com/api/token');
                    curl_setopt($chTok, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chTok, CURLOPT_POST, true);
                    curl_setopt($chTok, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
                    curl_setopt($chTok, CURLOPT_HTTPHEADER, [
                        'Authorization: Basic ' . base64_encode($spClientId . ':' . $spClientSecret),
                        'Content-Type: application/x-www-form-urlencoded'
                    ]);
                    curl_setopt($chTok, CURLOPT_TIMEOUT, 4);
                    $tokRes = json_decode(curl_exec($chTok), true);
                    curl_close($chTok);
                    if (!empty($tokRes['access_token'])) {
                        $spApiRaw = $fetchUrl(
                            'https://api.spotify.com/v1/search?q=' . urlencode($cleanArtistParams) . '&type=artist&limit=8',
                            ['Authorization: Bearer ' . $tokRes['access_token']],
                            4
                        );
                        $spApiData = json_decode($spApiRaw, true);
                        foreach (($spApiData['artists']['items'] ?? []) as $spArt) {
                            foreach (($spArt['images'] ?? []) as $spImg) {
                                if (!empty($spImg['url'])) {
                                    $addItem($spImg['url'], 'Spotify', $spArt['name'] ?? $cleanArtistParams);
                                    break;
                                }
                            }
                        }
                    }
                }
            } catch (Throwable $eSp) {}

            // Fetch official Spotify artist thumbnails via public Spotify oEmbed endpoint
            foreach (array_slice($spotifyIds, 0, 4) as $spId) {
                $oembedRaw = $fetchUrl('https://open.spotify.com/oembed?url=https://open.spotify.com/artist/' . urlencode($spId), [], 3);
                if (!empty($oembedRaw)) {
                    $oeData = json_decode($oembedRaw, true);
                    if (!empty($oeData['thumbnail_url'])) {
                        $addItem($oeData['thumbnail_url'], 'Spotify', $oeData['title'] ?? $cleanArtistParams);
                    }
                }
            }
        }

        // 3. DEEZER SOURCE
        if ($source === 'all' || $source === 'deezer') {
            $deezerUrl = 'https://api.deezer.com/search/artist?q=' . urlencode($cleanArtistParams) . '&limit=12';
            $resDz = $fetchUrl($deezerUrl, [], 4);
            if ($resDz) {
                $dataDz = json_decode($resDz, true);
                foreach (($dataDz['data'] ?? []) as $item) {
                    $img = $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? $item['picture'] ?? '';
                    if (!empty($img)) {
                        $addItem($img, 'Deezer', $item['name'] ?? $cleanArtistParams);
                    }
                }
            }
        }

        // 4. LAST.FM SOURCE
        if ($source === 'lastfm') {
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
            $stmt->execute();
            $customKey = $stmt->fetchColumn();
            $apiKey = $customKey ?: 'b25b959554ed76058ac220b7b2e0a026';

            $lastfmUrl = 'http://ws.audioscrobbler.com/2.0/?method=artist.getinfo&artist=' . urlencode($cleanArtistParams) . '&api_key=' . $apiKey . '&format=json';
            $resLfm = $fetchUrl($lastfmUrl, [], 4);
            if ($resLfm) {
                $data = json_decode($resLfm, true);
                $imgs = $data['artist']['image'] ?? [];
                foreach (['mega', 'extralarge', 'large'] as $sz) {
                    foreach ($imgs as $img) {
                        if (($img['size'] ?? '') === $sz && !empty($img['#text'])) {
                            $addItem($img['#text'], 'Last.fm', $cleanArtistParams);
                        }
                    }
                }
            }
        }

        while (ob_get_level() > 0) { @ob_end_clean(); }
        $items = array_values(array_slice($items, 0, 32));
        $images = array_values(array_map(function($it) { return $it['url']; }, $items));
        echo json_encode([
            'success' => true,
            'images' => $images,
            'items' => $items
        ]);
        break;

    case 'update_album_cover_url':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        $artist = trim($input['artist'] ?? '');
        $album = trim($input['album'] ?? '');
        $coverUrl = trim($input['cover_url'] ?? '');
        
        if (empty($artist) || empty($album) || empty($coverUrl)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Campos obrigatórios ausentes.']));
        }

        // Baixar a imagem para o servidor (/images)
        $localCover = phplayer_download_and_save_image($coverUrl, 'cover', $artist . '_' . $album);
        if (!empty($localCover)) {
            $coverUrl = $localCover;
        }
        
        $tables = get_songs_tables($pdo);
        foreach ($tables as $t) {
            $stmt = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) AND album = ?");
            $stmt->execute([$coverUrl, $artist, $album]);
        }
        echo json_encode(['success' => true, 'cover_url' => $coverUrl, 'downloaded_to_server' => (strpos($coverUrl, 'images/') === 0)]);
        break;

    case 'artist_photos':
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt = $pdo->query("SELECT artist, artist_photo FROM artist_metadata WHERE artist_photo IS NOT NULL AND artist_photo != '' AND artist_photo != 'no_photo' AND artist_photo != 'no_cover' AND artist_photo NOT LIKE 'images/cover_%'");
        $photos = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        echo json_encode(['success' => true, 'photos' => $photos ?: new stdClass()]);
        break;

    case 'update_artist_banner_url':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        $artist = trim($input['artist'] ?? '');
        $artistPhoto = trim($input['artist_photo'] ?? $input['artistPhoto'] ?? '');
        
        if (empty($artist) || empty($artistPhoto)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Campos obrigatórios ausentes.']));
        }

        // Sempre baixar a imagem atribuída para o servidor (/images)
        $localPhoto = phplayer_download_and_save_image($artistPhoto, 'artist', $artist);
        if (!empty($localPhoto)) {
            $artistPhoto = $localPhoto;
        }
        
        // Auto-create table
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $stmtFindEx = $pdo->prepare("SELECT artist FROM artist_metadata WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) LIMIT 1");
        $stmtFindEx->execute([$artist]);
        $canonicalArtist = $stmtFindEx->fetchColumn();
        $targetArtistKey = ($canonicalArtist !== false && trim((string)$canonicalArtist) !== '') ? trim((string)$canonicalArtist) : $artist;

        $stmt = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
        $stmt->execute([$targetArtistKey, $artistPhoto]);
        echo json_encode(['success' => true, 'artist_photo' => $artistPhoto, 'downloaded_to_server' => (strpos($artistPhoto, 'images/') === 0)]);
        break;

    case 'get_settings':
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        echo json_encode(['success' => true, 'settings' => $rows]);
        break;

    case 'save_settings':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        $key = trim($input['setting_key'] ?? $input['key'] ?? '');
        $val = trim($input['setting_value'] ?? $input['value'] ?? '');
        if (empty($key)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Chave de configuração vazia.']));
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$key, $val]);
        echo json_encode(['success' => true]);
        break;

    case 'artist_covers_sync':
        if ($method !== 'POST' && $method !== 'GET') {
            http_response_code(405);
            exit(json_encode(['error' => 'Método não permitido.']));
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        @set_time_limit(0);
        @ignore_user_abort(true);

        $syncStartTime = microtime(true);
        $tables = get_songs_tables($pdo);
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // No início da sincronização (reset=1), limpamos 'no_photo'/'no_cover', capas de álbuns atribuídas por engano (images/cover_%)
        // e também registros cujo arquivo local em /images tenha sido apagado do servidor
        $resetFlag = !empty($input['reset']) || !empty($_GET['reset']);
        if ($resetFlag) {
            try {
                // Antes de sincronizar capas de artistas, garantir que faixas sem artista identificado herdem a pasta /music/ARTISTA/ALBUM
                phplayer_fix_unknown_artists_from_folders($pdo);
                $pdo->exec("UPDATE artist_metadata SET artist_photo = '' WHERE artist_photo IN ('no_photo', 'no_cover') OR artist_photo LIKE 'images/cover_%'");
                $stmtCheckLocal = $pdo->query("SELECT artist, artist_photo FROM artist_metadata WHERE artist_photo IS NOT NULL AND artist_photo != ''");
                if ($stmtCheckLocal) {
                    $updMissing = $pdo->prepare("UPDATE artist_metadata SET artist_photo = '' WHERE artist = ?");
                    while ($rowChk = $stmtCheckLocal->fetch(PDO::FETCH_ASSOC)) {
                        $p = trim((string)($rowChk['artist_photo'] ?? ''));
                        if ($p !== '' && strpos($p, 'http://') !== 0 && strpos($p, 'https://') !== 0) {
                            $diskPath = __DIR__ . '/' . ltrim($p, '/');
                            if (!file_exists($diskPath) || filesize($diskPath) <= 200) {
                                $updMissing->execute([$rowChk['artist']]);
                            }
                        }
                    }
                }
            } catch (Throwable $eReset) {}
        }

        // Selecionar TODOS os artistas únicos do catálogo (excluindo podcasts e desconhecidos)
        // que estão sem capa de artista OU cuja imagem é capa de álbum (images/cover_%) OU ainda é URL externa
        $unionParts = [];
        foreach ($tables as $t) {
            $unionParts[] = "SELECT TRIM(artist) AS artist, genre FROM `" . $t . "`";
        }
        $unionArtistsSql = "SELECT DISTINCT s.artist, am.artist_photo AS existing_photo
            FROM (" . implode(" UNION ALL ", $unionParts) . ") s
            LEFT JOIN artist_metadata am ON LOWER(TRIM(s.artist)) = LOWER(TRIM(am.artist))
            WHERE s.artist IS NOT NULL
              AND s.artist != ''
              AND LOWER(s.artist) NOT IN ('artista desconhecido', 'unknown artist', 'various artists', 'vários artistas', 'podcast', 'podcasts', 'rádio on-line')
              AND (s.genre IS NULL OR LOWER(TRIM(s.genre)) NOT IN ('podcast', 'podcasts'))
              AND (
                  am.artist IS NULL
                  OR am.artist_photo IS NULL
                  OR am.artist_photo = ''
                  OR am.artist_photo LIKE 'images/cover_%'
                  OR am.artist_photo LIKE 'http://%'
                  OR am.artist_photo LIKE 'https://%'
              )";

        $stmtAllPending = $pdo->query("SELECT artist, existing_photo FROM (" . $unionArtistsSql . ") AS t");
        $rawPendingRows = $stmtAllPending ? $stmtAllPending->fetchAll(PDO::FETCH_ASSOC) : [];
        // Deduplicar artistas ignorando letras maiúsculas e minúsculas
        $allPendingRows = [];
        $seenPendingArtists = [];
        foreach ($rawPendingRows as $pRow) {
            $pKey = mb_strtolower(trim((string)($pRow['artist'] ?? '')), 'UTF-8');
            if ($pKey === '' || isset($seenPendingArtists[$pKey])) continue;
            $seenPendingArtists[$pKey] = true;
            $allPendingRows[] = $pRow;
        }
        $artistsPendingInitial = count($allPendingRows);

        $artistUpdated = 0;
        $deezerCount = 0;
        $spotifyCount = 0;
        $downloadedCount = 0;
        $notFoundCount = 0;
        $processedCount = 0;
        $processedItems = [];

        // Processar TODOS os artistas em ondas paralelas via curl_multi_init (25 por onda para máxima velocidade)
        $chunks = array_chunk($allPendingRows, 25);
        foreach ($chunks as $chunk) {
            // Pré-buscar no Deezer em paralelo para todos os artistas da onda que não têm URL válida prévia
            $deezerResultsMap = [];
            if (function_exists('curl_multi_init') && function_exists('curl_init')) {
                $mh = @curl_multi_init();
                $handles = [];
                if ($mh) {
                    foreach ($chunk as $idx => $row) {
                        $art = trim((string)($row['artist'] ?? ''));
                        $existingPhoto = trim((string)($row['existing_photo'] ?? ''));
                        if ($art === '') continue;
                        if ((strpos($existingPhoto, 'http://') === 0 || strpos($existingPhoto, 'https://') === 0) && phplayer_is_valid_remote_artist_image($existingPhoto)) {
                            continue;
                        }
                        $dzUrl = 'https://api.deezer.com/search/artist?q=' . urlencode($art) . '&limit=10';
                        $ch = @curl_init($dzUrl);
                        if ($ch) {
                            @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                            @curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            @curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                            @curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                            @curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                            @curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/122.0.0.0 Safari/537.36');
                            @curl_multi_add_handle($mh, $ch);
                            $handles[$idx] = ['ch' => $ch, 'artist' => $art];
                        }
                    }

                    if (!empty($handles)) {
                        $running = null;
                        do {
                            $status = @curl_multi_exec($mh, $running);
                            if ($running > 0) {
                                @curl_multi_select($mh, 0.2);
                            }
                        } while ($running > 0 && $status === CURLM_OK);

                        foreach ($handles as $idx => $hInfo) {
                            $ch = $hInfo['ch'];
                            $art = $hInfo['artist'];
                            $rawDz = @curl_multi_getcontent($ch);
                            $httpCode = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            @curl_multi_remove_handle($mh, $ch);
                            @curl_close($ch);

                            if ($httpCode >= 200 && $httpCode < 300 && !empty($rawDz)) {
                                $dataDz = @json_decode($rawDz, true);
                                if (!empty($dataDz['data']) && is_array($dataDz['data'])) {
                                    $normTarget = mb_strtolower($art, 'UTF-8');
                                    $pickedDz = '';
                                    foreach ($dataDz['data'] as $item) {
                                        if (isset($item['type']) && $item['type'] !== 'artist') continue;
                                        $itemName = mb_strtolower(trim((string)($item['name'] ?? '')), 'UTF-8');
                                        $img = $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? $item['picture'] ?? '';
                                        if ($itemName === $normTarget && strpos($img, '/images/cover/') === false && phplayer_is_valid_remote_artist_image($img)) {
                                            $pickedDz = $img;
                                            break;
                                        }
                                    }
                                    if ($pickedDz === '') {
                                        foreach ($dataDz['data'] as $item) {
                                            if (isset($item['type']) && $item['type'] !== 'artist') continue;
                                            $img = $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? $item['picture'] ?? '';
                                            if (strpos($img, '/images/cover/') === false && phplayer_is_valid_remote_artist_image($img)) {
                                                $pickedDz = $img;
                                                break;
                                            }
                                        }
                                    }
                                    if ($pickedDz !== '') {
                                        $deezerResultsMap[$idx] = $pickedDz;
                                    }
                                }
                            }
                        }
                    }
                    @curl_multi_close($mh);
                }
            }

            foreach ($chunk as $idx => $row) {
                $art = trim((string)($row['artist'] ?? ''));
                $existingPhoto = trim((string)($row['existing_photo'] ?? ''));
                if ($art === '') continue;

                $processedCount++;
                $savedLocalPath = '';
                $usedSource = 'none';

                // 1) Se já tinha URL externa de artista atribuída, baixá-la para o servidor (/images/artist_...)
                if ((strpos($existingPhoto, 'http://') === 0 || strpos($existingPhoto, 'https://') === 0) && strpos($existingPhoto, '/images/cover/') === false && phplayer_is_valid_remote_artist_image($existingPhoto)) {
                    $savedLocalPath = phplayer_download_and_save_image($existingPhoto, 'artist', $art);
                    if ($savedLocalPath !== '') {
                        $usedSource = (stripos($existingPhoto, 'dzcdn.net') !== false || stripos($existingPhoto, 'deezer.com') !== false)
                            ? 'Deezer'
                            : ((stripos($existingPhoto, 'scdn.co') !== false || stripos($existingPhoto, 'spotify') !== false) ? 'Spotify' : 'Download Local');
                    }
                }

                // 2) Se encontrou no resultado paralelo do Deezer (1ª opção)
                if ($savedLocalPath === '' && !empty($deezerResultsMap[$idx])) {
                    $savedLocalPath = phplayer_download_and_save_image($deezerResultsMap[$idx], 'artist', $art);
                    if ($savedLocalPath !== '') {
                        $usedSource = 'Deezer';
                    }
                }

                // 3) Se não achou no pré-fetch ou se falhou o download, usar busca completa (Deezer -> Spotify automático)
                if ($savedLocalPath === '') {
                    $found = phplayer_find_artist_cover_deezer_or_spotify($art, $pdo);
                    if (!empty($found['url'])) {
                        $savedLocalPath = phplayer_download_and_save_image($found['url'], 'artist', $art);
                        if ($savedLocalPath !== '') {
                            $usedSource = $found['source'];
                        }
                    }
                }

                if ($savedLocalPath !== '') {
                    $up = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
                    $up->execute([$art, $savedLocalPath]);
                    $artistUpdated++;
                    $downloadedCount++;
                    if (strcasecmp($usedSource, 'Deezer') === 0) $deezerCount++;
                    if (strcasecmp($usedSource, 'Spotify') === 0) $spotifyCount++;
                    $processedItems[] = [
                        'artist' => $art,
                        'source' => $usedSource,
                        'status' => 'saved',
                        'local_path' => $savedLocalPath,
                        'photo' => $savedLocalPath,
                        'ok' => true
                    ];
                } else {
                    $notFoundCount++;
                    $up = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, 'no_photo') ON DUPLICATE KEY UPDATE artist_photo = 'no_photo'");
                    $up->execute([$art]);
                    $processedItems[] = [
                        'artist' => $art,
                        'source' => 'Não localizado',
                        'status' => 'not_found',
                        'local_path' => null,
                        'photo' => null,
                        'ok' => false
                    ];
                }
            }

            // Janela segura de 18s por requisição HTTP para evitar 504 Gateway Timeout em hospedagens com milhares de artistas;
            // se ainda restarem artistas após 18s, o frontend continua imediatamente na próxima requisição até zerar.
            if ((microtime(true) - $syncStartTime) >= 18.0) {
                break;
            }
        }

        $stmtTotalPendingAfter = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPendingFinal = intval($stmtTotalPendingAfter ? $stmtTotalPendingAfter->fetchColumn() : 0);

        echo json_encode([
            'success' => true,
            'batch_checked' => $processedCount,
            'artists_processed' => $processedCount,
            'artists_initial' => $artistsPendingInitial,
            'artists_updated' => $artistUpdated,
            'deezer_count' => $deezerCount,
            'spotify_count' => $spotifyCount,
            'downloaded_count' => $downloadedCount,
            'not_found_count' => $notFoundCount,
            'artists_pending' => $artistsPendingFinal,
            'processed_items' => $processedItems,
            'message' => "Sincronização de capas de artistas: {$artistUpdated} baixadas para o servidor (Deezer: {$deezerCount}, Spotify: {$spotifyCount}). Restantes: {$artistsPendingFinal}"
        ]);
        break;

    case 'lastfm_sync':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        
        $apiKey = getenv('LASTFM_API_KEY') ?: 'b25b959554ed76058ac220b7b2e0a026';
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            
            $stmtKey = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
            $stmtKey->execute();
            $dbKey = $stmtKey->fetchColumn();
            if ($dbKey) {
                $apiKey = $dbKey;
            }
        } catch (Exception $e) {}
        
        // Ensure artist_metadata exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Sincronizar apenas biografias de artistas (sem baixar nem sobrescrever banners/artist_photo)
        $tables = get_songs_tables($pdo);
        $unionParts = [];
        foreach ($tables as $t) {
            $unionParts[] = "SELECT artist FROM `" . $t . "`";
        }
        $unionArtistsSql = "SELECT DISTINCT s.artist 
            FROM (" . implode(" UNION ALL ", $unionParts) . ") s 
            LEFT JOIN artist_metadata am ON LOWER(TRIM(s.artist)) = LOWER(TRIM(am.artist)) 
            WHERE s.artist IS NOT NULL AND s.artist != '' AND (am.artist IS NULL OR am.bio IS NULL OR am.bio = '')";
        
        $stmtTotalArtistsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPending = intval($stmtTotalArtistsPending->fetchColumn());

        // Get count of unique albums that have no cover or generic unsplash cover
        $unionAlbumsParts = [];
        foreach ($tables as $t) {
            $unionAlbumsParts[] = "SELECT artist, album, cover_url FROM `" . $t . "`";
        }
        $unionAlbumsSql = "SELECT DISTINCT artist, album 
            FROM (" . implode(" UNION ALL ", $unionAlbumsParts) . ") AS u 
            WHERE album IS NOT NULL AND album != '' AND (cover_url IS NULL OR cover_url = '' OR cover_url LIKE '%unsplash.com%' OR cover_url LIKE '%images.unsplash%')";
        
        $stmtTotalAlbumsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPending = intval($stmtTotalAlbumsPending->fetchColumn());

        // Select up to 15 artists to fetch biography only (never downloading artist banners)
        $stmt = $pdo->query("SELECT artist FROM (" . $unionArtistsSql . ") AS t LIMIT 15");
        $artists = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $artistUpdated = 0;
        foreach ($artists as $art) {
            $url = 'http://ws.audioscrobbler.com/2.0/?method=artist.getinfo&artist=' . urlencode($art) . '&api_key=' . $apiKey . '&format=json&lang=pt';
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $res = curl_exec($ch);
            curl_close($ch);
            
            $bioText = 'Sem biografia disponível.';
            if ($res) {
                $data = json_decode($res, true);
                if (!empty($data['artist']['bio']['summary'])) {
                    $bioText = $data['artist']['bio']['summary'];
                    $artistUpdated++;
                }
            }
            
            // Atualiza exclusivamente a biografia preservando artist_photo intacto (sem baixar novos banners)
            $up = $pdo->prepare("INSERT INTO artist_metadata (artist, bio) VALUES (?, ?) ON DUPLICATE KEY UPDATE bio = VALUES(bio)");
            $up->execute([$art, $bioText]);
        }
        
        // Select up to 15 albums to process in this batch
        $stmt = $pdo->query("SELECT artist, album FROM (" . $unionAlbumsSql . ") AS t LIMIT 15");
        $albums = $stmt->fetchAll();
        
        $albumUpdated = 0;
        foreach ($albums as $alb) {
            $art = $alb['artist'];
            $title = $alb['album'];
            
            // Fetch cover from Last.fm
            $url = 'http://ws.audioscrobbler.com/2.0/?method=album.getinfo&artist=' . urlencode($art) . '&album=' . urlencode($title) . '&api_key=' . $apiKey . '&format=json';
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $res = curl_exec($ch);
            curl_close($ch);
            
            $coverUrl = 'no_cover';
            if ($res) {
                $data = json_decode($res, true);
                if (isset($data['album']['image']) && is_array($data['album']['image'])) {
                    $sizePriority = ['mega' => 5, 'extralarge' => 4, 'large' => 3, 'medium' => 2, 'small' => 1];
                    $maxWeight = -1;
                    $bestImg = '';
                    foreach ($data['album']['image'] as $img) {
                        $size = $img['size'] ?? '';
                        $t = $img['#text'] ?? '';
                        if ($t && !strpos($t, '2a96cbd8c706c450a33e3') && !strpos($t, 'default_album')) {
                            $weight = $sizePriority[$size] ?? -1;
                            if ($weight > $maxWeight) {
                                $maxWeight = $weight;
                                $bestImg = $t;
                            }
                        }
                    }
                    if ($bestImg) {
                        $localCover = phplayer_download_and_save_image($bestImg, 'cover', $art . '_' . $title);
                        $coverUrl = $localCover !== '' ? $localCover : $bestImg;
                        $albumUpdated++;
                    }
                }
            }
            
            foreach ($tables as $t) {
                $up = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE artist = ? AND album = ?");
                $up->execute([$coverUrl, $art, $title]);
            }
        }
        
        // Count again after database updates to return correct remaining count
        $stmtTotalArtistsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPendingFinal = intval($stmtTotalArtistsPending2->fetchColumn());

        $stmtTotalAlbumsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPendingFinal = intval($stmtTotalAlbumsPending2->fetchColumn());
        
        echo json_encode([
            'success' => true,
            'artists_updated' => $artistUpdated,
            'albums_updated' => $albumUpdated,
            'batch_processed' => count($artists) + count($albums),
            'artists_pending' => $artistsPendingFinal,
            'albums_pending' => $albumsPendingFinal,
            'message' => "Lote de sincronização concluído! Atualizadas {$artistUpdated} biografias e {$albumUpdated} capas de álbuns (sem baixar novos banners). Pendentes: " . ($artistsPendingFinal + $albumsPendingFinal)
        ]);
        break;

    case 'deezer_sync':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        
        $tables = get_songs_tables($pdo);
        
        // Ensure artist_metadata exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // 1. Sync artist photos via Deezer (fallback Spotify) e baixar para o servidor
        $unionParts = [];
        foreach ($tables as $t) {
            $unionParts[] = "SELECT artist FROM `" . $t . "`";
        }
        $unionArtistsSql = "SELECT DISTINCT s.artist 
            FROM (" . implode(" UNION ALL ", $unionParts) . ") s 
            LEFT JOIN artist_metadata am ON s.artist = am.artist 
            WHERE s.artist IS NOT NULL AND s.artist != '' AND (am.artist IS NULL OR am.artist_photo IS NULL OR am.artist_photo = '' OR am.artist_photo = 'no_photo')";
        
        $stmtTotalArtistsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPending = intval($stmtTotalArtistsPending->fetchColumn());
        
        // Select up to 15 artists to fetch in this batch
        $stmt = $pdo->query("SELECT artist FROM (" . $unionArtistsSql . ") AS t LIMIT 15");
        $artists = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $artistUpdated = 0;
        foreach ($artists as $art) {
            $photoUrl = 'no_photo';
            $found = phplayer_find_artist_cover_deezer_or_spotify($art, $pdo);
            if (!empty($found['url'])) {
                $localPhoto = phplayer_download_and_save_image($found['url'], 'artist', $art);
                $photoUrl = $localPhoto !== '' ? $localPhoto : $found['url'];
                $artistUpdated++;
            }
            
            $up = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
            $up->execute([$art, $photoUrl]);
        }
        
        // 2. Sync album covers via Deezer
        $unionAlbumsParts = [];
        foreach ($tables as $t) {
            $unionAlbumsParts[] = "SELECT artist, album, cover_url FROM `" . $t . "`";
        }
        $unionAlbumsSql = "SELECT DISTINCT artist, album 
            FROM (" . implode(" UNION ALL ", $unionAlbumsParts) . ") AS u 
            WHERE album IS NOT NULL AND album != '' AND (cover_url IS NULL OR cover_url = '' OR cover_url LIKE '%unsplash.com%' OR cover_url LIKE '%images.unsplash%')";
        
        $stmtTotalAlbumsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPending = intval($stmtTotalAlbumsPending->fetchColumn());
        
        // Select up to 15 albums to process in this batch
        $stmt = $pdo->query("SELECT artist, album FROM (" . $unionAlbumsSql . ") AS t LIMIT 15");
        $albums = $stmt->fetchAll();
        
        $albumUpdated = 0;
        foreach ($albums as $alb) {
            $art = trim($alb['artist']);
            $title = trim($alb['album']);
            
            if (!$art || !$title || $art === 'Artista Desconhecido' || $title === 'Single' || $title === 'Álbum Desconhecido') {
                continue;
            }
            
            // Search album on Deezer
            // First attempt: search specifically by artist and album query format
            $url = 'https://api.deezer.com/search/album?q=artist:"' . urlencode($art) . '" album:"' . urlencode($title) . '"';
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'SubsonicPHPPlayer/1.0');
            $res = curl_exec($ch);
            curl_close($ch);
            
            $coverUrl = '';
            
            if ($res) {
                $data = json_decode($res, true);
                if (isset($data['data']) && is_array($data['data']) && count($data['data']) > 0) {
                    $firstMatch = $data['data'][0];
                    $coverUrl = $firstMatch['cover_xl'] ?? $firstMatch['cover_big'] ?? $firstMatch['cover_medium'] ?? $firstMatch['cover'] ?? '';
                }
            }
            
            // Second attempt: fallback to broader search if strict artist/album returned nothing
            if (empty($coverUrl)) {
                $url = 'https://api.deezer.com/search/album?q=' . urlencode($art . ' ' . $title);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_USERAGENT, 'SubsonicPHPPlayer/1.0');
                $res = curl_exec($ch);
                curl_close($ch);
                
                if ($res) {
                    $data = json_decode($res, true);
                    if (isset($data['data']) && is_array($data['data']) && count($data['data']) > 0) {
                        $firstMatch = $data['data'][0];
                        $coverUrl = $firstMatch['cover_xl'] ?? $firstMatch['cover_big'] ?? $firstMatch['cover_medium'] ?? $firstMatch['cover'] ?? '';
                    }
                }
            }
            
            if ($coverUrl) {
                // Filter out default deezer cover images if any
                if (strpos($coverUrl, 'default_album') === false && strpos($coverUrl, 'images/cover') !== false) {
                    $localCover = phplayer_download_and_save_image($coverUrl, 'cover', $art . '_' . $title);
                    if ($localCover !== '') {
                        $coverUrl = $localCover;
                    }
                    foreach ($tables as $t) {
                        $up = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE artist = ? AND album = ?");
                        $up->execute([$coverUrl, $art, $title]);
                    }
                    $albumUpdated++;
                }
            }
        }
        
        // Count again after database updates to return correct remaining count
        $stmtTotalArtistsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPendingFinal = intval($stmtTotalArtistsPending2->fetchColumn());
        
        $stmtTotalAlbumsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPendingFinal = intval($stmtTotalAlbumsPending2->fetchColumn());
        
        echo json_encode([
            'success' => true,
            'artists_updated' => $artistUpdated,
            'albums_updated' => $albumUpdated,
            'artists_pending' => $artistsPendingFinal,
            'albums_pending' => $albumsPendingFinal,
            'message' => "Lote Deezer concluído! Atualizados {$artistUpdated} artistas e {$albumUpdated} capas de álbuns. Pendentes: " . ($artistsPendingFinal + $albumsPendingFinal)
        ]);
        break;

    case 'wikipedia_sync':
    case 'google_images_sync':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }

        $tables = get_songs_tables($pdo);
        $wikiUa = 'PHPlayerMusicSystem/1.4.7 (https://github.com/phplayer; contact@phplayer.org) PHP/' . PHP_VERSION;

        // Ensure artist_metadata exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
            artist VARCHAR(255) PRIMARY KEY,
            artist_photo VARCHAR(1000) DEFAULT NULL,
            bio TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 1. Sync artist photos/logos via Wikipedia & Wikidata
        $unionParts = [];
        foreach ($tables as $t) {
            $unionParts[] = "SELECT artist FROM `" . $t . "`";
        }
        $unionArtistsSql = "SELECT DISTINCT s.artist 
            FROM (" . implode(" UNION ALL ", $unionParts) . ") s 
            LEFT JOIN artist_metadata am ON s.artist = am.artist 
            WHERE s.artist IS NOT NULL AND s.artist != '' AND (am.artist IS NULL OR am.artist_photo IS NULL OR am.artist_photo = '' OR am.artist_photo = 'no_photo')";

        $stmtTotalArtistsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPending = intval($stmtTotalArtistsPending->fetchColumn());

        // Select up to 10 artists to fetch in this batch
        $stmt = $pdo->query("SELECT artist FROM (" . $unionArtistsSql . ") AS t LIMIT 10");
        $artists = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $artistUpdated = 0;
        foreach ($artists as $art) {
            $photoUrl = 'no_photo';
            foreach (['pt', 'en'] as $wpLang) {
                $wpUrl = 'https://' . $wpLang . '.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($art) . '&gsrlimit=3&prop=pageimages&piprop=original|thumbnail&pithumbsize=800&format=json';
                $ch = curl_init($wpUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, $wikiUa);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                $wpRes = curl_exec($ch);
                curl_close($ch);
                if ($wpRes) {
                    $wpData = json_decode($wpRes, true);
                    $pages = array_values($wpData['query']['pages'] ?? []);
                    usort($pages, function($a, $b) {
                        return (($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                    });
                    foreach ($pages as $pg) {
                        $cand = $pg['thumbnail']['source'] ?? $pg['original']['source'] ?? '';
                        if (!empty($cand) && !preg_match('/\.(pdf|djvu|ogg|oga|flac|wav|webm|ogv)(\?|$)/i', $cand)) {
                            $rawCand = strtok($cand, '?');
                            $localPhoto = phplayer_download_and_save_image($rawCand, 'artist', $art);
                            $photoUrl = $localPhoto !== '' ? $localPhoto : $rawCand;
                            $artistUpdated++;
                            break 2;
                        }
                    }
                }
            }

            $up = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
            $up->execute([$art, $photoUrl]);
        }

        // 2. Sync album covers via Wikipedia & iTunes
        $unionAlbumsParts = [];
        foreach ($tables as $t) {
            $unionAlbumsParts[] = "SELECT artist, album, cover_url FROM `" . $t . "`";
        }
        $unionAlbumsSql = "SELECT DISTINCT artist, album 
            FROM (" . implode(" UNION ALL ", $unionAlbumsParts) . ") AS u 
            WHERE album IS NOT NULL AND album != '' AND (cover_url IS NULL OR cover_url = '' OR cover_url LIKE '%unsplash.com%' OR cover_url LIKE '%images.unsplash%')";

        $stmtTotalAlbumsPending = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPending = intval($stmtTotalAlbumsPending->fetchColumn());

        $stmt = $pdo->query("SELECT artist, album FROM (" . $unionAlbumsSql . ") AS t LIMIT 10");
        $albums = $stmt->fetchAll();

        $albumUpdated = 0;
        foreach ($albums as $alb) {
            $art = trim($alb['artist']);
            $title = trim($alb['album']);

            if (!$art || !$title || $art === 'Artista Desconhecido' || $title === 'Single' || $title === 'Álbum Desconhecido') {
                continue;
            }

            $coverUrl = '';
            $query = $art . ' ' . $title;
            foreach (['pt', 'en'] as $wpLang) {
                $wpUrl = 'https://' . $wpLang . '.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch=' . urlencode($query) . '&gsrlimit=3&prop=pageimages&piprop=original|thumbnail&pithumbsize=800&format=json';
                $ch = curl_init($wpUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, $wikiUa);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                $wpRes = curl_exec($ch);
                curl_close($ch);
                if ($wpRes) {
                    $wpData = json_decode($wpRes, true);
                    $pages = array_values($wpData['query']['pages'] ?? []);
                    usort($pages, function($a, $b) {
                        return (($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                    });
                    foreach ($pages as $pg) {
                        $cand = $pg['thumbnail']['source'] ?? $pg['original']['source'] ?? '';
                        if (!empty($cand) && !preg_match('/\.(pdf|djvu|ogg|oga|flac|wav|webm|ogv)(\?|$)/i', $cand)) {
                            $coverUrl = strtok($cand, '?');
                            break 2;
                        }
                    }
                }
            }

            // Fallback: iTunes Search API
            if (empty($coverUrl)) {
                $itunesUrl = 'https://itunes.apple.com/search?term=' . urlencode($art . ' ' . $title) . '&entity=album&limit=1';
                $ch = curl_init($itunesUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                curl_setopt($ch, CURLOPT_USERAGENT, $wikiUa);
                $itunesRes = curl_exec($ch);
                curl_close($ch);
                if ($itunesRes) {
                    $itunesData = json_decode($itunesRes, true);
                    if (isset($itunesData['results'][0]['artworkUrl100'])) {
                        $itunesCover = $itunesData['results'][0]['artworkUrl100'];
                        $coverUrl = str_replace('100x100bb', '600x600bb', $itunesCover);
                    }
                }
            }

            if ($coverUrl) {
                $localCover = phplayer_download_and_save_image($coverUrl, 'cover', $art . '_' . $title);
                if ($localCover !== '') {
                    $coverUrl = $localCover;
                }
                foreach ($tables as $t) {
                    $up = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE artist = ? AND album = ?");
                    $up->execute([$coverUrl, $art, $title]);
                }
                $albumUpdated++;
            }
        }

        $stmtTotalArtistsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionArtistsSql . ") AS t");
        $artistsPendingFinal = intval($stmtTotalArtistsPending2->fetchColumn());

        $stmtTotalAlbumsPending2 = $pdo->query("SELECT COUNT(*) FROM (" . $unionAlbumsSql . ") AS t");
        $albumsPendingFinal = intval($stmtTotalAlbumsPending2->fetchColumn());

        echo json_encode([
            'success' => true,
            'artists_updated' => $artistUpdated,
            'albums_updated' => $albumUpdated,
            'artists_pending' => $artistsPendingFinal,
            'albums_pending' => $albumsPendingFinal,
            'message' => "Lote Wikipedia concluído! Atualizados {$artistUpdated} artistas e {$albumUpdated} capas de álbuns. Pendentes: " . ($artistsPendingFinal + $albumsPendingFinal)
        ]);
        break;

    case 'album_cover':
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        $artist = trim($_GET['artist'] ?? '');
        $album = trim($_GET['album'] ?? '');
        $source = trim($_GET['source'] ?? 'deezer'); // default to deezer for reliability
        if (!$artist || !$album) {
            echo json_encode(['success' => false, 'error' => 'Required parameters missing']);
            break;
        }
        
        $coverUrl = '';
        $foundSource = '';
        if ($source === 'deezer') {
            // Fetch from Deezer API
            $url = 'https://api.deezer.com/search/album?q=' . urlencode('artist:"' . $artist . '" album:"' . $album . '"');
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'SubsonicPHPPlayer/1.0');
            $res = curl_exec($ch);
            curl_close($ch);
            
            if ($res) {
                $data = json_decode($res, true);
                if (isset($data['data']) && is_array($data['data']) && count($data['data']) > 0) {
                    $firstMatch = $data['data'][0];
                    $coverUrl = $firstMatch['cover_xl'] ?? $firstMatch['cover_big'] ?? $firstMatch['cover_medium'] ?? $firstMatch['cover'] ?? '';
                    if ($coverUrl) $foundSource = 'Deezer';
                }
            }
            
            // Fallback broader search
            if (empty($coverUrl)) {
                $url = 'https://api.deezer.com/search/album?q=' . urlencode($artist . ' ' . $album);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_USERAGENT, 'SubsonicPHPPlayer/1.0');
                $res = curl_exec($ch);
                curl_close($ch);
                
                if ($res) {
                    $data = json_decode($res, true);
                    if (isset($data['data']) && is_array($data['data']) && count($data['data']) > 0) {
                        $firstMatch = $data['data'][0];
                        $coverUrl = $firstMatch['cover_xl'] ?? $firstMatch['cover_big'] ?? $firstMatch['cover_medium'] ?? $firstMatch['cover'] ?? '';
                        if ($coverUrl) $foundSource = 'Deezer';
                    }
                }
            }
        }

        // Fallback automático para Last.fm caso o Deezer não encontre ou source !== deezer
        if (empty($coverUrl)) {
            $apiKey = getenv('LASTFM_API_KEY') ?: 'b25b959554ed76058ac220b7b2e0a026';
            try {
                $stmtKey = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'lastfm_api_key'");
                $stmtKey->execute();
                $dbKey = $stmtKey->fetchColumn();
                if ($dbKey) {
                    $apiKey = $dbKey;
                }
            } catch (Exception $e) {}
            
            $url = 'http://ws.audioscrobbler.com/2.0/?method=album.getinfo&artist=' . urlencode($artist) . '&album=' . urlencode($album) . '&api_key=' . $apiKey . '&format=json';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $res = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200 && $res) {
                $data = json_decode($res, true);
                if (isset($data['album']['image']) && is_array($data['album']['image'])) {
                    $sizePriority = ['mega' => 5, 'extralarge' => 4, 'large' => 3, 'medium' => 2, 'small' => 1];
                    $maxWeight = -1;
                    $bestImg = '';
                    foreach ($data['album']['image'] as $img) {
                        $size = $img['size'] ?? '';
                        $t = $img['#text'] ?? '';
                        if ($t && !strpos($t, '2a96cbd8c706c450a33e3') && !strpos($t, 'default_album')) {
                            $weight = $sizePriority[$size] ?? -1;
                            if ($weight > $maxWeight) {
                                $maxWeight = $weight;
                                $bestImg = $t;
                            }
                        }
                    }
                    if ($bestImg) {
                        $coverUrl = $bestImg;
                        $foundSource = 'Last.fm';
                    }
                }
            }
        }
        
        if ($coverUrl) {
            $localCover = phplayer_download_and_save_image($coverUrl, 'cover', $artist . '_' . $album);
            if ($localCover !== '') {
                $coverUrl = $localCover;
            }
            $tables = get_songs_tables($pdo);
            foreach ($tables as $t) {
                $stmt = $pdo->prepare("UPDATE `" . $t . "` SET cover_url = ? WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) AND LOWER(TRIM(album)) = LOWER(TRIM(?)) AND (cover_url IS NULL OR cover_url = '' OR cover_url = 'no_cover' OR cover_url LIKE '%unsplash.com%' OR cover_url LIKE '%images.unsplash%')");
                $stmt->execute([$coverUrl, $artist, $album]);
            }
            echo json_encode(['success' => true, 'cover_url' => $coverUrl, 'source' => $foundSource ?: 'Deezer']);
        } else {
            echo json_encode(['success' => false]);
        }
        break;

    case 'stream':
        $id = intval($_GET['id'] ?? 0);
        $table = get_song_table_by_id($pdo, $id);
        $stmt = $pdo->prepare("SELECT file_name, title, album, genre FROM `" . $table . "` WHERE id = ?");
        $stmt->execute([$id]);
        $song = $stmt->fetch();
        if (!$song) {
            http_response_code(404);
            exit("Não encontrado");
        }
        $configuredMusicBase = rtrim(phplayer_get_music_dir($pdo), "/\\") . '/';
        $uploadBase = rtrim(UPLOAD_DIR, "/\\") . '/';
        $podcastBase = defined('PODCAST_DIR') ? rtrim(PODCAST_DIR, "/\\") . '/' : '';
        $relFileClean = ltrim(str_replace('\\', '/', (string)$song['file_name']), '/');
        $relPodcastClean = preg_replace('#^podcast/#i', '', $relFileClean);
        $isPodcastTrack = (stripos((string)($song['genre'] ?? ''), 'podcast') !== false)
            || (stripos($relFileClean, 'podcast/') === 0)
            || (stripos($relFileClean, '/podcast/') !== false);
        $possiblePaths = [
            $configuredMusicBase . $relFileClean,
            $configuredMusicBase . 'podcast/' . $relPodcastClean,
            $uploadBase . $relFileClean,
            $uploadBase . 'podcast/' . $relPodcastClean,
            __DIR__ . '/' . $relFileClean,
            ($podcastBase !== '' ? $podcastBase . $relPodcastClean : ''),
            ($podcastBase !== '' ? $podcastBase . $relFileClean : ''),
            __DIR__ . '/podcast/' . $relPodcastClean,
            __DIR__ . '/music/' . $relFileClean
        ];
        $filePath = null;
        $remoteUrlSidecar = null;
        $sidecarWriteTarget = ($podcastBase !== '' ? $podcastBase . $relPodcastClean : $uploadBase . 'podcast/' . $relPodcastClean) . '.url';
        foreach ($possiblePaths as $cand) {
            if (!empty($cand) && file_exists($cand) && is_file($cand) && filesize($cand) > 1000) {
                $filePath = $cand;
                break;
            }
            if ($remoteUrlSidecar === null && !empty($cand) && file_exists($cand . '.url') && is_file($cand . '.url')) {
                $u = str_replace(["\r", "\n"], '', trim((string)@file_get_contents($cand . '.url')));
                if (!empty($u) && (stripos($u, 'http://') === 0 || stripos($u, 'https://') === 0)) {
                    $remoteUrlSidecar = $u;
                    $sidecarWriteTarget = $cand . '.url';
                }
            }
        }
        if (!$filePath && (stripos($song['file_name'], 'http://') === 0 || stripos($song['file_name'], 'https://') === 0)) {
            $remoteUrlSidecar = str_replace(["\r", "\n"], '', trim((string)$song['file_name']));
        }

        // Helper interno: recupera URL atualizada do episódio direto do feed RSS caso o arquivo/.url esteja ausente ou expirado
        $resolveFreshPodcastUrl = function() use ($pdo, $song, $sidecarWriteTarget) {
            $podAlbum = trim((string)($song['album'] ?? ''));
            $epTitleTarget = mb_strtolower(trim((string)($song['title'] ?? '')), 'UTF-8');
            if ($podAlbum === '' || $epTitleTarget === '') return '';
            try {
                $stFeed = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
                $stFeed->execute(['podcast_feed_' . $podAlbum]);
                $feedUrl = trim((string)$stFeed->fetchColumn());
                if ($feedUrl === '' || (stripos($feedUrl, 'http://') !== 0 && stripos($feedUrl, 'https://') !== 0)) {
                    return '';
                }
                $xml = '';
                if (function_exists('curl_init')) {
                    $chF = curl_init($feedUrl);
                    curl_setopt($chF, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chF, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($chF, CURLOPT_MAXREDIRS, 10);
                    curl_setopt($chF, CURLOPT_CONNECTTIMEOUT, 8);
                    curl_setopt($chF, CURLOPT_TIMEOUT, 15);
                    curl_setopt($chF, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($chF, CURLOPT_SSL_VERIFYHOST, false);
                    curl_setopt($chF, CURLOPT_USERAGENT, 'PHPlayer/1.9 (Podcast Player)');
                    $xml = (string)@curl_exec($chF);
                    @curl_close($chF);
                }
                if ($xml !== '' && substr($xml, 0, 2) === "\x1f\x8b" && function_exists('gzdecode')) {
                    $xml = (string)@gzdecode($xml);
                }
                if ($xml === '') return '';
                $offset = 0;
                $xmlLen = strlen($xml);
                $bestUrl = '';
                while ($offset < $xmlLen) {
                    $iStart = stripos($xml, '<item', $offset);
                    if ($iStart === false) break;
                    $iEnd = stripos($xml, '</item>', $iStart);
                    if ($iEnd === false) break;
                    $chunk = substr($xml, $iStart, $iEnd - $iStart);
                    $offset = $iEnd + 7;
                    if (preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $chunk, $tm)) {
                        $candTitle = mb_strtolower(trim(html_entity_decode(strip_tags(preg_replace('/<!\[CDATA\[([\s\S]*?)\]\]>/', '$1', $tm[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'UTF-8');
                        if ($candTitle === $epTitleTarget || (strlen($epTitleTarget) > 8 && (strpos($candTitle, $epTitleTarget) !== false || strpos($epTitleTarget, $candTitle) !== false))) {
                            if (preg_match('/<enclosure\s+[^>]*url=["\']([^"\']+)["\']/i', $chunk, $em) ||
                                preg_match('/<media:content\s+[^>]*url=["\']([^"\']+)["\']/i', $chunk, $em)) {
                                $fresh = str_replace(["\r", "\n"], '', html_entity_decode(trim($em[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                if (stripos($fresh, 'http://') === 0 || stripos($fresh, 'https://') === 0) {
                                    $bestUrl = $fresh;
                                    break;
                                }
                            }
                        }
                    }
                }
                if ($bestUrl !== '' && $sidecarWriteTarget !== '') {
                    $dirT = dirname($sidecarWriteTarget);
                    if (!is_dir($dirT)) @mkdir($dirT, 0755, true);
                    @file_put_contents($sidecarWriteTarget, $bestUrl);
                }
                return $bestUrl;
            } catch (Throwable $eRef) {
                return '';
            }
        };

        if (!$filePath && empty($remoteUrlSidecar) && $isPodcastTrack) {
            $freshRecovered = $resolveFreshPodcastUrl();
            if ($freshRecovered !== '') {
                $remoteUrlSidecar = $freshRecovered;
            }
        }

        // Registrar reprodução de forma leve e estatística no banco de dados automaticamente
        try {
            $pdo->prepare("UPDATE `" . $table . "` SET play_count = play_count + 1, last_played = CURRENT_TIMESTAMP WHERE id = ?")->execute([$id]);
        } catch (Exception $log_ex) {}

        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        while (ob_get_level()) {
            @ob_end_clean();
        }

        // Se for um episódio de podcast ainda não baixado por completo no disco (possui sidecar .url), fazer stream transparente via cURL
        if (!$filePath && !empty($remoteUrlSidecar) && function_exists('curl_init')) {
            @ini_set('zlib.output_compression', 'Off');
            @ini_set('output_buffering', 'Off');
            @set_time_limit(0);
            header("Access-Control-Allow-Origin: *");
            header("Accept-Ranges: bytes");
            header("X-Accel-Buffering: no");

            $runRemoteCurlStream = function($targetUrl, $forwardRange, $userAgent) {
                $reqHeaders = ['Accept: */*'];
                if ($forwardRange && isset($_SERVER['HTTP_RANGE'])) {
                    $reqHeaders[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
                }
                $headersForwarded = false;
                $statusCodeToSend = 200;
                $lastHttpCode = 0;
                $respContentType = 'audio/mpeg';
                $respContentLength = '';
                $respContentRange = '';

                $ch = curl_init($targetUrl);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_MAXREDIRS, 15);
                curl_setopt($ch, CURLOPT_AUTOREFERER, true);
                curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
                curl_setopt($ch, CURLOPT_TIMEOUT, 0);
                curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $reqHeaders);
                curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($ch, $headerLine) use (&$statusCodeToSend, &$lastHttpCode, &$respContentType, &$respContentLength, &$respContentRange) {
                    $len = strlen($headerLine);
                    if (preg_match('/^HTTP\/[0-9.]+\s+(\d+)/i', $headerLine, $m)) {
                        $code = intval($m[1]);
                        $lastHttpCode = $code;
                        if ($code === 200 || $code === 206) {
                            $statusCodeToSend = $code;
                            $respContentLength = '';
                            $respContentRange = '';
                        }
                    } elseif (stripos($headerLine, 'content-type:') === 0) {
                        $ct = trim(explode(';', substr($headerLine, 13))[0]);
                        if (stripos($ct, 'audio/') === 0) {
                            $respContentType = $ct;
                        } elseif (stripos($ct, 'application/octet-stream') !== false) {
                            $respContentType = 'audio/mpeg';
                        }
                    } elseif (stripos($headerLine, 'content-length:') === 0) {
                        $respContentLength = trim(substr($headerLine, 15));
                    } elseif (stripos($headerLine, 'content-range:') === 0) {
                        $respContentRange = trim(substr($headerLine, 14));
                    }
                    return $len;
                });
                curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $data) use (&$headersForwarded, &$statusCodeToSend, &$respContentType, &$respContentLength, &$respContentRange) {
                    if (connection_aborted()) return 0;
                    $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
                    if ($httpCode >= 300 && $httpCode < 400) {
                        return strlen($data);
                    }
                    if ($httpCode >= 400) {
                        return 0;
                    }
                    if (!$headersForwarded) {
                        $headersForwarded = true;
                        if ($statusCodeToSend === 206) {
                            header('HTTP/1.1 206 Partial Content');
                        } else {
                            header('HTTP/1.1 200 OK');
                        }
                        header('Content-Type: ' . $respContentType);
                        if (!empty($respContentRange)) header('Content-Range: ' . $respContentRange);
                        if (!empty($respContentLength)) header('Content-Length: ' . $respContentLength);
                    }
                    echo $data;
                    @flush();
                    return strlen($data);
                });
                @curl_exec($ch);
                $finalCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
                @curl_close($ch);
                return ['forwarded' => $headersForwarded, 'code' => $finalCode ?: $lastHttpCode];
            };

            // Tentativa 1: User-Agent nativo de player de podcast (evita bloqueios WAF/Cloudflare por UA falso de Chrome)
            $res1 = $runRemoteCurlStream($remoteUrlSidecar, true, 'PHPlayer/1.9 (Podcast Player)');
            // Tentativa 2: se falhou (ex: 403/416/400), tentar sem cabeçalho Range com AppleCoreMedia
            if (!$res1['forwarded']) {
                $res2 = $runRemoteCurlStream($remoteUrlSidecar, false, 'AppleCoreMedia/1.0.0.21E236 (iPhone; U; CPU OS 17_4 like Mac OS X)');
                // Tentativa 3: se URL assinada do podcast expirou (403/404/410), atualizar direto do feed RSS e transmitir
                if (!$res2['forwarded'] && $isPodcastTrack && in_array($res2['code'], [401, 403, 404, 410], true)) {
                    $freshUrl = $resolveFreshPodcastUrl();
                    if ($freshUrl !== '' && $freshUrl !== $remoteUrlSidecar) {
                        $remoteUrlSidecar = $freshUrl;
                        $res3 = $runRemoteCurlStream($remoteUrlSidecar, true, 'PHPlayer/1.9 (Podcast Player)');
                        if ($res3['forwarded']) exit;
                    }
                } elseif ($res2['forwarded']) {
                    exit;
                }
                if (!headers_sent()) {
                    header('Location: ' . $remoteUrlSidecar, true, 302);
                }
            }
            exit;
        } elseif (!$filePath && !empty($remoteUrlSidecar)) {
            header('Location: ' . $remoteUrlSidecar, true, 302);
            exit;
        }

        if (!$filePath) {
            http_response_code(404);
            exit("Sem arquivo");
        }
        $size = filesize($filePath);
        $fp = fopen($filePath, 'rb');
        
        // Caching headers de Alta Performance e compatibilidade com ETag
        $mtime = filemtime($filePath);
        $etag = md5($filePath . $mtime . $size);
        header('Cache-Control: public, max-age=86400');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('ETag: "' . $etag . '"');
        
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH'], '"') === $etag) {
            fclose($fp);
            http_response_code(304);
            exit;
        }

        $start = 0;
        $end = $size - 1;
        if (isset($_SERVER['HTTP_RANGE'])) {
            if (preg_match('/bytes=\h*(\d+)-(\d*)[\D.*]?/i', $_SERVER['HTTP_RANGE'], $matches)) {
                $start = intval($matches[1]);
                if (!empty($matches[2])) {
                    $end = intval($matches[2]);
                }
            }
            if ($end >= $size) {
                $end = $size - 1;
            }
            if ($start >= $size || $start > $end) {
                fclose($fp);
                header('HTTP/1.1 416 Range Not Satisfiable');
                header("Content-Range: bytes */$size");
                exit;
            }
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$size");
            header("Content-Length: " . ($end - $start + 1));
            fseek($fp, $start);
        } else {
            header('HTTP/1.1 200 OK');
            header("Content-Length: $size");
        }
        $localExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'mp4' => 'audio/mp4',
            'aac' => 'audio/aac',
            'ogg' => 'audio/ogg',
            'opus' => 'audio/ogg',
            'wav' => 'audio/wav',
            'flac' => 'audio/flac',
            'webm' => 'audio/webm'
        ];
        header("Content-Type: " . ($mimeMap[$localExt] ?? 'audio/mpeg'));
        header("Accept-Ranges: bytes");
        while (!feof($fp) && ($start <= $end)) {
            $chunk = min(8192, $end - $start + 1);
            echo fread($fp, $chunk);
            flush();
            $start += $chunk;
        }
        fclose($fp);
        exit;

    case 'download_track':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
        }
        $id = intval($_GET['id'] ?? 0);
        $table = get_song_table_by_id($pdo, $id);
        $stmt = $pdo->prepare("SELECT file_name, title FROM `" . $table . "` WHERE id = ?");
        $stmt->execute([$id]);
        $song = $stmt->fetch();
        if (!$song) {
            http_response_code(404);
            exit("Não encontrado");
        }
        $configuredMusicBaseDl = rtrim(phplayer_get_music_dir($pdo), "/\\") . '/';
        $filePath = $configuredMusicBaseDl . $song['file_name'];
        if (!file_exists($filePath)) {
            $filePath = UPLOAD_DIR . $song['file_name'];
        }
        if (!file_exists($filePath)) {
            $filePath = __DIR__ . '/music/' . $song['file_name'];
        }
        if (!file_exists($filePath)) {
            http_response_code(404);
            exit("Sem arquivo");
        }
        if (ob_get_level()) {
            ob_end_clean();
        }
        $filename = str_replace('"', '_', $song['title']) . '.mp3';
        $fallbackFilename = preg_replace('/[^a-zA-Z0-9_\\-\\.]/', '_', $song['title']) . '.mp3';
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fallbackFilename . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;

    case 'download_album':
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: Recursos de administrador são restritos.', 'success' => false]));
        }
        $albumName = $_GET['album'] ?? '';
        if (empty($albumName)) {
            http_response_code(400);
            exit("Álbum não especificado");
        }
        $tables = get_songs_tables($pdo);
        $songs = [];
        foreach ($tables as $t) {
            $stmt = $pdo->prepare("SELECT id, file_name, title FROM `" . $t . "` WHERE album = ?");
            $stmt->execute([$albumName]);
            $songs = array_merge($songs, $stmt->fetchAll());
        }
        if (empty($songs)) {
            http_response_code(404);
            exit("Álbum vazio ou não encontrado");
        }
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            $zipFile = tempnam(sys_get_temp_dir(), 'album_zip');
            $configuredMusicBaseAlb = rtrim(phplayer_get_music_dir($pdo), "/\\") . '/';
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                foreach ($songs as $song) {
                    $filePath = $configuredMusicBaseAlb . $song['file_name'];
                    if (!file_exists($filePath)) {
                        $filePath = UPLOAD_DIR . $song['file_name'];
                    }
                    if (!file_exists($filePath)) {
                        $filePath = __DIR__ . '/music/' . $song['file_name'];
                    }
                    if (file_exists($filePath)) {
                        $safeTitle = preg_replace('/[^a-zA-Z0-9_\\-\\.\\s]/i', '', $song['title']);
                        if (empty($safeTitle)) {
                            $safeTitle = "track_" . $song['id'];
                        }
                        $zip->addFile($filePath, $safeTitle . '.mp3');
                    }
                }
                $zip->close();
                if (ob_get_level()) {
                    ob_end_clean();
                }
                $filename = str_replace('"', '_', $albumName) . '.zip';
                $fallbackFilename = preg_replace('/[^a-zA-Z0-9_\\-\\.]/', '_', $albumName) . '.zip';
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $fallbackFilename . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
                header('Content-Length: ' . filesize($zipFile));
                readfile($zipFile);
                unlink($zipFile);
                exit;
            } else {
                http_response_code(500);
                exit("Erro ao criar arquivo ZIP");
            }
        } else {
            http_response_code(500);
            exit("A extensão ZipArchive do PHP não está instalada neste servidor.");
        }

    

    case 'files_list':
        $subpath = isset($_GET['path']) ? $_GET['path'] : '';
        $resolved = phplayer_resolve_file_manager_path($pdo, $subpath, false);

        if ($resolved === false) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado ou diretório não encontrado dentro das pastas selecionadas (music, videos, clipes).']));
        }

        if (!empty($resolved['is_virtual_root'])) {
            $cfg = phplayer_get_media_dirs_config($pdo);
            $rootsDef = [
                [
                    'key' => 'music',
                    'name' => 'music',
                    'display_label' => 'Músicas (music)',
                    'configured_path' => $cfg['music_dir'],
                    'real_path' => $cfg['music_real'],
                    'exists' => $cfg['music_exists']
                ],
                [
                    'key' => 'videos',
                    'name' => 'videos',
                    'display_label' => 'Vídeos / Shows',
                    'configured_path' => $cfg['videos_dir'],
                    'real_path' => $cfg['videos_real'],
                    'exists' => $cfg['videos_exists']
                ],
                [
                    'key' => 'clipes',
                    'name' => 'clipes',
                    'display_label' => 'Clipes',
                    'configured_path' => $cfg['clips_dir'],
                    'real_path' => $cfg['clips_real'],
                    'exists' => $cfg['clips_exists']
                ]
            ];

            $items = [];
            foreach ($rootsDef as $rDef) {
                $stats = ['size' => 0, 'direct_subdirs' => 0, 'total_subdirs' => 0, 'files' => 0];
                $mtime = time();
                if ($rDef['exists'] && $rDef['real_path'] !== '') {
                    $stats = get_dir_size_and_subdirs($rDef['real_path']);
                    $mtime = @filemtime($rDef['real_path']) ?: time();
                }
                $items[] = [
                    'name' => $rDef['name'],
                    'display_label' => $rDef['display_label'],
                    'root_key' => $rDef['key'],
                    'configured_path' => $rDef['configured_path'],
                    'exists' => $rDef['exists'],
                    'path' => $rDef['key'],
                    'is_dir' => true,
                    'is_media_root' => true,
                    'size' => $stats['size'],
                    'direct_subdirs' => $stats['direct_subdirs'],
                    'subdirs_count' => $stats['direct_subdirs'],
                    'total_subdirs' => $stats['total_subdirs'],
                    'files_count' => $stats['files'],
                    'mtime' => $mtime
                ];
            }

            echo json_encode([
                'success' => true,
                'current_path' => '',
                'root_key' => '',
                'is_root' => true,
                'media_dirs' => [
                    'music_dir' => $cfg['music_dir'],
                    'videos_dir' => $cfg['videos_dir'],
                    'clips_dir' => $cfg['clips_dir'],
                    'music_exists' => $cfg['music_exists'],
                    'videos_exists' => $cfg['videos_exists'],
                    'clips_exists' => $cfg['clips_exists']
                ],
                'items' => $items
            ]);
            break;
        }

        $targetDir = $resolved['target_real'];
        $virtualBase = $resolved['virtual_path'];
        $rootKey = $resolved['root_key'];
        $items = [];
        $targetBaseTrim = rtrim($targetDir, '/\\');
        if ($targetBaseTrim === '' && substr($targetDir, 0, 1) === '/') {
            $targetBaseTrim = '';
        }
        $fmEntries = phplayer_list_dir_entries($targetDir);
        foreach ($fmEntries as $entry) {
            if (phplayer_is_system_ignored_dir($entry)) {
                continue;
            }
            $fullPath = $targetBaseTrim . DIRECTORY_SEPARATOR . $entry;
            $relativeItem = $virtualBase . '/' . $entry;
            $isDir = @is_dir($fullPath);

            $dirStats = null;
            if ($isDir) {
                $dirStats = get_dir_size_and_subdirs($fullPath);
                $size = $dirStats['size'];
            } else {
                $size = @filesize($fullPath);
            }
            $mtime = @filemtime($fullPath);

            $items[] = [
                'name' => $entry,
                'path' => $relativeItem,
                'root_key' => $rootKey,
                'is_dir' => $isDir,
                'size' => $size ? (int)$size : 0,
                'direct_subdirs' => $isDir ? $dirStats['direct_subdirs'] : 0,
                'subdirs_count' => $isDir ? $dirStats['direct_subdirs'] : 0,
                'total_subdirs' => $isDir ? $dirStats['total_subdirs'] : 0,
                'files_count' => $isDir ? $dirStats['files'] : 0,
                'mtime' => $mtime ? $mtime : time()
            ];
        }
        usort($items, function($a, $b) {
            if ($a['is_dir'] && !$b['is_dir']) return -1;
            if (!$a['is_dir'] && $b['is_dir']) return 1;
            return strcasecmp($a['name'], $b['name']);
        });
        echo json_encode([
            'success' => true,
            'current_path' => $virtualBase,
            'root_key' => $rootKey,
            'configured_path' => $resolved['configured'],
            'is_root' => false,
            'items' => $items
        ]);
        break;

    case 'files_create_dir':
        $subpath = isset($_POST['path']) ? trim($_POST['path']) : '';
        $subpathClean = trim($subpath, '/\\');
        if (empty($subpathClean) || $subpathClean === '.' || $subpathClean === 'root') {
            $subpathClean = 'music';
        }
        $resolved = phplayer_resolve_file_manager_path($pdo, $subpathClean, false);
        if ($resolved === false || !empty($resolved['is_virtual_root']) || !is_dir($resolved['target_real'])) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: destino inválido ou fora dos diretórios configurados (music, videos, clipes).']));
        }
        $parentDir = $resolved['target_real'];

        $newDirName = isset($_POST['name']) ? trim($_POST['name']) : '';
        $newDirName = preg_replace('/[^\p{L}\p{N}_\-\s\.]/u', '', $newDirName);
        $newDirName = trim($newDirName);
        if (empty($newDirName) || $newDirName === '.' || $newDirName === '..') {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome da pasta inválido.']));
        }
        $newDirPath = $parentDir . DIRECTORY_SEPARATOR . $newDirName;
        if (file_exists($newDirPath)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Uma pasta ou arquivo com este nome já existe.']));
        }
        if (@mkdir($newDirPath, 0777, true)) {
            @chmod($newDirPath, 0777);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            exit(json_encode(['error' => 'Falha ao criar pasta. Verifique permissões de gravação.']));
        }
        break;

    case 'files_delete':
        $subpath = isset($_POST['path']) ? trim($_POST['path']) : '';
        $resolved = phplayer_resolve_file_manager_path($pdo, $subpath, false);

        if ($resolved === false || !empty($resolved['is_virtual_root']) || !empty($resolved['is_root_dir'])) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: não é permitido excluir diretórios raiz configurados (music, videos, clipes).']));
        }
        $targetPath = $resolved['target_real'];
        $protected = ['index.php', 'api.php', 'config.php', 'mobile.php', 'debug.php', 'package.json', 'server.ts', 'tsconfig.json', '.env', '.env.example', 'node_modules', 'src', 'dist', 'api_errors.log'];
        $targetName = basename($targetPath);
        if (in_array(strtolower($targetName), $protected)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Protegido do sistema.']));
        }
        if (!function_exists('rmdir_recursive_php')) {
            function rmdir_recursive_php($dir) {
                if (empty($dir) || !file_exists($dir)) {
                    return true;
                }
                @chmod($dir, 0777);
                if (!is_dir($dir)) {
                    return @unlink($dir);
                }
                $scan = @scandir($dir);
                if ($scan === false) {
                    return false;
                }
                $items = array_diff($scan, ['.', '..']);
                $success = true;
                foreach ($items as $item) {
                    $path = $dir . DIRECTORY_SEPARATOR . $item;
                    if (is_dir($path)) {
                        if (!rmdir_recursive_php($path)) {
                            $success = false;
                        }
                    } else {
                        @chmod($path, 0777);
                        if (!@unlink($path)) {
                            $success = false;
                        }
                    }
                }
                if (file_exists($dir) && is_dir($dir)) {
                    return $success ? @rmdir($dir) : false;
                }
                return true;
            }
        }
        if (rmdir_recursive_php($targetPath)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            exit(json_encode(['error' => 'Falha ao excluir arquivo ou pasta. Verifique as permissões de gravação do servidor.']));
        }
        break;

    case 'files_rename':
        $oldSubpath = isset($_POST['old_path']) ? trim($_POST['old_path']) : '';
        $newSubpath = isset($_POST['new_path']) ? trim($_POST['new_path']) : '';
        if (empty($oldSubpath) || empty($newSubpath)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Caminhos vazios.']));
        }

        $resolvedOld = phplayer_resolve_file_manager_path($pdo, $oldSubpath, false);
        if ($resolvedOld === false || !empty($resolvedOld['is_virtual_root']) || !empty($resolvedOld['is_root_dir'])) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado à pasta de origem ou protegida.']));
        }

        $newSubpathNorm = trim(str_replace('\\', '/', $newSubpath), '/');
        $newParentSub = dirname($newSubpathNorm);
        $newLeafName = basename($newSubpathNorm);
        if ($newParentSub === '.' || $newParentSub === '/' || empty($newParentSub) || empty($newLeafName) || $newLeafName === '.' || $newLeafName === '..') {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: destino inválido.']));
        }
        $resolvedNewParent = phplayer_resolve_file_manager_path($pdo, $newParentSub, false);
        if ($resolvedNewParent === false || !empty($resolvedNewParent['is_virtual_root']) || !is_dir($resolvedNewParent['target_real'])) {
            http_response_code(403);
            exit(json_encode(['error' => 'Destino inválido ou fora dos diretórios configurados.']));
        }

        $oldPath = $resolvedOld['target_real'];
        $newPath = $resolvedNewParent['target_real'] . DIRECTORY_SEPARATOR . $newLeafName;

        $protected = ['index.php', 'api.php', 'config.php', 'mobile.php', 'debug.php', 'package.json', 'server.ts', 'tsconfig.json', '.env', '.env.example', 'node_modules', 'src', 'dist', 'api_errors.log'];
        $oldName = basename($oldPath);
        if (in_array(strtolower($oldName), $protected) || in_array(strtolower($newLeafName), $protected)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Este arquivo ou pasta é protegido do sistema e não pode ser renomeado.']));
        }
        if (file_exists($newPath)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Um arquivo ou pasta com este nome de destino já existe.']));
        }
        if (@rename($oldPath, $newPath)) {
            // Atualizar registros no banco de dados caso o item renomeado esteja na pasta music
            try {
                if ($resolvedOld['root_key'] === 'music' && $resolvedNewParent['root_key'] === 'music') {
                    $oldRelMusic = $resolvedOld['sub_rel'];
                    $newRelMusic = ($resolvedNewParent['sub_rel'] !== '' ? ($resolvedNewParent['sub_rel'] . '/') : '') . $newLeafName;
                    if ($oldRelMusic !== '' && function_exists('get_songs_tables')) {
                        $tables = get_songs_tables($pdo);
                        foreach ($tables as $t) {
                            $stmt = $pdo->prepare("UPDATE `$t` SET file_name = REPLACE(file_name, ?, ?) WHERE file_name = ? OR file_name LIKE ?");
                            $stmt->execute([$oldRelMusic, $newRelMusic, $oldRelMusic, $oldRelMusic . '/%']);
                        }
                    }
                }
            } catch (Exception $dbErr) {}
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            exit(json_encode(['error' => 'Falha ao renomear arquivo ou pasta.']));
        }
        break;

    case 'files_upload':
        $subpath = isset($_POST['path']) ? trim($_POST['path']) : '';
        $relativePath = isset($_POST['relative_path']) ? trim($_POST['relative_path']) : '';

        $subpathClean = trim($subpath, '/\\');
        if (empty($subpathClean) || $subpathClean === '.' || $subpathClean === 'root') {
            $subpathClean = 'music';
        }
        $resolvedTarget = phplayer_resolve_file_manager_path($pdo, $subpathClean, true);
        if ($resolvedTarget === false || !empty($resolvedTarget['is_virtual_root']) || !is_dir($resolvedTarget['target_real'])) {
            http_response_code(403);
            exit(json_encode(['error' => 'Acesso negado: pasta de destino fora dos diretórios configurados (music, videos, clipes).']));
        }
        $targetDir = $resolvedTarget['target_real'];

        if (!isset($_FILES['file'])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Nenhum arquivo enviado.']));
        }
        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            exit(json_encode(['error' => 'Erro no upload do arquivo (Código: ' . $file['error'] . ').']));
        }

        $destDir = $targetDir;
        $origName = basename($file['name']);
        $origExt = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $uploadedName = $origName;

        // Processar subpastas aninhadas via relative_path (ex: Artista/Album/musica.mp3 ou Artista/Show.mp4)
        if (!empty($relativePath)) {
            $relativePath = str_replace('\\', '/', $relativePath);
            $rawSegments = explode('/', $relativePath);
            $cleanSegments = [];
            foreach ($rawSegments as $seg) {
                $seg = trim($seg);
                $clean = preg_replace('/[^\p{L}\p{N}_\-\.\s\(\)\[\]]/u', '', $seg);
                $clean = trim($clean);
                if ($clean !== '' && $clean !== '.' && $clean !== '..') {
                    $cleanSegments[] = $clean;
                }
            }
            if (count($cleanSegments) > 0) {
                $leafName = array_pop($cleanSegments);
                if (!empty($leafName)) {
                    $uploadedName = $leafName;
                }
                if (count($cleanSegments) > 0) {
                    $subDirRel = implode(DIRECTORY_SEPARATOR, $cleanSegments);
                    $destDir = $targetDir . DIRECTORY_SEPARATOR . $subDirRel;
                    if (!file_exists($destDir)) {
                        @mkdir($destDir, 0777, true);
                        @chmod($destDir, 0777);
                    }
                }
            }
        }

        // Sanitizar nome do arquivo
        $cleanBaseName = preg_replace('/[^\p{L}\p{N}_\-\.\s\(\)\[\]]/u', '', $uploadedName);
        $cleanBaseName = trim($cleanBaseName);
        if (empty($cleanBaseName)) {
            $uploadedName = 'upload_' . uniqid() . ($origExt ? '.' . $origExt : '');
        } else {
            $uploadedName = $cleanBaseName;
        }

        // Segurança: bloquear envio de scripts executáveis
        $ext = strtolower(pathinfo($uploadedName, PATHINFO_EXTENSION));
        $disallowedExts = ['php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'cgi', 'sh', 'bash', 'exe', 'bat', 'cmd', 'py', 'pl', 'htaccess'];
        if (in_array($ext, $disallowedExts)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Upload negado: tipo de arquivo não permitido por segurança.']));
        }

        $protected = ['index.php', 'api.php', 'config.php', 'mobile.php', 'debug.php', 'package.json', 'server.ts', 'tsconfig.json', '.env', '.env.example', 'version.php', 'changelog.php', 'shared.php'];
        if (in_array(strtolower($uploadedName), $protected)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Upload negado: impossível sobrescrever arquivo protegido do sistema.']));
        }

        if (!file_exists($destDir)) {
            @mkdir($destDir, 0777, true);
            @chmod($destDir, 0777);
        }
        $realDestDir = @realpath($destDir);
        $rootPrefixUp = rtrim($resolvedTarget['root_real'], "/\\") . DIRECTORY_SEPARATOR;
        if ($realDestDir === false || ($realDestDir !== $resolvedTarget['root_real'] && strpos($realDestDir, $rootPrefixUp) !== 0)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Destino de upload fora dos limites permitidos.']));
        }
        $destPath = $realDestDir . DIRECTORY_SEPARATOR . $uploadedName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            @chmod($destPath, 0666);
            $relFromRoot = trim(str_replace('\\', '/', substr($destPath, strlen($resolvedTarget['root_real']))), '/');
            echo json_encode([
                'success' => true,
                'filename' => $uploadedName,
                'dest' => $resolvedTarget['root_key'] . '/' . $relFromRoot,
                'relative' => $resolvedTarget['root_key'] . '/' . $relFromRoot
            ]);
        } else {
            http_response_code(500);
            exit(json_encode(['error' => 'Falha ao mover arquivo enviado para o destino. Verifique permissões de gravação na pasta do servidor.']));
        }
        break;

    case 'media_dirs_config':
        if ($method === 'POST') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $cur = phplayer_get_media_dirs_config($pdo);
            $musicDir = array_key_exists('music_dir', $input) ? trim((string)$input['music_dir']) : $cur['music_dir'];
            $videosDir = array_key_exists('videos_dir', $input)
                ? trim((string)$input['videos_dir'])
                : (array_key_exists('shows_dir', $input) ? trim((string)$input['shows_dir']) : $cur['videos_dir']);
            $clipsDir = array_key_exists('clips_dir', $input) ? trim((string)$input['clips_dir']) : $cur['clips_dir'];

            $showsEnabled = array_key_exists('shows_enabled', $input) ? (!empty($input['shows_enabled']) ? '1' : '0') : ($cur['shows_enabled'] ? '1' : '0');
            $clipsEnabled = array_key_exists('clips_enabled', $input) ? (!empty($input['clips_enabled']) ? '1' : '0') : ($cur['clips_enabled'] ? '1' : '0');
            $ffmpegPathIn = array_key_exists('ffmpeg_path', $input) ? trim((string)$input['ffmpeg_path']) : $cur['ffmpeg_path'];

            if ($musicDir === '') $musicDir = 'music';
            if ($videosDir === '') $videosDir = 'shows';
            if ($clipsDir === '') $clipsDir = 'clipes';

            if (strpos($musicDir, "\0") !== false || strpos($videosDir, "\0") !== false || strpos($clipsDir, "\0") !== false || strpos($ffmpegPathIn, "\0") !== false) {
                http_response_code(400);
                exit(json_encode(['error' => 'Caminho de diretório inválido.', 'success' => false]));
            }

            if (!empty($input['create_music_dir'])) {
                phplayer_resolve_dir_path($musicDir, true);
            }
            if (!empty($input['create_videos_dir']) || !empty($input['create_shows_dir'])) {
                phplayer_resolve_dir_path($videosDir, true);
            }
            if (!empty($input['create_clips_dir'])) {
                phplayer_resolve_dir_path($clipsDir, true);
            }

            $stmtSaveDir = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmtSaveDir->execute(['music_dir', $musicDir]);
            $stmtSaveDir->execute(['videos_shows_dir', $videosDir]);
            $stmtSaveDir->execute(['videos_clips_dir', $clipsDir]);
            $stmtSaveDir->execute(['videos_shows_enabled', $showsEnabled]);
            $stmtSaveDir->execute(['videos_clips_enabled', $clipsEnabled]);
            $stmtSaveDir->execute(['ffmpeg_path', $ffmpegPathIn]);

            $updated = phplayer_get_media_dirs_config($pdo);
            $ffmpegDiagPost = phplayer_get_ffmpeg_diagnostics($updated['ffmpeg_path']);
            $showsScan = phplayer_scan_video_library($pdo, $updated['videos_dir'], 'shows', true);
            $clipsScan = phplayer_scan_video_library($pdo, $updated['clips_dir'], 'clips', true);
            $musicSubfolders = 0;
            $musicSubList = [];
            if ($updated['music_exists'] && $updated['music_real'] !== '') {
                $mBase = rtrim($updated['music_real'], '/\\');
                foreach (phplayer_list_dir_entries($updated['music_real']) as $me) {
                    if (strpos($me, '.') !== 0 && !phplayer_is_system_ignored_dir($me) && phplayer_dir_is_accessible($mBase . DIRECTORY_SEPARATOR . $me)) {
                        $musicSubfolders++;
                        $musicSubList[] = $me;
                    }
                }
            }
            $musicLogFile = phplayer_get_media_log_meta('music')['file'];
            $musicLogClear = !file_exists($musicLogFile);
            phplayer_write_media_log('music', "=== VERIFICAÇÃO DE DIRETÓRIO DE MÚSICAS (CONFIGURAÇÃO SALVA) ===", $musicLogClear);
            phplayer_write_media_log('music', "Pasta configurada: '{$updated['music_dir']}' | Resolvida: " . ($updated['music_exists'] ? str_replace('\\', '/', $updated['music_real']) : 'NÃO ENCONTRADA'));
            phplayer_write_media_log('music', "Subpastas diretas encontradas: {$musicSubfolders}" . (count($musicSubList) > 0 ? (" [" . implode(', ', array_slice($musicSubList, 0, 20)) . (count($musicSubList) > 20 ? ', ...' : '') . "]") : ''));

            echo json_encode([
                'success' => true,
                'message' => 'Configurações e diretórios de Músicas, Shows e Clipes salvos com sucesso!',
                'music_dir' => $updated['music_dir'],
                'videos_dir' => $updated['videos_dir'],
                'shows_dir' => $updated['videos_dir'],
                'clips_dir' => $updated['clips_dir'],
                'shows_enabled' => $updated['shows_enabled'],
                'clips_enabled' => $updated['clips_enabled'],
                'ffmpeg_path' => $updated['ffmpeg_path'],
                'ffmpeg_available' => $ffmpegDiagPost['ffmpeg_available'],
                'ffmpeg_resolved' => $ffmpegDiagPost['ffmpeg_path'],
                'ffmpeg_version' => $ffmpegDiagPost['ffmpeg_version'],
                'ffprobe_available' => $ffmpegDiagPost['ffprobe_available'],
                'ffmpeg_reason' => $ffmpegDiagPost['ffmpeg_reason'],
                'music_exists' => $updated['music_exists'],
                'videos_exists' => $updated['videos_exists'],
                'shows_dir_exists' => $showsScan['dir_exists'],
                'clips_exists' => $updated['clips_exists'],
                'clips_dir_exists' => $clipsScan['dir_exists'],
                'music_real' => str_replace('\\', '/', $updated['music_real']),
                'videos_real' => str_replace('\\', '/', $updated['videos_real']),
                'clips_real' => str_replace('\\', '/', $updated['clips_real']),
                'music_folders_count' => $musicSubfolders,
                'shows_subdirs_count' => $showsScan['direct_subdirs_count'],
                'shows_count' => $showsScan['total_videos'],
                'shows_artists_count' => $showsScan['total_artists'],
                'clips_subdirs_count' => $clipsScan['direct_subdirs_count'],
                'clips_count' => $clipsScan['total_videos'],
                'clips_artists_count' => $clipsScan['total_artists']
            ]);
            break;
        }

        $cfgOut = phplayer_get_media_dirs_config($pdo);
        $ffmpegDiagGet = phplayer_get_ffmpeg_diagnostics($cfgOut['ffmpeg_path']);
        $writeShowsInitLog = !file_exists(phplayer_get_media_log_meta('shows')['file']);
        $writeClipsInitLog = !file_exists(phplayer_get_media_log_meta('clips')['file']);
        $showsScan = phplayer_scan_video_library($pdo, $cfgOut['videos_dir'], 'shows', $writeShowsInitLog);
        $clipsScan = phplayer_scan_video_library($pdo, $cfgOut['clips_dir'], 'clips', $writeClipsInitLog);
        $musicSubfolders = 0;
        if ($cfgOut['music_exists'] && $cfgOut['music_real'] !== '') {
            $mBase = rtrim($cfgOut['music_real'], '/\\');
            foreach (phplayer_list_dir_entries($cfgOut['music_real']) as $me) {
                if (strpos($me, '.') !== 0 && !phplayer_is_system_ignored_dir($me) && phplayer_dir_is_accessible($mBase . DIRECTORY_SEPARATOR . $me)) {
                    $musicSubfolders++;
                }
            }
        }
        if (!file_exists(phplayer_get_media_log_meta('music')['file'])) {
            phplayer_write_media_log('music', "Pasta configurada: '{$cfgOut['music_dir']}' | Resolvida: " . ($cfgOut['music_exists'] ? str_replace('\\', '/', $cfgOut['music_real']) : 'NÃO ENCONTRADA') . " | Subpastas diretas: {$musicSubfolders}", true, '=== VERIFICAÇÃO INICIAL DA PASTA DE MÚSICAS ===');
        }
        echo json_encode([
            'success' => true,
            'music_dir' => $cfgOut['music_dir'],
            'videos_dir' => $cfgOut['videos_dir'],
            'shows_dir' => $cfgOut['videos_dir'],
            'clips_dir' => $cfgOut['clips_dir'],
            'shows_enabled' => $cfgOut['shows_enabled'],
            'clips_enabled' => $cfgOut['clips_enabled'],
            'ffmpeg_path' => $cfgOut['ffmpeg_path'],
            'ffmpeg_available' => $ffmpegDiagGet['ffmpeg_available'],
            'ffmpeg_resolved' => $ffmpegDiagGet['ffmpeg_path'],
            'ffmpeg_version' => $ffmpegDiagGet['ffmpeg_version'],
            'ffprobe_available' => $ffmpegDiagGet['ffprobe_available'],
            'ffmpeg_reason' => $ffmpegDiagGet['ffmpeg_reason'],
            'music_exists' => $cfgOut['music_exists'],
            'videos_exists' => $cfgOut['videos_exists'],
            'shows_dir_exists' => $showsScan['dir_exists'],
            'clips_exists' => $cfgOut['clips_exists'],
            'clips_dir_exists' => $clipsScan['dir_exists'],
            'music_real' => str_replace('\\', '/', $cfgOut['music_real']),
            'videos_real' => str_replace('\\', '/', $cfgOut['videos_real']),
            'clips_real' => str_replace('\\', '/', $cfgOut['clips_real']),
            'music_folders_count' => $musicSubfolders,
            'shows_subdirs_count' => $showsScan['direct_subdirs_count'],
            'shows_count' => $showsScan['total_videos'],
            'shows_artists_count' => $showsScan['total_artists'],
            'clips_subdirs_count' => $clipsScan['direct_subdirs_count'],
            'clips_count' => $clipsScan['total_videos'],
            'clips_artists_count' => $clipsScan['total_artists']
        ]);
        break;

    case 'videos_scan':
        $scanType = strtolower(trim((string)($_GET['type'] ?? $input['type'] ?? 'all')));
        if (!in_array($scanType, ['shows', 'clips', 'all'], true)) {
            $scanType = 'all';
        }
        // Opcionalmente salvar caminhos informados no POST antes de escanear
        if ($method === 'POST' && (!empty($input['videos_dir']) || !empty($input['shows_dir']) || !empty($input['clips_dir']))) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmtSaveScan = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $vDirIn = trim((string)($input['videos_dir'] ?? $input['shows_dir'] ?? ''));
            $cDirIn = trim((string)($input['clips_dir'] ?? ''));
            if ($vDirIn !== '' && strpos($vDirIn, "\0") === false) {
                $stmtSaveScan->execute(['videos_shows_dir', $vDirIn]);
            }
            if ($cDirIn !== '' && strpos($cDirIn, "\0") === false) {
                $stmtSaveScan->execute(['videos_clips_dir', $cDirIn]);
            }
        }
        $cfgScan = phplayer_get_media_dirs_config($pdo);
        $showsRes = ($scanType === 'all' || $scanType === 'shows') ? phplayer_scan_video_library($pdo, $cfgScan['videos_dir'], 'shows', true) : null;
        $clipsRes = ($scanType === 'all' || $scanType === 'clips') ? phplayer_scan_video_library($pdo, $cfgScan['clips_dir'], 'clips', true) : null;

        echo json_encode([
            'success' => true,
            'type' => $scanType,
            'videos_dir' => $cfgScan['videos_dir'],
            'clips_dir' => $cfgScan['clips_dir'],
            'videos_real' => str_replace('\\', '/', $cfgScan['videos_real']),
            'clips_real' => str_replace('\\', '/', $cfgScan['clips_real']),
            'shows_dir_exists' => $showsRes ? $showsRes['dir_exists'] : $cfgScan['videos_exists'],
            'shows_subdirs_count' => $showsRes ? $showsRes['direct_subdirs_count'] : 0,
            'shows_count' => $showsRes ? $showsRes['total_videos'] : 0,
            'shows_artists_count' => $showsRes ? $showsRes['total_artists'] : 0,
            'clips_dir_exists' => $clipsRes ? $clipsRes['dir_exists'] : $cfgScan['clips_exists'],
            'clips_subdirs_count' => $clipsRes ? $clipsRes['direct_subdirs_count'] : 0,
            'clips_count' => $clipsRes ? $clipsRes['total_videos'] : 0,
            'clips_artists_count' => $clipsRes ? $clipsRes['total_artists'] : 0
        ]);
        break;

    case 'podcasts':
        if ($method === 'GET') {
            $podcastTracks = [];
            try {
                $tables = function_exists('get_songs_tables') ? get_songs_tables($pdo) : ['songs'];
                foreach ($tables as $tbl) {
                    $q = $pdo->query("SELECT * FROM `" . $tbl . "` WHERE LOWER(genre) LIKE '%podcast%' OR LOWER(file_name) LIKE 'podcast/%' OR LOWER(file_name) LIKE '%/podcast/%' OR LOWER(artist) = 'podcast' OR LOWER(album) = 'podcast'");
                    if ($q) {
                        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
                        if (is_array($rows)) {
                            $podcastTracks = array_merge($podcastTracks, $rows);
                        }
                    }
                }
                usort($podcastTracks, function($a, $b) {
                    $ta = strtotime($a['created_at'] ?? '1970-01-01');
                    $tb = strtotime($b['created_at'] ?? '1970-01-01');
                    if ($ta == $tb) return intval($b['id'] ?? 0) - intval($a['id'] ?? 0);
                    return $tb - $ta;
                });
            } catch (Throwable $podEx) {
                $stmt = $pdo->query("SELECT * FROM songs WHERE genre = 'Podcast'");
                $podcastTracks = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            }
            $podcastsMap = [];

            foreach ($podcastTracks as $t) {
                $podName = $t['album'];
                if (!isset($podcastsMap[$podName])) {
                    $feedUrlFromDb = '';
                    $limitFromDb = 5;
                    $coverFromDb = $t['cover_url'] ?? '';
                    $artistFromDb = $t['artist'] ?? $podName;

                    try {
                        $stmtUrl = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                        $stmtUrl->execute(["podcast_feed_" . $podName]);
                        $feedUrlFromDb = $stmtUrl->fetchColumn() ?: '';
                        
                        $stmtLimit = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                        $stmtLimit->execute(["podcast_limit_" . $podName]);
                        $limitVal = $stmtLimit->fetchColumn();
                        if ($limitVal !== false && $limitVal !== null) {
                            $limitFromDb = ($limitVal === 'all' || $limitVal === '0') ? 'all' : intval($limitVal);
                        }

                        $stmtCov = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                        $stmtCov->execute(["podcast_cover_" . $podName]);
                        $covVal = $stmtCov->fetchColumn();
                        if (!empty($covVal)) {
                            $coverFromDb = $covVal;
                        }

                        $stmtArt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                        $stmtArt->execute(["podcast_artist_" . $podName]);
                        $artVal = $stmtArt->fetchColumn();
                        if (!empty($artVal)) {
                            $artistFromDb = $artVal;
                        }
                    } catch (Exception $e) {}

                    $podcastsMap[$podName] = [
                        'name' => $podName,
                        'artist' => $artistFromDb,
                        'coverUrl' => $coverFromDb ?: 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=150',
                        'feedUrl' => $feedUrlFromDb,
                        'limit' => $limitFromDb,
                        'episodes' => []
                    ];
                }
                $epCoverResolved = !empty($t['cover_url']) ? $t['cover_url'] : ($podcastsMap[$podName]['coverUrl'] ?? '');
                $epRemoteUrl = '';
                $epRel = ltrim(str_replace('\\', '/', (string)($t['file_name'] ?? '')), '/');
                if (stripos($epRel, 'http://') === 0 || stripos($epRel, 'https://') === 0) {
                    $epRemoteUrl = $epRel;
                } else {
                    $epPodRel = preg_replace('#^podcast/#i', '', $epRel);
                    $musicDirPod = rtrim(phplayer_get_music_dir($pdo), '/\\') . '/';
                    $sidecarCands = [
                        (defined('PODCAST_DIR') ? rtrim(PODCAST_DIR, '/\\') . '/' . $epPodRel . '.url' : ''),
                        $musicDirPod . $epRel . '.url',
                        $musicDirPod . 'podcast/' . $epPodRel . '.url',
                        rtrim(UPLOAD_DIR, '/\\') . '/' . $epRel . '.url',
                        rtrim(UPLOAD_DIR, '/\\') . '/podcast/' . $epPodRel . '.url',
                        __DIR__ . '/podcast/' . $epPodRel . '.url'
                    ];
                    foreach ($sidecarCands as $sc) {
                        if ($sc !== '' && file_exists($sc) && is_file($sc)) {
                            $u = str_replace(["\r", "\n"], '', trim((string)@file_get_contents($sc)));
                            if ($u !== '' && (stripos($u, 'http://') === 0 || stripos($u, 'https://') === 0)) {
                                $epRemoteUrl = $u;
                                break;
                            }
                        }
                    }
                }
                $podcastsMap[$podName]['episodes'][] = [
                    'id' => strval($t['id']),
                    'title' => $t['title'],
                    'artist' => $t['artist'],
                    'album' => $t['album'],
                    'duration' => intval($t['duration']),
                    'fileName' => $t['file_name'],
                    'fileSize' => intval($t['file_size']),
                    'coverUrl' => $epCoverResolved,
                    'remoteUrl' => $epRemoteUrl,
                    'genre' => $t['genre'],
                    'createdAt' => $t['created_at']
                ];
            }

            // Preservar e incluir todos os canais de podcasts registrados em `settings`
            try {
                $stmtFeeds = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'podcast_feed_%'");
                $savedFeeds = $stmtFeeds ? $stmtFeeds->fetchAll(PDO::FETCH_ASSOC) : [];
                foreach ($savedFeeds as $sf) {
                    $podName = substr($sf['setting_key'], strlen('podcast_feed_'));
                    if (empty($podName)) continue;
                    $feedUrl = trim($sf['setting_value'] ?? '');

                    if (!isset($podcastsMap[$podName])) {
                        $limitVal = 5;
                        try {
                            $stLimit = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                            $stLimit->execute(["podcast_limit_" . $podName]);
                            $lRaw = $stLimit->fetchColumn();
                            if ($lRaw !== false && $lRaw !== null) {
                                $limitVal = ($lRaw === 'all' || $lRaw === '0') ? 'all' : intval($lRaw);
                            }
                        } catch (Exception $e) {}

                        $coverUrl = 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=150';
                        try {
                            $stCov = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                            $stCov->execute(["podcast_cover_" . $podName]);
                            $cRaw = $stCov->fetchColumn();
                            if (!empty($cRaw)) {
                                $coverUrl = $cRaw;
                            }
                        } catch (Exception $e) {}

                        $artistName = $podName;
                        try {
                            $stArt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                            $stArt->execute(["podcast_artist_" . $podName]);
                            $aRaw = $stArt->fetchColumn();
                            if (!empty($aRaw)) {
                                $artistName = $aRaw;
                            }
                        } catch (Exception $e) {}

                        $podcastsMap[$podName] = [
                            'name' => $podName,
                            'artist' => $artistName,
                            'coverUrl' => $coverUrl,
                            'feedUrl' => $feedUrl,
                            'limit' => $limitVal,
                            'episodes' => []
                        ];
                    } else if (empty($podcastsMap[$podName]['feedUrl'])) {
                        $podcastsMap[$podName]['feedUrl'] = $feedUrl;
                    }
                }
            } catch (Exception $e) {}

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array_values($podcastsMap));
        }
        break;

    case 'podcasts_sync':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.', 'success' => false], JSON_UNESCAPED_UNICODE));
        }
        $rawInput = file_get_contents('php://input');
        $dataDecoded = !empty($rawInput) ? json_decode($rawInput, true) : [];
        if (!is_array($dataDecoded) || empty($dataDecoded)) {
            $dataDecoded = is_array($input) ? $input : [];
        }

        $feedUrl = trim($dataDecoded['feedUrl'] ?? $_POST['feedUrl'] ?? $_GET['feedUrl'] ?? '');
        $maxEpisodesRaw = $dataDecoded['maxEpisodes'] ?? $_POST['maxEpisodes'] ?? $_GET['maxEpisodes'] ?? 5;
        
        if (empty($feedUrl)) {
            http_response_code(400);
            exit(json_encode(['error' => 'O endereço feedUrl é obrigatório.', 'success' => false], JSON_UNESCAPED_UNICODE));
        }

        $res = syncSinglePodcastFeed($pdo, $feedUrl, $maxEpisodesRaw);
        if (!empty($res['error'])) {
            http_response_code(400);
            $res['success'] = false;
        } else {
            $res['success'] = true;
        }
        while (ob_get_level()) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        break;

    case 'podcasts_auto_sync':
        try {
            $stmtFeeds = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'podcast_feed_%'");
            $savedFeeds = $stmtFeeds ? $stmtFeeds->fetchAll(PDO::FETCH_ASSOC) : [];

            $synced = [];
            $totalDownloaded = 0;

            foreach ($savedFeeds as $sf) {
                $feedUrl = trim($sf['setting_value'] ?? '');
                if (empty($feedUrl)) continue;

                $podName = str_replace('podcast_feed_', '', $sf['setting_key']);

                $limitKey = 'podcast_limit_' . $podName;
                $stmtLimit = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                $stmtLimit->execute([$limitKey]);
                $limitVal = $stmtLimit->fetchColumn();
                if ($limitVal === false || $limitVal === null) {
                    $limitVal = '5';
                }

                $res = syncSinglePodcastFeed($pdo, $feedUrl, $limitVal, $podName);
                if (!empty($res['success'])) {
                    $synced[] = [
                        'podcast' => $res['podcastName'],
                        'downloaded' => $res['episodeCount'] ?? 0
                    ];
                    $totalDownloaded += ($res['episodeCount'] ?? 0);
                }
            }

            $now = date('Y-m-d H:i:s');
            $stmtLast = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('podcast_last_auto_sync', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmtLast->execute([$now]);

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'syncedCount' => count($synced),
                'downloadedTotal' => $totalDownloaded,
                'lastSync' => strtotime($now),
                'lastSyncDate' => $now,
                'details' => $synced
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Falha na sincronização automática: ' . $e->getMessage()]);
        }
        break;

    case 'podcast_config':
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('podcast_auto_sync_enabled', 'podcast_auto_sync_interval', 'podcast_default_retention', 'podcast_last_auto_sync')");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
            $retentionVal = $rows['podcast_default_retention'] ?? '5';
            $lastSyncRaw = $rows['podcast_last_auto_sync'] ?? null;
            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'enabled' => ($rows['podcast_auto_sync_enabled'] ?? '1') === '1',
                'interval' => intval($rows['podcast_auto_sync_interval'] ?? 3600),
                'retention' => $retentionVal,
                'defaultRetention' => $retentionVal,
                'lastSync' => $lastSyncRaw ? strtotime($lastSyncRaw) : null,
                'lastSyncDate' => $lastSyncRaw
            ]);
        } else if ($method === 'POST') {
            $rawInput = file_get_contents('php://input');
            $data = !empty($rawInput) ? json_decode($rawInput, true) : [];
            if (!is_array($data) || empty($data)) {
                $data = is_array($input) ? $input : [];
            }
            $enabled = isset($data['enabled']) && ($data['enabled'] === true || $data['enabled'] === '1' || $data['enabled'] === 1) ? '1' : '0';
            $interval = intval($data['interval'] ?? 3600);
            if ($interval < 15) $interval = 3600;
            $retention = $data['retention'] ?? $data['defaultRetention'] ?? '5';
            if (!in_array($retention, ['5', '10', '15', 'all'])) {
                $retention = '5';
            }

            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute(['podcast_auto_sync_enabled', $enabled]);
            $stmt->execute(['podcast_auto_sync_interval', strval($interval)]);
            $stmt->execute(['podcast_default_retention', $retention]);

            $stmtLast = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'podcast_last_auto_sync'");
            $lastSyncRaw = $stmtLast ? $stmtLast->fetchColumn() : null;

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'enabled' => $enabled === '1',
                'interval' => $interval,
                'retention' => $retention,
                'defaultRetention' => $retention,
                'lastSync' => $lastSyncRaw ? strtotime($lastSyncRaw) : null,
                'lastSyncDate' => $lastSyncRaw
            ]);
        }
        break;

    case 'podcast_update_limit':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        $rawInput = file_get_contents('php://input');
        $data = !empty($rawInput) ? json_decode($rawInput, true) : [];
        if (!is_array($data) || empty($data)) {
            $data = is_array($input) ? $input : [];
        }
        $podcastName = trim($data['podcastName'] ?? $_POST['podcastName'] ?? '');
        $limitRaw = $data['limit'] ?? $_POST['limit'] ?? 5;

        if (empty($podcastName)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome do podcast é obrigatório.']));
        }

        $isAll = ($limitRaw === 'all' || $limitRaw === 0 || $limitRaw === '0');
        $limitVal = $isAll ? 'all' : strval(intval($limitRaw));
        $maxNum = $isAll ? 0 : intval($limitRaw);

        try {
            $stmtSaveLimit = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmtSaveLimit->execute(["podcast_limit_" . $podcastName, $limitVal]);

            // Se o limite for numérico e finito, excluir excedentes
            if ($maxNum > 0) {
                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM songs WHERE genre = 'Podcast' AND album = ?");
                $stmtCount->execute([$podcastName]);
                $totalEpisodes = intval($stmtCount->fetchColumn());

                if ($totalEpisodes > $maxNum) {
                    $stmtAll = $pdo->prepare("SELECT id, file_name FROM songs WHERE genre = 'Podcast' AND album = ? ORDER BY created_at DESC, id DESC");
                    $stmtAll->execute([$podcastName]);
                    $allEps = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

                    $epsToDelete = array_slice($allEps, $maxNum);
                    foreach ($epsToDelete as $epToDelete) {
                        $epId = $epToDelete['id'];
                        $epFileName = $epToDelete['file_name'];
                        $pathsToDelete = [
                            UPLOAD_DIR . '/' . $epFileName,
                            UPLOAD_DIR . $epFileName,
                            __DIR__ . '/' . $epFileName,
                            (defined('PODCAST_DIR') ? PODCAST_DIR . preg_replace('#^podcast/#', '', $epFileName) : '')
                        ];
                        foreach ($pathsToDelete as $pDel) {
                            if (!empty($pDel)) {
                                if (file_exists($pDel) && is_file($pDel)) @unlink($pDel);
                                if (file_exists($pDel . '.url') && is_file($pDel . '.url')) @unlink($pDel . '.url');
                            }
                        }
                        $stmtDel = $pdo->prepare("DELETE FROM songs WHERE id = ?");
                        $stmtDel->execute([$epId]);
                    }
                }
            }

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'podcastName' => $podcastName, 'limit' => $limitVal]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao atualizar limite: ' . $e->getMessage()]);
        }
        break;

    case 'podcast_delete':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.']));
        }
        $rawInput = file_get_contents('php://input');
        $data = !empty($rawInput) ? json_decode($rawInput, true) : [];
        if (!is_array($data) || empty($data)) {
            $data = is_array($input) ? $input : [];
        }
        $podcastName = trim($data['podcastName'] ?? $_POST['podcastName'] ?? '');
        if (empty($podcastName)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome do podcast é obrigatório.']));
        }

        try {
            // 1. Remover configurações do podcast
            $stmtDelSet = $pdo->prepare("DELETE FROM settings WHERE setting_key IN (?, ?, ?, ?)");
            $stmtDelSet->execute([
                "podcast_feed_" . $podcastName,
                "podcast_limit_" . $podcastName,
                "podcast_cover_" . $podcastName,
                "podcast_artist_" . $podcastName
            ]);

            // 2. Encontrar todos os episódios registrados e excluir arquivos
            $stmtEps = $pdo->prepare("SELECT id, file_name FROM songs WHERE genre = 'Podcast' AND album = ?");
            $stmtEps->execute([$podcastName]);
            $eps = $stmtEps->fetchAll(PDO::FETCH_ASSOC);

            foreach ($eps as $ep) {
                $fName = $ep['file_name'];
                $possibleFiles = [
                    UPLOAD_DIR . '/' . $fName,
                    UPLOAD_DIR . $fName,
                    __DIR__ . '/' . $fName,
                    (defined('PODCAST_DIR') ? PODCAST_DIR . preg_replace('#^podcast/#', '', $fName) : '')
                ];
                foreach ($possibleFiles as $pf) {
                    if (!empty($pf)) {
                        if (file_exists($pf) && is_file($pf)) @unlink($pf);
                        if (file_exists($pf . '.url') && is_file($pf . '.url')) @unlink($pf . '.url');
                    }
                }
            }

            // 3. Excluir registros do banco
            $stmtDelSongs = $pdo->prepare("DELETE FROM songs WHERE genre = 'Podcast' AND album = ?");
            $stmtDelSongs->execute([$podcastName]);

            // 4. Remover pasta do podcast se existir
            $safePodcastName = preg_replace('/[\/\\\?%*:|"<>]/', '-', $podcastName);
            $dirsToRemove = [
                UPLOAD_DIR . '/podcast/' . $safePodcastName,
                (defined('PODCAST_DIR') ? PODCAST_DIR . $safePodcastName : '')
            ];
            foreach ($dirsToRemove as $dr) {
                if (!empty($dr) && file_exists($dr) && is_dir($dr)) {
                    $files = @scandir($dr);
                    if ($files !== false) {
                        foreach (array_diff($files, ['.', '..']) as $f) {
                            @unlink($dr . '/' . $f);
                        }
                    }
                    @rmdir($dr);
                }
            }

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => "Podcast '{$podcastName}' e seus episódios foram removidos com sucesso."]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao excluir podcast: ' . $e->getMessage()]);
        }
        break;

    case 'radios':
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT * FROM radios ORDER BY created_at DESC");
            $radios = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            // Auto-atualizar rádios já cadastradas que ainda apontam para links bloqueados do radios.com.br ou sem resolved_url
            foreach ($radios as &$rRow) {
                $origU = trim($rRow['url'] ?? '');
                $resU = trim($rRow['resolved_url'] ?? '');
                $rName = trim($rRow['name'] ?? '');
                if (empty($resU) || stripos($resU, 'radios.com.br') !== false || (stripos($resU, '.m3u') !== false && stripos($resU, '.m3u8') === false) || stripos($resU, '.pls') !== false) {
                    $betterUrl = resolve_radio_stream_url($origU ?: $resU, $rName);
                    if (!empty($betterUrl) && $betterUrl !== $resU) {
                        $rRow['resolved_url'] = $betterUrl;
                        try {
                            $stUpdR = $pdo->prepare("UPDATE radios SET resolved_url = ? WHERE id = ?");
                            $stUpdR->execute([$betterUrl, $rRow['id']]);
                        } catch (Exception $e) {}
                    }
                }
            }
            unset($rRow);

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($radios);
        } else if ($method === 'POST') {
            if (!is_admin_user($pdo)) {
                http_response_code(403);
                exit(json_encode(['error' => 'Apenas administradores podem cadastrar rádios.']));
            }

            $rawInput = file_get_contents('php://input');
            $dataDecoded = !empty($rawInput) ? json_decode($rawInput, true) : [];
            if (!is_array($dataDecoded) || empty($dataDecoded)) {
                $dataDecoded = is_array($input) ? $input : [];
            }
            $name = trim($dataDecoded['name'] ?? $_POST['name'] ?? '');
            $url = trim($dataDecoded['url'] ?? $_POST['url'] ?? '');

            if (empty($name) || empty($url)) {
                http_response_code(400);
                exit(json_encode(['error' => 'Nome e endereço são obrigatórios.']));
            }

            $resolvedUrl = resolve_radio_stream_url($url, $name);

            $id = 'radio-' . round(microtime(true) * 1000);
            $stmtIns = $pdo->prepare("INSERT INTO radios (id, name, url, resolved_url, created_at) VALUES (?, ?, ?, ?, ?)");
            $stmtIns->execute([$id, $name, $url, $resolvedUrl, date('Y-m-d H:i:s')]);

            while (ob_get_level()) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'radio' => [
                    'id' => $id,
                    'name' => $name,
                    'url' => $url,
                    'resolved_url' => $resolvedUrl,
                    'resolvedUrl' => $resolvedUrl,
                    'createdAt' => date('Y-m-d H:i:s')
                ]
            ]);
        }
        break;

    case 'radios_delete':
        if ($method !== 'DELETE' && $method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas DELETE e POST são permitidos.']));
        }
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['error' => 'Apenas administradores podem remover rádios.']));
        }

        $id = $_GET['id'] ?? '';
        if (empty($id)) {
            $rawInput = file_get_contents('php://input');
            $dataDecoded = !empty($rawInput) ? json_decode($rawInput, true) : [];
            if (!is_array($dataDecoded) || empty($dataDecoded)) {
                $dataDecoded = is_array($input) ? $input : [];
            }
            $id = trim($dataDecoded['id'] ?? '');
        }

        if (empty($id)) {
            http_response_code(400);
            exit(json_encode(['error' => 'O ID da rádio é obrigatório.']));
        }

        $stmtDel = $pdo->prepare("DELETE FROM radios WHERE id = ?");
        $stmtDel->execute([$id]);

        echo json_encode(['success' => true]);
        break;

    case 'lyrics':
        $title = trim($_GET['title'] ?? '');
        $artist = trim($_GET['artist'] ?? '');
        if (empty($title)) {
            http_response_code(400);
            exit(json_encode(['error' => 'O título da música é obrigatório.']));
        }
        
        $opts = [
            "http" => [
                "method" => "GET",
                "header" => "User-Agent: PHPlayerMusicBrowser/1.0 PHP
"
            ]
        ];
        $context = stream_context_create($opts);

        // Pesquisar apenas no Lyrics.ovh
        $url = 'https://api.lyrics.ovh/v1/' . rawurlencode($artist) . '/' . rawurlencode($title);
        $res = @file_get_contents($url, false, $context);
        
        if ($res !== false) {
            $data = json_decode($res, true);
            if (!empty($data['lyrics'])) {
                echo json_encode([
                    'success' => true, 
                    'lyrics' => $data['lyrics'],
                    'source' => 'Lyrics.ovh'
                ]);
                exit(0);
            }
        }
        
        echo json_encode([
            'success' => false, 
            'lyrics' => "Letras não encontradas nos servidores (Lyrics.ovh) para:
\"" . htmlspecialchars($title) . "\" - \"" . htmlspecialchars($artist) . "\""
        ]);
        break;

    case 'log_play':
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $username = trim($input['username'] ?? '');
        $song_id = intval($input['song_id'] ?? 0);
        
        if (empty($username)) {
            $username = !empty($current_username) ? $current_username : ($_SERVER['HTTP_X_USERNAME'] ?? '');
        }
        if (empty($username) || empty($song_id)) {
            echo json_encode(['error' => 'Parâmetros inválidos']);
            break;
        }

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS play_logs (
                id int(11) NOT NULL AUTO_INCREMENT,
                username varchar(100) NOT NULL,
                song_id int(11) NOT NULL,
                played_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $stmt = $pdo->prepare("INSERT INTO play_logs (username, song_id) VALUES (?, ?)");
            $stmt->execute([$username, $song_id]);

            // Atualiza contador de reprodução na tabela songs
            if (function_exists('get_songs_tables')) {
                $tables = get_songs_tables($pdo);
                foreach ($tables as $t) {
                    $stmtUpdate = $pdo->prepare("UPDATE `$t` SET play_count = play_count + 1, last_played = NOW() WHERE id = ?");
                    $stmtUpdate->execute([$song_id]);
                }
            } else {
                $pdo->prepare("UPDATE songs SET play_count = play_count + 1, last_played = NOW() WHERE id = ?")->execute([$song_id]);
            }
        } catch (Exception $e) {}
        
        echo json_encode(['success' => true]);
        break;

    case 'get_play_stats':
        $username = trim($_GET['username'] ?? '');
        if (empty($username)) {
            $username = !empty($current_username) ? $current_username : ($_SERVER['HTTP_X_USERNAME'] ?? '');
        }

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS play_logs (
                id int(11) NOT NULL AUTO_INCREMENT,
                username varchar(100) NOT NULL,
                song_id int(11) NOT NULL,
                played_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (Exception $e) {}

        $topSongs = [];
        $totalSeconds = 0;

        try {
            if (!empty($username) && $username !== 'all') {
                $stmtTop = $pdo->prepare("
                    SELECT s.title, s.artist, s.cover_url, COUNT(p.id) as play_count 
                    FROM play_logs p 
                    JOIN songs s ON p.song_id = s.id 
                    WHERE p.username = ? 
                    GROUP BY p.song_id, s.title, s.artist, s.cover_url 
                    ORDER BY play_count DESC 
                    LIMIT 5
                ");
                $stmtTop->execute([$username]);
                $topSongs = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

                $stmtTime = $pdo->prepare("
                    SELECT COALESCE(SUM(s.duration), 0) as total_seconds 
                    FROM play_logs p 
                    JOIN songs s ON p.song_id = s.id 
                    WHERE p.username = ?
                ");
                $stmtTime->execute([$username]);
                $totalSeconds = (int) $stmtTime->fetchColumn();
            } else {
                $stmtTop = $pdo->query("
                    SELECT s.title, s.artist, s.cover_url, COUNT(p.id) as play_count 
                    FROM play_logs p 
                    JOIN songs s ON p.song_id = s.id 
                    GROUP BY p.song_id, s.title, s.artist, s.cover_url 
                    ORDER BY play_count DESC 
                    LIMIT 5
                ");
                $topSongs = $stmtTop ? $stmtTop->fetchAll(PDO::FETCH_ASSOC) : [];

                $stmtTime = $pdo->query("
                    SELECT COALESCE(SUM(s.duration), 0) as total_seconds 
                    FROM play_logs p 
                    JOIN songs s ON p.song_id = s.id
                ");
                $totalSeconds = (int) ($stmtTime ? $stmtTime->fetchColumn() : 0);
            }

            // Fallback: se play_logs estiver vazio, verificar campo play_count diretamente na tabela songs
            if (empty($topSongs)) {
                $stmtFallback = $pdo->query("
                    SELECT title, artist, cover_url, play_count 
                    FROM songs 
                    WHERE play_count > 0 
                    ORDER BY play_count DESC 
                    LIMIT 5
                ");
                if ($stmtFallback) {
                    $topSongs = $stmtFallback->fetchAll(PDO::FETCH_ASSOC);
                }
                if ($totalSeconds === 0 && !empty($topSongs)) {
                    $stmtTimeFallback = $pdo->query("
                        SELECT COALESCE(SUM(duration * play_count), 0) 
                        FROM songs 
                        WHERE play_count > 0
                    ");
                    if ($stmtTimeFallback) {
                        $totalSeconds = (int) $stmtTimeFallback->fetchColumn();
                    }
                }
            }
        } catch (Exception $e) {
            $topSongs = [];
            $totalSeconds = 0;
        }

        echo json_encode([
            'success' => true,
            'topSongs' => $topSongs,
            'totalSeconds' => $totalSeconds
        ]);
        break;

    case 'get_recommendations':
        $username = trim($_GET['username'] ?? '');
        if (empty($username)) {
            echo json_encode(['error' => 'Parâmetro username ausente']);
            break;
        }
        
        // Obter os 5 artistas mais tocados
        $stmtTopArtists = $pdo->prepare("
            SELECT s.artist, COUNT(p.id) as play_count 
            FROM play_logs p 
            JOIN songs s ON p.song_id = s.id 
            WHERE p.username = ? 
            GROUP BY s.artist 
            ORDER BY play_count DESC 
            LIMIT 5
        ");
        $stmtTopArtists->execute([$username]);
        $topArtists = $stmtTopArtists->fetchAll(PDO::FETCH_COLUMN);
        
        // Obter os 5 gêneros mais tocados
        $stmtTopGenres = $pdo->prepare("
            SELECT s.genre, COUNT(p.id) as play_count 
            FROM play_logs p 
            JOIN songs s ON p.song_id = s.id 
            WHERE p.username = ? AND s.genre != '' AND s.genre != 'Desconhecido'
            GROUP BY s.genre 
            ORDER BY play_count DESC 
            LIMIT 5
        ");
        $stmtTopGenres->execute([$username]);
        $topGenres = $stmtTopGenres->fetchAll(PDO::FETCH_COLUMN);
        
        // Encontrar músicas recomendadas baseadas nos artistas e gêneros, que o usuário ainda não tocou (ou tocou pouco), ordenado aleatoriamente
        // Se não houver top artistas/gêneros, retorna algo aleatório.
        
        $recommendations = [];
        if (!empty($topArtists) || !empty($topGenres)) {
            $artistPlaceholders = implode(',', array_fill(0, count($topArtists), '?'));
            $genrePlaceholders = implode(',', array_fill(0, count($topGenres), '?'));
            
            $query = "SELECT * FROM songs WHERE 1=0 ";
            $params = [];
            
            if (!empty($topArtists)) {
                $query .= " OR artist IN ($artistPlaceholders) ";
                $params = array_merge($params, $topArtists);
            }
            if (!empty($topGenres)) {
                $query .= " OR genre IN ($genrePlaceholders) ";
                $params = array_merge($params, $topGenres);
            }
            
            // Exclude already played heavily? Let's just fetch random from those
            $query .= " ORDER BY RAND() LIMIT 10";
            
            $stmtRec = $pdo->prepare($query);
            $stmtRec->execute($params);
            $recommendations = $stmtRec->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Random tracks if no history
            $stmtRec = $pdo->query("SELECT * FROM songs ORDER BY RAND() LIMIT 10");
            $recommendations = $stmtRec->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            'success' => true,
            'recommendations' => $recommendations
        ]);
        break;

    case 'android_ping':
        $totalSongs = 0;
        $totalArtists = 0;
        $totalAlbums = 0;
        try {
            $totalSongs = (int)$pdo->query("SELECT COUNT(*) FROM songs WHERE LOWER(COALESCE(genre,'')) != 'podcast'")->fetchColumn();
            $totalArtists = (int)$pdo->query("SELECT COUNT(DISTINCT LOWER(TRIM(artist))) FROM songs WHERE LOWER(COALESCE(genre,'')) != 'podcast' AND artist IS NOT NULL AND artist != ''")->fetchColumn();
            $totalAlbums = (int)$pdo->query("SELECT COUNT(DISTINCT album) FROM songs WHERE LOWER(COALESCE(genre,'')) != 'podcast' AND album IS NOT NULL AND album != ''")->fetchColumn();
        } catch (Throwable $ePing) {}

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $baseServerUrl = $proto . '://' . $host . ($dir ? $dir : '');

        $mobileApkPath = __DIR__ . '/phplayer.apk';
        $tvApkPath = __DIR__ . '/phplayertv.apk';
        $lgIpkPath = __DIR__ . '/phplayerlg.ipk';
        $tizenWgtPath = __DIR__ . '/phplayertizen.wgt';
        $alexaWebhookPath = __DIR__ . '/alexa.php';
        $mobileApkExists = is_file($mobileApkPath);
        $tvApkExists = is_file($tvApkPath);
        $lgIpkExists = is_file($lgIpkPath);
        $tizenWgtExists = is_file($tizenWgtPath);
        $alexaExists = is_file($alexaWebhookPath);

        echo json_encode([
            'success' => true,
            'status' => 'online',
            'version' => defined('PHPLAYER_VERSION') ? PHPLAYER_VERSION : '2.0.1',
            'server_url' => $baseServerUrl,
            'api_url' => $baseServerUrl . '/api.php',
            'apks' => [
                'mobile' => [
                    'file' => 'phplayer.apk',
                    'url' => $baseServerUrl . '/phplayer.apk',
                    'exists' => $mobileApkExists,
                    'size' => $mobileApkExists ? (int)@filesize($mobileApkPath) : 0
                ],
                'tv' => [
                    'file' => 'phplayertv.apk',
                    'url' => $baseServerUrl . '/phplayertv.apk',
                    'exists' => $tvApkExists,
                    'size' => $tvApkExists ? (int)@filesize($tvApkPath) : 0
                ],
                'webos' => [
                    'file' => 'phplayerlg.ipk',
                    'url' => $baseServerUrl . '/phplayerlg.ipk',
                    'web_url' => $baseServerUrl . '/lg-webos/',
                    'exists' => $lgIpkExists,
                    'size' => $lgIpkExists ? (int)@filesize($lgIpkPath) : 0
                ],
                'tizen' => [
                    'file' => 'phplayertizen.wgt',
                    'url' => $baseServerUrl . '/phplayertizen.wgt',
                    'web_url' => $baseServerUrl . '/samsung-tizen/',
                    'exists' => $tizenWgtExists,
                    'size' => $tizenWgtExists ? (int)@filesize($tizenWgtPath) : 0
                ],
                'alexa' => [
                    'file' => 'alexa.php',
                    'url' => $baseServerUrl . '/alexa.php',
                    'exists' => $alexaExists,
                    'size' => $alexaExists ? (int)@filesize($alexaWebhookPath) : 0
                ]
            ],
            'stats' => [
                'tracks' => $totalSongs,
                'artists' => $totalArtists,
                'albums' => $totalAlbums
            ],
            'endpoints' => [
                'login' => 'POST api.php?route=login',
                'tracks' => 'GET api.php?route=tracks',
                'stream' => 'GET api.php?route=stream&id={id}',
                'artist_photos' => 'GET api.php?route=artist_photos',
                'favorites' => 'GET api.php?route=favorites&username={user}',
                'favorites_toggle' => 'POST api.php?route=favorites_toggle',
                'playlists' => 'GET api.php?route=playlists&username={user}',
                'radios' => 'GET api.php?route=radios',
                'podcasts' => 'GET api.php?route=podcasts',
                'lyrics' => 'GET api.php?route=lyrics&artist={artist}&title={title}',
                'videos_list' => 'GET api.php?route=videos_list&type={shows|clips}',
                'video_info' => 'GET api.php?route=video_info&type={shows|clips}&file={file}',
                'video_stream' => 'GET api.php?route=video_stream&type={shows|clips}&file={file}',
                'video_chapters' => 'GET api.php?route=video_chapters&file={file}',
                'video_chapters_save' => 'POST api.php?route=video_chapters_save',
                'video_subtitle' => 'GET api.php?route=video_subtitle&type={shows|clips}&file={file}',
                'video_subtitle_download' => 'GET api.php?route=video_subtitle_download&file={file}'
            ]
        ]);
        break;

    case 'check_app_update':
        $platform = strtolower(trim((string)($_GET['platform'] ?? 'android')));
        if (!in_array($platform, ['android', 'android_tv', 'lg', 'tizen'], true)) {
            $platform = 'android';
        }
        $currentVer = trim((string)($_GET['current_version'] ?? ($_GET['current'] ?? '')));
        $currentVer = preg_replace('/[^0-9A-Za-z.\-_]/', '', $currentVer);

        $fileMap = [
            'android' => 'phplayer.apk',
            'android_tv' => 'phplayertv.apk',
            'lg' => 'phplayerlg.ipk',
            'tizen' => 'phplayertizen.wgt'
        ];
        $pkgFile = $fileMap[$platform];

        $ghFetch = function ($url, $timeout = 8) {
            if (function_exists('curl_init')) {
                $ch = @curl_init($url);
                if ($ch) {
                    @curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    @curl_setopt($ch, CURLOPT_MAXREDIRS, 4);
                    @curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                    @curl_setopt($ch, CURLOPT_USERAGENT, 'PHPlayer-AppUpdater/2.0.5');
                    @curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cache-Control: no-cache']);
                    $body = @curl_exec($ch);
                    $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    @curl_close($ch);
                    if ($body !== false && $code >= 200 && $code < 300) {
                        return (string)$body;
                    }
                }
            }
            if (ini_get('allow_url_fopen')) {
                $ctx = stream_context_create([
                    'http' => ['timeout' => $timeout, 'user_agent' => 'PHPlayer-AppUpdater/2.0.5', 'ignore_errors' => true]
                ]);
                $body = @file_get_contents($url, false, $ctx);
                if ($body !== false) {
                    return (string)$body;
                }
            }
            return '';
        };

        $ts = time();
        $remoteVer = '';
        $verPhp = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/version.php?t=' . $ts, 8);
        if ($verPhp !== '' && preg_match("/define\\(\\s*'PHPLAYER_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $verPhp, $m)) {
            $remoteVer = trim($m[1]);
        }

        // Checa também o manifesto específico da plataforma no GitHub e usa a maior versão encontrada
        $platformVer = '';
        if ($platform === 'lg') {
            $appInfo = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/lg-webos/appinfo.json?t=' . $ts, 8);
            if ($appInfo !== '') {
                $j = @json_decode($appInfo, true);
                if (is_array($j) && !empty($j['version'])) {
                    $platformVer = trim((string)$j['version']);
                }
            }
        } elseif ($platform === 'tizen') {
            $cfgXml = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/samsung-tizen/config.xml?t=' . $ts, 8);
            if ($cfgXml !== '' && preg_match('/<widget[^>]*\bversion=["\']([0-9]+(?:\.[0-9]+)*)["\']/i', $cfgXml, $mXml)) {
                $platformVer = trim($mXml[1]);
            }
        } elseif ($platform === 'android_tv') {
            $gradle = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/android-tv/app/build.gradle.kts?t=' . $ts, 8);
            if ($gradle !== '' && preg_match('/versionName\s*=\s*"([^"]+)"/', $gradle, $m2)) {
                $platformVer = trim($m2[1]);
            }
        } else {
            $gradle = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/android/app/build.gradle.kts?t=' . $ts, 8);
            if ($gradle !== '' && preg_match('/versionName\s*=\s*"([^"]+)"/', $gradle, $m2)) {
                $platformVer = trim($m2[1]);
            }
        }

        if ($platformVer !== '' && ($remoteVer === '' || version_compare($platformVer, $remoteVer, '>'))) {
            $remoteVer = $platformVer;
        }
        $fromGithub = ($remoteVer !== '');
        if ($remoteVer === '') {
            $remoteVer = defined('PHPLAYER_VERSION') ? PHPLAYER_VERSION : '1.9.6';
        }

        $changelogSnippet = '';
        $chgRaw = $ghFetch('https://raw.githubusercontent.com/leirson/phplayer/main/changelog.php?t=' . $ts, 8);
        if ($chgRaw !== '' && preg_match('/\$changelog\s*=\s*<<<[\'"]?EOT[\'"]?\r?\n(.*?)\r?\nEOT;/s', $chgRaw, $mc)) {
            $fullChg = trim($mc[1]);
            $blocks = preg_split('/\r?\n\r?\nv(?=\d)/', $fullChg, 2);
            $changelogSnippet = trim($blocks[0] ?? $fullChg);
            if (strlen($changelogSnippet) > 900) {
                $changelogSnippet = substr($changelogSnippet, 0, 900) . '...';
            }
        }

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $baseServerUrl = $proto . '://' . $host . ($dir ? $dir : '');

        $downloadUrls = [
            'https://raw.githubusercontent.com/leirson/phplayer/main/' . $pkgFile,
            'https://github.com/leirson/phplayer/raw/main/' . $pkgFile,
            'https://github.com/leirson/phplayer/releases/latest/download/' . $pkgFile,
            $baseServerUrl . '/' . $pkgFile
        ];

        $hasUpdate = ($currentVer !== '') ? version_compare($remoteVer, $currentVer, '>') : false;

        echo json_encode([
            'ok' => true,
            'success' => true,
            'platform' => $platform,
            'source' => $fromGithub ? 'github' : 'server',
            'current_version' => $currentVer,
            'latest_version' => $remoteVer,
            'has_update' => $hasUpdate,
            'file' => $pkgFile,
            'github_url' => 'https://github.com/leirson/phplayer/' . $pkgFile,
            'download_url' => $downloadUrls[0],
            'download_urls' => $downloadUrls,
            'changelog' => $changelogSnippet
        ]);
        break;

    case 'download_android_app':
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo json_encode(['error' => 'A extensão ZipArchive do PHP não está habilitada neste servidor.']);
            break;
        }

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $customServerUrl = trim($_GET['server_url'] ?? $detectedUrl);
        if (empty($customServerUrl)) $customServerUrl = $detectedUrl;
        $customServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $customServerUrl), '/');

        $tmpZip = tempnam(sys_get_temp_dir(), 'phplayer_android_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o arquivo ZIP temporário.']);
            break;
        }

        $androidDir = __DIR__ . '/android';
        if (is_dir($androidDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($androidDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $fileInfo) {
                $fullPath = $fileInfo->getRealPath();
                $relPath = 'PHPlayerAndroid/' . ltrim(str_replace('\\', '/', substr($fullPath, strlen($androidDir))), '/');
                if (strpos($relPath, '/build/') !== false || strpos($relPath, '/.gradle/') !== false || strpos($relPath, '/.idea/') !== false) {
                    continue;
                }
                if ($fileInfo->isDir()) {
                    $zip->addEmptyDir($relPath);
                } else {
                    $content = @file_get_contents($fullPath);
                    if (basename($fullPath) === 'MainActivity.kt' && $content !== false) {
                        $content = preg_replace(
                            '/private const val DEFAULT_SERVER_URL = "[^"]*"/',
                            'private const val DEFAULT_SERVER_URL = "' . addslashes($customServerUrl) . '"',
                            $content
                        );
                    }
                    $zip->addFromString($relPath, $content !== false ? $content : '');
                    if (basename($fullPath) === 'gradlew' && method_exists($zip, 'setExternalAttributesName')) {
                        $zip->setExternalAttributesName($relPath, ZipArchive::OPS_UNIX, 0100755 << 16);
                    }
                }
            }
        }

        $readmeContent = "# PHPlayer - Aplicativo Android Nativo (Conexão via API)\n\n"
            . "Este projeto Android (Kotlin) conecta-se diretamente ao seu servidor de música PHP via `api.php`.\n\n"
            . "## URL Pré-Configurada\n"
            . "- Servidor: `{$customServerUrl}`\n"
            . "- Endpoint da API: `{$customServerUrl}/api.php`\n\n"
            . "## Recursos Integrados via API\n"
            . "- Autenticação de usuário (`POST api.php?route=login`)\n"
            . "- Sincronização de Álbuns, Artistas (com foto/logo oficial e sem podcasts), Músicas e Favoritos (`GET api.php?route=tracks`, `artist_photos`, `favorites`)\n"
            . "- Streaming nativo de áudio com cache offline automático (`GET api.php?route=stream&id=...`)\n"
            . "- Equalizador de áudio nativo de 5 bandas do Android e visualizador de letras (`GET api.php?route=lyrics`)\n"
            . "- Reprodução de Playlists, Rádios On-line e Podcasts do servidor\n\n"
            . "## Como gerar o arquivo instalável (.APK)\n"
            . "1. Abra o **Android Studio** e clique em **Open**.\n"
            . "2. Selecione a pasta `PHPlayerAndroid` extraída deste arquivo ZIP.\n"
            . "3. Aguarde o Gradle sincronizar e clique em **Build > Build Bundle(s) / APK(s) > Build APK(s)**.\n"
            . "4. Instale o arquivo `app-debug.apk` gerado no seu celular Android!\n";
        $zip->addFromString('PHPlayerAndroid/README_ANDROID_API.md', $readmeContent);
        $zip->close();

        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="PHPlayer_Android_API_Project.zip"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;

    case 'download_android_tv_app':
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo json_encode(['error' => 'A extensão ZipArchive do PHP não está habilitada neste servidor.']);
            break;
        }

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $customServerUrl = $detectedUrl;
        if ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $parsedScheme = strtolower((string)parse_url($rawServerUrl, PHP_URL_SCHEME));
            if ($parsedScheme === 'http' || $parsedScheme === 'https') {
                $customServerUrl = $rawServerUrl;
            }
        }
        $kotlinSafeUrl = str_replace(['\\', '"', '$', "\r", "\n"], ['\\\\', '\\"', '\\$', '', ''], $customServerUrl);

        $androidTvDir = realpath(__DIR__ . '/android-tv');
        if ($androidTvDir === false || !is_dir($androidTvDir)) {
            http_response_code(404);
            echo json_encode(['error' => 'Pasta do projeto Android TV (/android-tv) não encontrada no servidor.']);
            break;
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'phplayer_android_tv_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o arquivo ZIP temporário do Android TV.']);
            break;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($androidTvDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $rootPrefix = rtrim($androidTvDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($iterator as $fileInfo) {
            $fullPath = $fileInfo->getRealPath();
            if ($fullPath === false || strpos($fullPath, $rootPrefix) !== 0) {
                continue;
            }
            $relPath = 'PHPlayerAndroidTV/' . ltrim(str_replace('\\', '/', substr($fullPath, strlen($androidTvDir))), '/');
            if (strpos($relPath, '/build/') !== false || strpos($relPath, '/.gradle/') !== false || strpos($relPath, '/.idea/') !== false) {
                continue;
            }
            if ($fileInfo->isDir()) {
                $zip->addEmptyDir($relPath);
            } else {
                $content = @file_get_contents($fullPath);
                if (basename($fullPath) === 'PhPlayerApi.kt' && $content !== false) {
                    $content = preg_replace(
                        '/const val DEFAULT_SERVER_URL = "[^"]*"/',
                        'const val DEFAULT_SERVER_URL = "' . $kotlinSafeUrl . '"',
                        $content
                    );
                }
                $zip->addFromString($relPath, $content !== false ? $content : '');
                if (basename($fullPath) === 'gradlew' && method_exists($zip, 'setExternalAttributesName')) {
                    $zip->setExternalAttributesName($relPath, ZipArchive::OPS_UNIX, 0100755 << 16);
                }
            }
        }

        $readmeTvContent = "# PHPlayer Android TV - Aplicativo Nativo (Kotlin + Compose + Media3 ExoPlayer)\n\n"
            . "Este projeto nativo para **Android TV / Google TV / TV Box** conecta-se exclusivamente à API REST do seu servidor PHP (`api.php`).\n\n"
            . "## URL Pré-Configurada\n"
            . "- Servidor: `{$customServerUrl}`\n"
            . "- Endpoint da API: `{$customServerUrl}/api.php`\n\n"
            . "## Recursos Integrados via API\n"
            . "- **Interface 10-foot D-Pad**: Navegação completa por controle remoto + Banner Leanback na tela inicial da TV.\n"
            . "- **Músicas Completas**: Início, Artistas com índice A–Z e Top 10, Álbuns, Músicas, Favoritos sincronizados, Playlists, Rádios Online (com fallback proxy), Podcasts, Busca Global, Fila e Letras.\n"
            . "- **Vídeos (Shows & Clipes) com Capítulos**: Player HD Media3 ExoPlayer, lista interativa de capítulos (`CH+`/`CH-`), legendas sincronizadas (`.srt`/`.vtt`/`.lrc` do show inteiro e por capítulo com CC ON/OFF), troca de faixas de áudio e transcodificação FFmpeg AC-3 → AAC, proporção (Original/Stretch/Zoom) e marcação de novos capítulos para administradores.\n\n"
            . "## Como gerar o APK para instalar na TV\n"
            . "1. Extraia o ZIP e abra a pasta `PHPlayerAndroidTV` no **Android Studio**, ou execute `GERAR_APK_TV_WINDOWS.bat` no Windows.\n"
            . "2. Gere o APK via **Build > Build Bundle(s) / APK(s) > Build APK(s)** (`app/build/outputs/apk/debug/app-debug.apk`).\n"
            . "3. Instale o APK na sua Android TV / Google TV via pendrive ou `adb install app-debug.apk`.\n";
        $zip->addFromString('PHPlayerAndroidTV/README_ANDROID_TV_API.md', $readmeTvContent);
        $zip->close();

        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="PHPlayer_Android_TV_API_Project.zip"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;

    case 'download_webos_tv_app':
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo json_encode(['error' => 'A extensão ZipArchive do PHP não está habilitada neste servidor.']);
            break;
        }

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $customServerUrl = $detectedUrl;
        if ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $parsedScheme = strtolower((string)parse_url($rawServerUrl, PHP_URL_SCHEME));
            if ($parsedScheme === 'http' || $parsedScheme === 'https') {
                $customServerUrl = $rawServerUrl;
            }
        }
        $jsSafeUrl = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $customServerUrl);

        $webOsDir = realpath(__DIR__ . '/lg-webos');
        if ($webOsDir === false || !is_dir($webOsDir)) {
            http_response_code(404);
            echo json_encode(['error' => 'Pasta do projeto LG webOS (/lg-webos) não encontrada no servidor.']);
            break;
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'phplayer_lg_webos_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o arquivo ZIP temporário do LG webOS.']);
            break;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($webOsDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $rootPrefix = rtrim($webOsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($iterator as $fileInfo) {
            $fullPath = $fileInfo->getRealPath();
            if ($fullPath === false || strpos($fullPath, $rootPrefix) !== 0) {
                continue;
            }
            $relPath = 'PHPlayerLGwebOS/' . ltrim(str_replace('\\', '/', substr($fullPath, strlen($webOsDir))), '/');
            if ($fileInfo->isDir()) {
                $zip->addEmptyDir($relPath);
            } else {
                $content = @file_get_contents($fullPath);
                if (basename($fullPath) === 'config.js' && $content !== false) {
                    $content = preg_replace(
                        '/var DEFAULT_SERVER_URL = "[^"]*"/',
                        'var DEFAULT_SERVER_URL = "' . $jsSafeUrl . '"',
                        $content
                    );
                }
                $zip->addFromString($relPath, $content !== false ? $content : '');
            }
        }
        $zip->close();

        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="PHPlayer_LG_webOS_TV_Project.zip"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;

    case 'download_webos_ipk':
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $customServerUrl = $detectedUrl;
        if ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $parsedScheme = strtolower((string)parse_url($rawServerUrl, PHP_URL_SCHEME));
            if ($parsedScheme === 'http' || $parsedScheme === 'https') {
                $customServerUrl = $rawServerUrl;
            }
        }
        $jsSafeUrl = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $customServerUrl);

        $webOsDir = realpath(__DIR__ . '/lg-webos');
        if ($webOsDir !== false && is_dir($webOsDir) && function_exists('gzencode')) {
            $appInfoPath = $webOsDir . DIRECTORY_SEPARATOR . 'appinfo.json';
            $appInfo = is_file($appInfoPath) ? json_decode((string)@file_get_contents($appInfoPath), true) : [];
            if (!is_array($appInfo)) $appInfo = [];
            $appId = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($appInfo['id'] ?? 'com.phplayer.webostv')) ?: 'com.phplayer.webostv';
            $appVer = preg_replace('/[^0-9.]/', '', (string)($appInfo['version'] ?? (defined('PHPLAYER_VERSION') ? PHPLAYER_VERSION : '1.9.2'))) ?: '1.9.2';

            $buildTarGz = function(array $entries) {
                $tar = '';
                $now = time();
                foreach ($entries as $e) {
                    $name = (string)$e['name'];
                    $isDir = !empty($e['isDir']);
                    $data = $isDir ? '' : (string)($e['data'] ?? '');
                    $size = strlen($data);
                    $hdr = str_pad(substr($name, 0, 100), 100, "\0");
                    $hdr .= str_pad(decoct($isDir ? 0755 : 0644), 7, '0', STR_PAD_LEFT) . "\0";
                    $hdr .= str_pad('0', 7, '0', STR_PAD_LEFT) . "\0";
                    $hdr .= str_pad('0', 7, '0', STR_PAD_LEFT) . "\0";
                    $hdr .= str_pad(decoct($isDir ? 0 : $size), 11, '0', STR_PAD_LEFT) . "\0";
                    $hdr .= str_pad(decoct($now), 11, '0', STR_PAD_LEFT) . "\0";
                    $hdr .= '        ';
                    $hdr .= $isDir ? '5' : '0';
                    $hdr .= str_repeat("\0", 100);
                    $hdr .= "ustar\0" . "00";
                    $hdr .= str_pad('root', 32, "\0");
                    $hdr .= str_pad('root', 32, "\0");
                    $hdr .= str_repeat("\0", 183);
                    $sum = 0;
                    for ($i = 0; $i < 512; $i++) $sum += ord($hdr[$i]);
                    $chk = str_pad(decoct($sum), 6, '0', STR_PAD_LEFT) . "\0 ";
                    $hdr = substr_replace($hdr, $chk, 148, 8);
                    $tar .= $hdr;
                    if (!$isDir && $size > 0) {
                        $tar .= $data;
                        $rem = $size % 512;
                        if ($rem !== 0) $tar .= str_repeat("\0", 512 - $rem);
                    }
                }
                $tar .= str_repeat("\0", 1024);
                return gzencode($tar, 9);
            };

            $entries = [
                ['name' => './usr/', 'isDir' => true],
                ['name' => './usr/palm/', 'isDir' => true],
                ['name' => './usr/palm/applications/', 'isDir' => true],
                ['name' => './usr/palm/applications/' . $appId . '/', 'isDir' => true]
            ];
            $exclude = ['pack-ipk.mjs', 'package.json', 'README_LG_WEBOS.md', '.DS_Store'];
            $totalBytes = 0;
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($webOsDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            $rootPrefix = rtrim($webOsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            foreach ($it as $fi) {
                $full = $fi->getRealPath();
                if ($full === false || strpos($full, $rootPrefix) !== 0) continue;
                $base = $fi->getFilename();
                if (in_array($base, $exclude, true) || substr($base, -4) === '.ipk') continue;
                $rel = ltrim(str_replace('\\', '/', substr($full, strlen($webOsDir))), '/');
                $tarPath = './usr/palm/applications/' . $appId . '/' . $rel;
                if ($fi->isDir()) {
                    $entries[] = ['name' => $tarPath . '/', 'isDir' => true];
                } else {
                    $content = (string)@file_get_contents($full);
                    if ($base === 'config.js') {
                        $content = preg_replace(
                            '/var DEFAULT_SERVER_URL = "[^"]*"/',
                            'var DEFAULT_SERVER_URL = "' . $jsSafeUrl . '"',
                            $content
                        );
                    }
                    $totalBytes += strlen($content);
                    $entries[] = ['name' => $tarPath, 'isDir' => false, 'data' => $content];
                }
            }

            $controlTxt = "Package: {$appId}\n"
                . "Version: {$appVer}\n"
                . "Section: misc\n"
                . "Priority: optional\n"
                . "Architecture: all\n"
                . "Installed-Size: " . max(1, (int)ceil($totalBytes / 1024)) . "\n"
                . "Maintainer: " . (string)($appInfo['vendor'] ?? 'PHPlayer') . "\n"
                . "Description: " . (string)($appInfo['appDescription'] ?? 'PHPlayer TV') . "\n"
                . "webOS-Package-Format-Version: 2\n"
                . "webOS-Packager-Version: 1.12.4\n";

            $members = [
                ['name' => 'debian-binary', 'data' => "2.0\n"],
                ['name' => 'control.tar.gz', 'data' => $buildTarGz([['name' => './control', 'isDir' => false, 'data' => $controlTxt]])],
                ['name' => 'data.tar.gz', 'data' => $buildTarGz($entries)]
            ];
            $ipk = "!<arch>\n";
            $mtime = (string)time();
            foreach ($members as $m) {
                $len = strlen($m['data']);
                $ipk .= str_pad($m['name'], 16, ' ')
                    . str_pad($mtime, 12, ' ')
                    . str_pad('0', 6, ' ')
                    . str_pad('0', 6, ' ')
                    . str_pad('100644', 8, ' ')
                    . str_pad((string)$len, 10, ' ')
                    . "`\n"
                    . $m['data'];
                if ($len % 2 === 1) $ipk .= "\n";
            }

            if (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="phplayerlg.ipk"');
            header('Content-Length: ' . strlen($ipk));
            echo $ipk;
            exit;
        }

        $staticIpk = __DIR__ . '/phplayerlg.ipk';
        if (is_file($staticIpk)) {
            if (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="phplayerlg.ipk"');
            header('Content-Length: ' . filesize($staticIpk));
            readfile($staticIpk);
            exit;
        }
        http_response_code(404);
        echo json_encode(['error' => 'Pacote phplayerlg.ipk e pasta /lg-webos não encontrados no servidor.']);
        exit;

    case 'download_tizen_tv_app':
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo json_encode(['error' => 'A extensão ZipArchive do PHP não está habilitada neste servidor.']);
            break;
        }

        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $customServerUrl = $detectedUrl;
        if ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $parsedScheme = strtolower((string)parse_url($rawServerUrl, PHP_URL_SCHEME));
            if ($parsedScheme === 'http' || $parsedScheme === 'https') {
                $customServerUrl = $rawServerUrl;
            }
        }
        $jsSafeUrl = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $customServerUrl);

        $tizenDir = realpath(__DIR__ . '/samsung-tizen');
        if ($tizenDir === false || !is_dir($tizenDir)) {
            http_response_code(404);
            echo json_encode(['error' => 'Pasta do projeto Samsung Tizen (/samsung-tizen) não encontrada no servidor.']);
            break;
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'phplayer_tizen_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o arquivo ZIP temporário do Samsung Tizen.']);
            break;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tizenDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $rootPrefix = rtrim($tizenDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($iterator as $fileInfo) {
            $fullPath = $fileInfo->getRealPath();
            if ($fullPath === false || strpos($fullPath, $rootPrefix) !== 0) {
                continue;
            }
            $base = $fileInfo->getFilename();
            if (substr($base, -4) === '.wgt' || $base === '.DS_Store') {
                continue;
            }
            $relPath = 'PHPlayerSamsungTizen/' . ltrim(str_replace('\\', '/', substr($fullPath, strlen($tizenDir))), '/');
            if ($fileInfo->isDir()) {
                $zip->addEmptyDir($relPath);
            } else {
                $content = @file_get_contents($fullPath);
                if ($base === 'config.js' && $content !== false) {
                    $content = preg_replace(
                        '/var DEFAULT_SERVER_URL = "[^"]*"/',
                        'var DEFAULT_SERVER_URL = "' . $jsSafeUrl . '"',
                        $content
                    );
                }
                $zip->addFromString($relPath, $content !== false ? $content : '');
            }
        }
        $zip->close();

        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="PHPlayer_Samsung_Tizen_TV_Project.zip"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;

    case 'download_tizen_wgt':
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
        $detectedUrl = $proto . '://' . $host . ($dir ? $dir : '');
        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $customServerUrl = $detectedUrl;
        if ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $parsedScheme = strtolower((string)parse_url($rawServerUrl, PHP_URL_SCHEME));
            if ($parsedScheme === 'http' || $parsedScheme === 'https') {
                $customServerUrl = $rawServerUrl;
            }
        }
        $jsSafeUrl = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $customServerUrl);

        $tizenDir = realpath(__DIR__ . '/samsung-tizen');
        if ($tizenDir !== false && is_dir($tizenDir) && class_exists('ZipArchive')) {
            $tmpWgt = tempnam(sys_get_temp_dir(), 'phplayer_tizen_wgt_') . '.wgt';
            $zip = new ZipArchive();
            if ($zip->open($tmpWgt, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $exclude = ['pack-wgt.mjs', 'package.json', 'README_SAMSUNG_TIZEN.md', '.project', '.tproject', '.DS_Store'];
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($tizenDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
                $rootPrefix = rtrim($tizenDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                foreach ($it as $fi) {
                    $full = $fi->getRealPath();
                    if ($full === false || strpos($full, $rootPrefix) !== 0) continue;
                    $base = $fi->getFilename();
                    if (in_array($base, $exclude, true) || substr($base, -4) === '.wgt' || $base[0] === '.') continue;
                    $rel = ltrim(str_replace('\\', '/', substr($full, strlen($tizenDir))), '/');
                    if ($fi->isDir()) {
                        $zip->addEmptyDir($rel);
                    } else {
                        $content = (string)@file_get_contents($full);
                        if ($base === 'config.js') {
                            $content = preg_replace(
                                '/var DEFAULT_SERVER_URL = "[^"]*"/',
                                'var DEFAULT_SERVER_URL = "' . $jsSafeUrl . '"',
                                $content
                            );
                        }
                        $zip->addFromString($rel, $content);
                    }
                }
                $zip->close();

                if (ob_get_level() > 0) @ob_end_clean();
                header('Content-Type: application/widget');
                header('Content-Disposition: attachment; filename="phplayertizen.wgt"');
                header('Content-Length: ' . filesize($tmpWgt));
                readfile($tmpWgt);
                @unlink($tmpWgt);
                exit;
            }
        }

        $staticWgt = __DIR__ . '/phplayertizen.wgt';
        if (is_file($staticWgt)) {
            if (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/widget');
            header('Content-Disposition: attachment; filename="phplayertizen.wgt"');
            header('Content-Length: ' . filesize($staticWgt));
            readfile($staticWgt);
            exit;
        }
        http_response_code(404);
        echo json_encode(['error' => 'Pacote phplayertizen.wgt e pasta /samsung-tizen não encontrados no servidor.']);
        exit;

    case 'alexa_config':
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {}

        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST') {
            if (!is_admin_user($pdo)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Apenas administradores podem alterar a configuração da Skill Amazon Alexa.']);
                break;
            }
            $body = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($body)) {
                $body = $_POST;
            }

            $enabled = !empty($body['enabled']) ? '1' : '0';
            $verifySig = !array_key_exists('verify_signature', $body) ? '1' : (!empty($body['verify_signature']) ? '1' : '0');
            $transcodeMp3 = !array_key_exists('transcode_mp3', $body) ? '1' : (!empty($body['transcode_mp3']) ? '1' : '0');

            $skillId = trim((string)($body['skill_id'] ?? ''));
            $skillId = preg_replace('/[^a-zA-Z0-9._:-]/', '', $skillId);

            $defaultUser = trim((string)($body['default_user'] ?? 'admin'));
            if ($defaultUser === '') {
                $defaultUser = 'admin';
            }

            $publicUrl = trim((string)($body['public_url'] ?? ''));
            $publicUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $publicUrl);
            $publicUrl = rtrim(preg_replace('#/(alexa|api|index|mobile)\.php$#i', '', $publicUrl), '/');
            if ($publicUrl !== '') {
                if (!filter_var($publicUrl, FILTER_VALIDATE_URL)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Informe uma URL pública válida (ex: https://musica.seudominio.com).']);
                    break;
                }
                $scheme = strtolower((string)parse_url($publicUrl, PHP_URL_SCHEME));
                if ($scheme !== 'https' && $scheme !== 'http') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'A URL pública deve começar com https:// (recomendado pela Amazon Alexa).']);
                    break;
                }
            }

            $toSave = [
                'alexa_enabled' => $enabled,
                'alexa_skill_id' => $skillId,
                'alexa_public_url' => $publicUrl,
                'alexa_default_user' => $defaultUser,
                'alexa_verify_signature' => $verifySig,
                'alexa_transcode_mp3' => $transcodeMp3
            ];

            $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($toSave as $k => $v) {
                $upsert->execute([$k, $v]);
            }

            // Garante segredo HMAC caso ainda não exista
            $chkSec = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'alexa_stream_secret'");
            $chkSec->execute();
            $secVal = (string)$chkSec->fetchColumn();
            if (strlen($secVal) < 32) {
                $upsert->execute(['alexa_stream_secret', bin2hex(random_bytes(32))]);
            }
        }

        $keys = [
            'alexa_enabled', 'alexa_skill_id', 'alexa_public_url',
            'alexa_default_user', 'alexa_verify_signature', 'alexa_transcode_mp3',
            'videos_ffmpeg_path'
        ];
        $ph = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($ph)");
        $stmt->execute($keys);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $isHttpsReq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
        $proto = $isHttpsReq ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api.php'))), '/');
        $detectedBase = $proto . '://' . $host . ($dir !== '' && $dir !== '.' ? $dir : '');

        $savedPublicUrl = trim((string)($rows['alexa_public_url'] ?? ''));
        $effectiveBase = $savedPublicUrl !== '' ? rtrim($savedPublicUrl, '/') : $detectedBase;
        $webhookUrl = $effectiveBase . '/alexa.php';

        $usersList = [];
        try {
            $uStmt = $pdo->query("SELECT username, role FROM users ORDER BY username ASC");
            if ($uStmt) {
                $usersList = $uStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {}

        $songsCount = get_songs_count($pdo, "LOWER(COALESCE(genre,'')) != 'podcast'");
        $radiosCount = 0;
        $playlistsCount = 0;
        try {
            $radiosCount = (int)$pdo->query("SELECT COUNT(*) FROM radios")->fetchColumn();
            $playlistsCount = (int)$pdo->query("SELECT COUNT(*) FROM playlists")->fetchColumn();
        } catch (Throwable $e) {}

        $ffmpegBin = function_exists('phplayer_find_media_binary')
            ? phplayer_find_media_binary('ffmpeg', (string)($rows['videos_ffmpeg_path'] ?? ''))
            : '';

        echo json_encode([
            'success' => true,
            'is_admin' => is_admin_user($pdo),
            'config' => [
                'enabled' => !isset($rows['alexa_enabled']) ? true : ($rows['alexa_enabled'] === '1' || strtolower((string)$rows['alexa_enabled']) === 'true'),
                'skill_id' => trim((string)($rows['alexa_skill_id'] ?? '')),
                'public_url' => $savedPublicUrl,
                'default_user' => trim((string)($rows['alexa_default_user'] ?? 'admin')) ?: 'admin',
                'verify_signature' => !isset($rows['alexa_verify_signature']) ? true : ($rows['alexa_verify_signature'] === '1' || strtolower((string)$rows['alexa_verify_signature']) === 'true'),
                'transcode_mp3' => !isset($rows['alexa_transcode_mp3']) ? true : ($rows['alexa_transcode_mp3'] === '1' || strtolower((string)$rows['alexa_transcode_mp3']) === 'true')
            ],
            'webhook_url' => $webhookUrl,
            'detected_base_url' => $detectedBase,
            'users' => $usersList,
            'diagnostics' => [
                'webhook_file_exists' => is_file(__DIR__ . '/alexa.php'),
                'https_ready' => stripos($webhookUrl, 'https://') === 0,
                'openssl_available' => function_exists('openssl_verify') && function_exists('openssl_x509_parse'),
                'curl_available' => function_exists('curl_init'),
                'ffmpeg_available' => $ffmpegBin !== '',
                'songs_count' => $songsCount,
                'radios_count' => $radiosCount,
                'playlists_count' => $playlistsCount
            ]
        ]);
        break;

    case 'alexa_interaction_model':
        $modelPath = realpath(__DIR__ . '/alexa-skill/skill-package/interactionModels/custom/pt-BR.json');
        if ($modelPath === false || !is_file($modelPath)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Arquivo do modelo Alexa (pt-BR.json) não encontrado no servidor.']);
            break;
        }
        $rawModel = (string)@file_get_contents($modelPath);
        if (!empty($_GET['download'])) {
            if (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="PHPlayer_Alexa_Model_pt-BR.json"');
            header('Content-Length: ' . strlen($rawModel));
            echo $rawModel;
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo $rawModel;
        exit;

    case 'download_alexa_skill':
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo json_encode(['error' => 'A extensão ZipArchive do PHP não está habilitada neste servidor.']);
            break;
        }

        $savedPublicUrl = '';
        try {
            $st = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'alexa_public_url'");
            $st->execute();
            $savedPublicUrl = trim((string)$st->fetchColumn());
        } catch (Throwable $e) {}

        $rawServerUrl = trim((string)($_GET['server_url'] ?? ''));
        $rawServerUrl = preg_replace('/[\x00-\x1F\x7F]/', '', $rawServerUrl);
        $rawServerUrl = rtrim(preg_replace('#/(alexa|api|index|mobile)\.php$#i', '', $rawServerUrl), '/');

        $targetBase = 'https://SEU-DOMINIO-HTTPS';
        if ($savedPublicUrl !== '' && filter_var($savedPublicUrl, FILTER_VALIDATE_URL)) {
            $targetBase = rtrim($savedPublicUrl, '/');
        } elseif ($rawServerUrl !== '' && filter_var($rawServerUrl, FILTER_VALIDATE_URL)) {
            $targetBase = rtrim($rawServerUrl, '/');
        }
        $webhookEndpoint = $targetBase . '/alexa.php';

        $alexaDir = realpath(__DIR__ . '/alexa-skill');
        if ($alexaDir === false || !is_dir($alexaDir)) {
            http_response_code(404);
            echo json_encode(['error' => 'Pasta da Skill Amazon Alexa (/alexa-skill) não encontrada no servidor.']);
            break;
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'phplayer_alexa_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o arquivo ZIP da Skill Alexa.']);
            break;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($alexaDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $rootPrefix = rtrim($alexaDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($iterator as $fileInfo) {
            $fullPath = $fileInfo->getRealPath();
            if ($fullPath === false || strpos($fullPath, $rootPrefix) !== 0) {
                continue;
            }
            $base = $fileInfo->getFilename();
            if ($base === '.DS_Store') continue;
            $relPath = 'PHPlayerAlexaSkill/' . ltrim(str_replace('\\', '/', substr($fullPath, strlen($alexaDir))), '/');
            if ($fileInfo->isDir()) {
                $zip->addEmptyDir($relPath);
            } else {
                $content = @file_get_contents($fullPath);
                if ($content !== false && ($base === 'skill.json' || $base === 'README_ALEXA_SKILL.md')) {
                    $content = str_replace('https://SEU-DOMINIO-HTTPS/alexa.php', $webhookEndpoint, $content);
                }
                $zip->addFromString($relPath, $content !== false ? $content : '');
            }
        }
        $zip->close();

        if (ob_get_level() > 0) @ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="PHPlayer_Alexa_Skill_Package.zip"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;

    case 'videos_config':
        if (!function_exists('phplayer_get_videos_settings')) {
            function phplayer_get_videos_settings($pdo) {
                $defaults = [
                    'shows_enabled' => false,
                    'clips_enabled' => false,
                    'shows_dir' => 'shows',
                    'clips_dir' => 'clipes'
                ];
                try {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                        setting_key VARCHAR(100) PRIMARY KEY,
                        setting_value TEXT DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('videos_shows_enabled', 'videos_clips_enabled', 'videos_shows_dir', 'videos_clips_dir')");
                    $stmt->execute();
                    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                    if (isset($rows['videos_shows_enabled'])) {
                        $defaults['shows_enabled'] = ($rows['videos_shows_enabled'] === '1' || strtolower((string)$rows['videos_shows_enabled']) === 'true');
                    }
                    if (isset($rows['videos_clips_enabled'])) {
                        $defaults['clips_enabled'] = ($rows['videos_clips_enabled'] === '1' || strtolower((string)$rows['videos_clips_enabled']) === 'true');
                    }
                    if (isset($rows['videos_shows_dir']) && trim((string)$rows['videos_shows_dir']) !== '') {
                        $defaults['shows_dir'] = trim((string)$rows['videos_shows_dir']);
                    }
                    if (isset($rows['videos_clips_dir']) && trim((string)$rows['videos_clips_dir']) !== '') {
                        $defaults['clips_dir'] = trim((string)$rows['videos_clips_dir']);
                    }
                } catch (Throwable $e) {}
                return $defaults;
            }
        }
        if (!function_exists('phplayer_resolve_video_base_dir')) {
            function phplayer_resolve_video_base_dir($configuredDir) {
                return phplayer_resolve_dir_path($configuredDir, false);
            }
        }
        if (!function_exists('phplayer_allowed_video_extensions')) {
            function phplayer_allowed_video_extensions() {
                return ['mp4', 'mkv', 'webm', 'mov', 'm4v', 'avi', 'ogv', 'flv', 'wmv', 'ts', 'mpeg', 'mpg', '3gp'];
            }
        }
        if (!function_exists('phplayer_confine_video_file')) {
            function phplayer_confine_video_file($baseDir, $relFile, $allowedExts) {
                $realBase = phplayer_resolve_video_base_dir($baseDir);
                if ($realBase === false) {
                    return false;
                }
                $cleanRel = str_replace('\\', '/', trim((string)$relFile));
                if ($cleanRel === '' || strpos($cleanRel, "\0") !== false) {
                    return false;
                }
                $cleanRel = ltrim($cleanRel, '/');
                $segments = explode('/', $cleanRel);
                foreach ($segments as $seg) {
                    if ($seg === '' || $seg === '.' || $seg === '..') {
                        return false;
                    }
                }
                $candidate = $realBase . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments);
                $realTarget = @realpath($candidate);
                if ($realTarget === false || !is_file($realTarget) || !is_readable($realTarget)) {
                    return false;
                }
                $basePrefix = rtrim($realBase, "/\\") . DIRECTORY_SEPARATOR;
                $within = (DIRECTORY_SEPARATOR === '\\')
                    ? (stripos($realTarget, $basePrefix) === 0)
                    : (strpos($realTarget, $basePrefix) === 0);
                if (!$within) {
                    return false;
                }
                $ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExts, true)) {
                    return false;
                }
                return $realTarget;
            }
        }
        if (!function_exists('phplayer_scan_video_library')) {
            function phplayer_scan_video_library($pdo, $configuredDir, $type) {
                $realBase = phplayer_resolve_video_base_dir($configuredDir);
                if ($realBase === false) {
                    return [
                        'dir_exists' => false,
                        'total_videos' => 0,
                        'total_artists' => 0,
                        'artists' => [],
                        'videos' => []
                    ];
                }
                $allowedExts = phplayer_allowed_video_extensions();
                $imgExts = ['jpg', 'jpeg', 'png', 'webp'];

                // Carregar fotos oficiais dos artistas do banco de dados para fallback visual
                $artistPhotosMap = [];
                try {
                    $stmtP = $pdo->query("SELECT artist, artist_photo FROM artist_metadata WHERE artist_photo IS NOT NULL AND artist_photo != '' AND artist_photo NOT IN ('no_photo', 'no_cover') AND artist_photo NOT LIKE 'images/cover_%'");
                    if ($stmtP) {
                        while ($rowP = $stmtP->fetch(PDO::FETCH_ASSOC)) {
                            $aName = trim((string)($rowP['artist'] ?? ''));
                            $aPhoto = trim((string)($rowP['artist_photo'] ?? ''));
                            if ($aName !== '' && $aPhoto !== '') {
                                $artistPhotosMap[mb_strtolower($aName, 'UTF-8')] = $aPhoto;
                            }
                        }
                    }
                } catch (Throwable $eP) {}

                $artistsList = [];
                $allVideos = [];
                $entries = @scandir($realBase);
                if (is_array($entries)) {
                    natcasesort($entries);
                    foreach ($entries as $artistFolder) {
                        if ($artistFolder === '.' || $artistFolder === '..' || strpos($artistFolder, '.') === 0) {
                            continue;
                        }
                        $artistPath = $realBase . DIRECTORY_SEPARATOR . $artistFolder;
                        if (!is_dir($artistPath) || !is_readable($artistPath)) {
                            continue;
                        }

                        // Procurar foto/poster da pasta do artista (folder.jpg / cover.jpg / poster.jpg / artist.jpg)
                        $folderPosterRel = '';
                        foreach (['folder', 'cover', 'poster', 'artist', 'thumb', 'backdrop'] as $pBase) {
                            foreach ($imgExts as $iExt) {
                                $candImg = $artistPath . DIRECTORY_SEPARATOR . $pBase . '.' . $iExt;
                                if (is_file($candImg)) {
                                    $folderPosterRel = $artistFolder . '/' . $pBase . '.' . $iExt;
                                    break 2;
                                }
                            }
                        }

                        $artistVideos = [];
                        try {
                            $it = new RecursiveIteratorIterator(
                                new RecursiveDirectoryIterator($artistPath, RecursiveDirectoryIterator::SKIP_DOTS),
                                RecursiveIteratorIterator::LEAVES_ONLY
                            );
                            foreach ($it as $fileInfo) {
                                if (!$fileInfo->isFile()) continue;
                                $fileName = $fileInfo->getFilename();
                                if (strpos($fileName, '.') === 0) continue;
                                $ext = strtolower($fileInfo->getExtension());
                                if (!in_array($ext, $allowedExts, true)) continue;

                                $fullPath = $fileInfo->getPathname();
                                $relFromBase = str_replace('\\', '/', ltrim(substr($fullPath, strlen($realBase)), '/\\'));
                                $baseNoExt = pathinfo($fileName, PATHINFO_FILENAME);
                                $itemArtist = $artistFolder;
                                if ($type === 'clips' || $type === 'clipes') {
                                    $parsedClipFallback = phplayer_parse_clip_filename($baseNoExt, $artistFolder);
                                    $displayTitle = $parsedClipFallback['title'];
                                    if (!empty($parsedClipFallback['matched']) && $parsedClipFallback['artist'] !== '') {
                                        $itemArtist = $parsedClipFallback['artist'];
                                    }
                                } else {
                                    $displayTitle = $baseNoExt;
                                    if (strpos($displayTitle, ' ') === false && strpos($displayTitle, '_') !== false) {
                                        $displayTitle = str_replace('_', ' ', $displayTitle);
                                    }
                                    $displayTitle = trim($displayTitle);
                                }

                                // Verificar thumbnail sidecar com mesmo nome do vídeo (ex: SHOW.jpg)
                                $videoPosterUrl = '';
                                $videoDir = dirname($fullPath);
                                foreach ($imgExts as $iExt) {
                                    $sidecarImg = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.' . $iExt;
                                    if (is_file($sidecarImg)) {
                                        $relImg = str_replace('\\', '/', ltrim(substr($sidecarImg, strlen($realBase)), '/\\'));
                                        $videoPosterUrl = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($relImg);
                                        break;
                                    }
                                }
                                if ($videoPosterUrl === '' && $folderPosterRel !== '') {
                                    $videoPosterUrl = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($folderPosterRel);
                                }
                                if ($videoPosterUrl === '') {
                                    $lowerArtist = mb_strtolower($itemArtist, 'UTF-8');
                                    if (isset($artistPhotosMap[$lowerArtist])) {
                                        $videoPosterUrl = $artistPhotosMap[$lowerArtist];
                                    }
                                }

                                // Verificar legenda opcional .vtt ou .srt
                                $subtitleUrl = '';
                                $sidecarVtt = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.vtt';
                                $sidecarSrt = $videoDir . DIRECTORY_SEPARATOR . $baseNoExt . '.srt';
                                if (is_file($sidecarVtt)) {
                                    $relVtt = str_replace('\\', '/', ltrim(substr($sidecarVtt, strlen($realBase)), '/\\'));
                                    $subtitleUrl = 'api.php?route=video_subtitle&type=' . rawurlencode($type) . '&file=' . rawurlencode($relVtt);
                                } elseif (is_file($sidecarSrt)) {
                                    $relSrt = str_replace('\\', '/', ltrim(substr($sidecarSrt, strlen($realBase)), '/\\'));
                                    $subtitleUrl = 'api.php?route=video_subtitle&type=' . rawurlencode($type) . '&file=' . rawurlencode($relSrt);
                                }

                                // Subpasta opcional dentro do artista (caso exista)
                                $subPathRel = str_replace('\\', '/', ltrim(substr($videoDir, strlen($artistPath)), '/\\'));

                                $videoItem = [
                                    'artist' => $itemArtist,
                                    'title' => $displayTitle !== '' ? $displayTitle : $fileName,
                                    'file_name' => $fileName,
                                    'file' => $relFromBase,
                                    'subfolder' => $subPathRel,
                                    'ext' => strtoupper($ext),
                                    'size' => (int)@$fileInfo->getSize(),
                                    'mtime' => (int)@$fileInfo->getMTime(),
                                    'poster' => $videoPosterUrl,
                                    'subtitle' => $subtitleUrl,
                                    'stream_url' => 'api.php?route=video_stream&type=' . rawurlencode($type) . '&file=' . rawurlencode($relFromBase)
                                ];
                                $artistVideos[] = $videoItem;
                            }
                        } catch (Throwable $eScan) {}

                        if (count($artistVideos) > 0) {
                            usort($artistVideos, function($a, $b) {
                                return strnatcasecmp($a['title'], $b['title']);
                            });
                            $lowerArtist = mb_strtolower($artistFolder, 'UTF-8');
                            $artistPhoto = '';
                            if (isset($artistPhotosMap[$lowerArtist])) {
                                $artistPhoto = $artistPhotosMap[$lowerArtist];
                            } elseif ($folderPosterRel !== '') {
                                $artistPhoto = 'api.php?route=video_thumb&type=' . rawurlencode($type) . '&file=' . rawurlencode($folderPosterRel);
                            } else {
                                foreach ($artistVideos as $av) {
                                    if (!empty($av['poster'])) {
                                        $artistPhoto = $av['poster'];
                                        break;
                                    }
                                }
                            }
                            $artistsList[] = [
                                'name' => $artistFolder,
                                'photo' => $artistPhoto,
                                'count' => count($artistVideos),
                                'videos' => $artistVideos
                            ];
                            foreach ($artistVideos as $av) {
                                $allVideos[] = $av;
                            }
                        }
                    }
                }

                return [
                    'dir_exists' => true,
                    'total_videos' => count($allVideos),
                    'total_artists' => count($artistsList),
                    'artists' => $artistsList,
                    'videos' => $allVideos
                ];
            }
        }

        if ($method === 'POST') {
            if (!is_admin_user($pdo)) {
                http_response_code(403);
                exit(json_encode(['error' => 'Acesso negado: apenas administradores podem configurar o módulo Vídeos.', 'success' => false]));
            }
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $showsEnabled = !empty($input['shows_enabled']) ? '1' : '0';
            $clipsEnabled = !empty($input['clips_enabled']) ? '1' : '0';
            $showsDir = trim((string)($input['shows_dir'] ?? 'shows'));
            $clipsDir = trim((string)($input['clips_dir'] ?? 'clipes'));
            if ($showsDir === '') $showsDir = 'shows';
            if ($clipsDir === '') $clipsDir = 'clipes';

            if (strpos($showsDir, "\0") !== false || strpos($clipsDir, "\0") !== false) {
                http_response_code(400);
                exit(json_encode(['error' => 'Caminho de diretório inválido.', 'success' => false]));
            }

            // Criação opcional da pasta padrão dentro do projeto caso solicitado
            if (!empty($input['create_shows_dir'])) {
                $isAbsS = (strpos($showsDir, '/') === 0 || strpos($showsDir, '\\\\') === 0 || preg_match('/^[a-zA-Z]:[\/\\\\]/', $showsDir) === 1);
                $targetS = $isAbsS ? $showsDir : (__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $showsDir), DIRECTORY_SEPARATOR));
                if (!file_exists($targetS)) { @mkdir($targetS, 0755, true); }
            }
            if (!empty($input['create_clips_dir'])) {
                $isAbsC = (strpos($clipsDir, '/') === 0 || strpos($clipsDir, '\\\\') === 0 || preg_match('/^[a-zA-Z]:[\/\\\\]/', $clipsDir) === 1);
                $targetC = $isAbsC ? $clipsDir : (__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $clipsDir), DIRECTORY_SEPARATOR));
                if (!file_exists($targetC)) { @mkdir($targetC, 0755, true); }
            }

            $stmtSave = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmtSave->execute(['videos_shows_enabled', $showsEnabled]);
            $stmtSave->execute(['videos_clips_enabled', $clipsEnabled]);
            $stmtSave->execute(['videos_shows_dir', $showsDir]);
            $stmtSave->execute(['videos_clips_dir', $clipsDir]);

            $showsScan = phplayer_scan_video_library($pdo, $showsDir, 'shows');
            $clipsScan = phplayer_scan_video_library($pdo, $clipsDir, 'clips');

            echo json_encode([
                'success' => true,
                'message' => 'Configurações do módulo Vídeos salvas com sucesso!',
                'shows_enabled' => ($showsEnabled === '1'),
                'clips_enabled' => ($clipsEnabled === '1'),
                'shows_dir' => $showsDir,
                'clips_dir' => $clipsDir,
                'shows_dir_exists' => $showsScan['dir_exists'],
                'clips_dir_exists' => $clipsScan['dir_exists'],
                'shows_count' => $showsScan['total_videos'],
                'shows_artists_count' => $showsScan['total_artists'],
                'clips_count' => $clipsScan['total_videos'],
                'clips_artists_count' => $clipsScan['total_artists']
            ]);
            break;
        }

        // GET: usuários comuns recebem apenas os flags públicos de habilitação; admin recebe pastas e estatísticas
        $cfg = phplayer_get_videos_settings($pdo);
        $isAdm = is_admin_user($pdo);
        $resp = [
            'success' => true,
            'shows_enabled' => $cfg['shows_enabled'],
            'clips_enabled' => $cfg['clips_enabled']
        ];
        if ($isAdm) {
            $showsScan = phplayer_scan_video_library($pdo, $cfg['shows_dir'], 'shows');
            $clipsScan = phplayer_scan_video_library($pdo, $cfg['clips_dir'], 'clips');
            $resp['shows_dir'] = $cfg['shows_dir'];
            $resp['clips_dir'] = $cfg['clips_dir'];
            $resp['shows_dir_exists'] = $showsScan['dir_exists'];
            $resp['clips_dir_exists'] = $clipsScan['dir_exists'];
            $resp['shows_resolved_dir'] = phplayer_resolve_video_base_dir($cfg['shows_dir']) ?: '';
            $resp['clips_resolved_dir'] = phplayer_resolve_video_base_dir($cfg['clips_dir']) ?: '';
            $resp['shows_count'] = $showsScan['total_videos'];
            $resp['shows_artists_count'] = $showsScan['total_artists'];
            $resp['clips_count'] = $clipsScan['total_videos'];
            $resp['clips_artists_count'] = $clipsScan['total_artists'];
            $resp['app_root'] = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
        }
        echo json_encode($resp);
        break;

    case 'videos_browse_dirs':
        $reqPathRaw = (string)($_GET['path'] ?? '');
        $reqPath = trim($reqPathRaw);
        $appRoot = @realpath(__DIR__) ?: __DIR__;
        $appRootNorm = phplayer_normalize_dir_string($appRoot);

        if ($reqPath === '' || $reqPath === '.') {
            $targetDir = $appRoot;
        } else {
            $resolvedReq = phplayer_resolve_dir_path($reqPathRaw, false);
            if ($resolvedReq === false) {
                $targetDir = $appRoot;
            } else {
                $targetDir = $resolvedReq;
            }
        }

        $targetNorm = phplayer_normalize_dir_string($targetDir);
        $parentDir = dirname($targetDir);
        $parentNorm = phplayer_normalize_dir_string($parentDir);
        if ($parentNorm === $targetNorm) {
            $parentNorm = '';
        }

        // Calcular caminho relativo ao PHPlayer se estiver dentro de __DIR__
        $relativeToRoot = '';
        $appPrefix = rtrim($appRootNorm, '/') . '/';
        $isInsideApp = (DIRECTORY_SEPARATOR === '\\')
            ? (stripos($targetNorm, $appPrefix) === 0)
            : (strpos($targetNorm, $appPrefix) === 0);
        if ($targetNorm === $appRootNorm || (DIRECTORY_SEPARATOR === '\\' && strcasecmp($targetNorm, $appRootNorm) === 0)) {
            $relativeToRoot = '';
        } elseif ($isInsideApp) {
            $relativeToRoot = ltrim(substr($targetNorm, strlen($appRootNorm)), '/');
        }

        $subdirs = [];
        $targetBaseTrim = rtrim($targetDir, '/\\');
        if ($targetBaseTrim === '' && substr($targetDir, 0, 1) === '/') {
            $targetBaseTrim = '';
        }
        $entries = phplayer_list_dir_entries($targetDir);
        foreach ($entries as $entry) {
            if (phplayer_is_system_ignored_dir($entry)) continue;
            $full = $targetBaseTrim . DIRECTORY_SEPARATOR . $entry;
            if (phplayer_dir_is_accessible($full)) {
                $fullNorm = phplayer_normalize_dir_string($full);
                $relEntry = '';
                $entryInside = (DIRECTORY_SEPARATOR === '\\')
                    ? (stripos($fullNorm, $appPrefix) === 0)
                    : (strpos($fullNorm, $appPrefix) === 0);
                if ($entryInside) {
                    $relEntry = ltrim(substr($fullNorm, strlen($appRootNorm)), '/');
                }
                $subdirs[] = [
                    'name' => $entry,
                    'path' => $fullNorm,
                    'relative_path' => $relEntry !== '' ? $relEntry : $fullNorm,
                    'is_inside_app' => ($relEntry !== '')
                ];
            }
        }

        // Atalhos rápidos existentes e acessíveis no servidor
        $shortcuts = [
            ['label' => 'Pasta do PHPlayer', 'path' => $appRootNorm]
        ];
        if (DIRECTORY_SEPARATOR === '\\') {
            foreach (range('C', 'Z') as $drv) {
                $drvPath = $drv . ':/';
                if (phplayer_dir_is_accessible($drvPath)) {
                    $shortcuts[] = ['label' => $drv . ':', 'path' => $drvPath];
                }
            }
        } else {
            $shortcutCandidates = ['/', '/mnt', '/media', '/volume1', '/home', '/var/www', '/srv', '/data'];
            foreach ($shortcutCandidates as $sc) {
                $rSc = phplayer_resolve_dir_path($sc, false);
                if ($rSc !== false) {
                    $rScNorm = phplayer_normalize_dir_string($rSc);
                    if ($rScNorm !== $appRootNorm) {
                        $shortcuts[] = ['label' => $sc, 'path' => $rScNorm];
                    }
                }
            }
        }

        echo json_encode([
            'success' => true,
            'current_path' => $targetNorm,
            'recommended_value' => ($relativeToRoot !== '' ? $relativeToRoot : $targetNorm),
            'parent_path' => $parentNorm,
            'app_root' => $appRootNorm,
            'shortcuts' => $shortcuts,
            'subdirs' => $subdirs
        ]);
        break;

    case 'videos_create_dir':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas POST permitido.', 'success' => false]));
        }
        $parentPath = trim((string)($input['parent_path'] ?? ''));
        $folderName = trim((string)($input['folder_name'] ?? ''));
        $folderName = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F]/', '', $folderName);
        if ($folderName === '' || $folderName === '.' || $folderName === '..') {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome de pasta inválido.', 'success' => false]));
        }
        $appRoot = @realpath(__DIR__) ?: __DIR__;
        $baseDir = ($parentPath !== '') ? phplayer_resolve_dir_path($parentPath, false) : $appRoot;
        if ($baseDir === false || !@is_dir($baseDir) || !@is_writable($baseDir)) {
            http_response_code(400);
            exit(json_encode(['error' => 'A pasta pai não existe ou não tem permissão de escrita.', 'success' => false]));
        }
        $newDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . $folderName;
        if (file_exists($newDir)) {
            exit(json_encode(['success' => true, 'created' => false, 'path' => str_replace('\\', '/', realpath($newDir) ?: $newDir), 'message' => 'A pasta já existe.']));
        }
        if (@mkdir($newDir, 0755, true)) {
            echo json_encode(['success' => true, 'created' => true, 'path' => str_replace('\\', '/', realpath($newDir) ?: $newDir), 'message' => 'Pasta criada com sucesso!']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Não foi possível criar a pasta. Verifique as permissões do servidor.']);
        }
        break;

    case 'videos_list':
        $type = strtolower(trim((string)($_GET['type'] ?? 'shows')));
        if ($type !== 'shows' && $type !== 'clips') {
            http_response_code(400);
            exit(json_encode(['error' => 'Tipo de vídeo inválido. Use shows ou clips.', 'success' => false]));
        }

        $cfgList = phplayer_get_media_dirs_config($pdo);
        $isEnabled = ($type === 'shows') ? $cfgList['shows_enabled'] : $cfgList['clips_enabled'];
        $configuredDir = ($type === 'shows') ? $cfgList['videos_dir'] : $cfgList['clips_dir'];

        $isAdm = is_admin_user($pdo);
        if (!$isEnabled && !$isAdm) {
            http_response_code(403);
            exit(json_encode(['error' => 'Este módulo de vídeo está desabilitado nas configurações.', 'success' => false, 'enabled' => false]));
        }

        $scanResult = phplayer_scan_video_library($pdo, $configuredDir, $type);
        $outList = [
            'success' => true,
            'type' => $type,
            'enabled' => $isEnabled,
            'dir_exists' => $scanResult['dir_exists'],
            'total_videos' => $scanResult['total_videos'],
            'total_artists' => $scanResult['total_artists'],
            'artists' => $scanResult['artists'],
            'videos' => $scanResult['videos']
        ];
        if ($isAdm) {
            $outList['configured_dir'] = $configuredDir;
            $outList['resolved_dir'] = $scanResult['resolved_dir'];
        }
        echo json_encode($outList);
        break;

    case 'video_cover_save':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.', 'success' => false]));
        }
        $target = strtolower(trim((string)($input['target'] ?? 'video')));
        $vType = strtolower(trim((string)($input['type'] ?? 'shows')));
        if ($vType !== 'shows' && $vType !== 'clips') {
            $vType = 'shows';
        }
        $artistName = trim((string)($input['artist'] ?? ''));
        $relFile = ltrim(str_replace('\\', '/', trim((string)($input['file'] ?? ''))), '/');
        $coverUrl = trim((string)($input['cover_url'] ?? $input['url'] ?? ''));

        if ($coverUrl === '' || strpos($coverUrl, "\0") !== false) {
            http_response_code(400);
            exit(json_encode(['error' => 'Informe uma URL de imagem válida.', 'success' => false]));
        }
        if ($target === 'artist' && $artistName === '') {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome do artista obrigatório.', 'success' => false]));
        }
        if ($target !== 'artist' && ($relFile === '' || strpos($relFile, '..') !== false || strpos($relFile, "\0") !== false)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Arquivo de vídeo inválido.', 'success' => false]));
        }

        // Validação de URL segura (permite HTTP/HTTPS externo público ou arquivo local já em images/)
        $isLocalImg = (strpos($coverUrl, 'images/') === 0 && strpos($coverUrl, '..') === false && preg_match('/^images\/[a-zA-Z0-9._-]+$/', $coverUrl) === 1);
        if (!$isLocalImg) {
            $parsed = @parse_url($coverUrl);
            $scheme = strtolower((string)($parsed['scheme'] ?? ''));
            $host = strtolower((string)($parsed['host'] ?? ''));
            if (($scheme !== 'http' && $scheme !== 'https') || $host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
                http_response_code(400);
                exit(json_encode(['error' => 'URL de imagem não permitida. Use um endereço HTTP/HTTPS público.', 'success' => false]));
            }
            $resolvedIp = @gethostbyname($host);
            if ($resolvedIp !== '' && filter_var($resolvedIp, FILTER_VALIDATE_IP)) {
                if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    http_response_code(400);
                    exit(json_encode(['error' => 'Endereços de rede interna/privada não são permitidos para download de capa.', 'success' => false]));
                }
            }
            $prefix = ($target === 'artist') ? 'artist' : ('video_' . $vType);
            $ident = ($target === 'artist') ? $artistName : ($vType . '_' . $relFile);
            $savedLocal = phplayer_download_and_save_image($coverUrl, $prefix, $ident);
            if ($savedLocal === '' || strpos($savedLocal, 'images/') !== 0) {
                http_response_code(422);
                exit(json_encode(['error' => 'Não foi possível baixar ou validar a imagem da URL informada.', 'success' => false]));
            }
            $coverUrl = $savedLocal;
        }

        if ($target === 'artist') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
                artist VARCHAR(255) PRIMARY KEY,
                artist_photo VARCHAR(1000) DEFAULT NULL,
                bio TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmtFindA = $pdo->prepare("SELECT artist FROM artist_metadata WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) LIMIT 1");
            $stmtFindA->execute([$artistName]);
            $existingArtKey = $stmtFindA->fetchColumn();
            $targetArtKey = ($existingArtKey !== false && trim((string)$existingArtKey) !== '') ? trim((string)$existingArtKey) : $artistName;
            $stmtSaveA = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
            $stmtSaveA->execute([$targetArtKey, $coverUrl]);
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS video_covers (
                cover_key VARCHAR(255) PRIMARY KEY,
                media_type VARCHAR(20) NOT NULL,
                rel_file VARCHAR(1000) NOT NULL,
                cover_url VARCHAR(1000) NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $coverKey = md5($vType . '|' . mb_strtolower($relFile, 'UTF-8'));
            $stmtSaveV = $pdo->prepare("INSERT INTO video_covers (cover_key, media_type, rel_file, cover_url) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE cover_url = VALUES(cover_url), rel_file = VALUES(rel_file)");
            $stmtSaveV->execute([$coverKey, $vType, $relFile, $coverUrl]);
        }

        echo json_encode([
            'success' => true,
            'target' => $target,
            'type' => $vType,
            'artist' => $artistName,
            'file' => $relFile,
            'cover_url' => $coverUrl,
            'downloaded_to_server' => (strpos($coverUrl, 'images/') === 0)
        ]);
        break;

    case 'video_cover_upload':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.', 'success' => false]));
        }
        $target = strtolower(trim((string)($_POST['target'] ?? 'video')));
        $vType = strtolower(trim((string)($_POST['type'] ?? 'shows')));
        if ($vType !== 'shows' && $vType !== 'clips') {
            $vType = 'shows';
        }
        $artistName = trim((string)($_POST['artist'] ?? ''));
        $relFile = ltrim(str_replace('\\', '/', trim((string)($_POST['file'] ?? ''))), '/');

        if ($target === 'artist' && $artistName === '') {
            http_response_code(400);
            exit(json_encode(['error' => 'Nome do artista obrigatório.', 'success' => false]));
        }
        if ($target !== 'artist' && ($relFile === '' || strpos($relFile, '..') !== false || strpos($relFile, "\0") !== false)) {
            http_response_code(400);
            exit(json_encode(['error' => 'Arquivo de vídeo inválido.', 'success' => false]));
        }
        if (empty($_FILES['cover']) || !isset($_FILES['cover']['tmp_name']) || $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            exit(json_encode(['error' => 'Nenhum arquivo de imagem válido enviado.', 'success' => false]));
        }
        if ((int)($_FILES['cover']['size'] ?? 0) > 10 * 1024 * 1024) {
            http_response_code(413);
            exit(json_encode(['error' => 'Imagem muito grande. O tamanho máximo permitido é 10 MB.', 'success' => false]));
        }

        $tmpFile = $_FILES['cover']['tmp_name'];
        $imgInfo = @getimagesize($tmpFile);
        $detectedMime = is_array($imgInfo) ? strtolower((string)($imgInfo['mime'] ?? '')) : '';
        if ($detectedMime === '' && function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $detectedMime = strtolower((string)@finfo_file($fi, $tmpFile));
                @finfo_close($fi);
            }
        }
        $mimeExtMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif'
        ];
        if (!isset($mimeExtMap[$detectedMime])) {
            http_response_code(400);
            exit(json_encode(['error' => 'Formato inválido. Envie apenas imagens JPG, PNG, WEBP ou GIF.', 'success' => false]));
        }

        if (!defined('IMAGES_DIR')) {
            define('IMAGES_DIR', __DIR__ . '/images/');
        }
        if (!is_dir(IMAGES_DIR)) {
            @mkdir(IMAGES_DIR, 0755, true);
        }

        $extOut = $mimeExtMap[$detectedMime];
        $hashSeed = ($target === 'artist') ? $artistName : ($vType . '|' . $relFile);
        $prefixOut = ($target === 'artist') ? 'artist_' : ('video_' . $vType . '_');
        $fileNameOut = $prefixOut . substr(md5($hashSeed . '|' . microtime(true)), 0, 14) . '.' . $extOut;
        $destFull = rtrim(IMAGES_DIR, '/\\') . DIRECTORY_SEPARATOR . $fileNameOut;

        if (!@move_uploaded_file($tmpFile, $destFull)) {
            if (!@copy($tmpFile, $destFull)) {
                http_response_code(500);
                exit(json_encode(['error' => 'Falha ao gravar imagem na pasta /images do servidor.', 'success' => false]));
            }
        }

        $savedRelUrl = 'images/' . $fileNameOut;
        if ($target === 'artist') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS artist_metadata (
                artist VARCHAR(255) PRIMARY KEY,
                artist_photo VARCHAR(1000) DEFAULT NULL,
                bio TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmtFindA = $pdo->prepare("SELECT artist FROM artist_metadata WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?)) LIMIT 1");
            $stmtFindA->execute([$artistName]);
            $existingArtKey = $stmtFindA->fetchColumn();
            $targetArtKey = ($existingArtKey !== false && trim((string)$existingArtKey) !== '') ? trim((string)$existingArtKey) : $artistName;
            $stmtSaveA = $pdo->prepare("INSERT INTO artist_metadata (artist, artist_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE artist_photo = VALUES(artist_photo)");
            $stmtSaveA->execute([$targetArtKey, $savedRelUrl]);
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS video_covers (
                cover_key VARCHAR(255) PRIMARY KEY,
                media_type VARCHAR(20) NOT NULL,
                rel_file VARCHAR(1000) NOT NULL,
                cover_url VARCHAR(1000) NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $coverKey = md5($vType . '|' . mb_strtolower($relFile, 'UTF-8'));
            $stmtSaveV = $pdo->prepare("INSERT INTO video_covers (cover_key, media_type, rel_file, cover_url) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE cover_url = VALUES(cover_url), rel_file = VALUES(rel_file)");
            $stmtSaveV->execute([$coverKey, $vType, $relFile, $savedRelUrl]);
        }

        echo json_encode([
            'success' => true,
            'target' => $target,
            'type' => $vType,
            'artist' => $artistName,
            'file' => $relFile,
            'cover_url' => $savedRelUrl
        ]);
        break;

    case 'video_cover_remove':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['error' => 'Apenas requisições POST são permitidas.', 'success' => false]));
        }
        $target = strtolower(trim((string)($input['target'] ?? 'video')));
        $vType = strtolower(trim((string)($input['type'] ?? 'shows')));
        if ($vType !== 'shows' && $vType !== 'clips') {
            $vType = 'shows';
        }
        $artistName = trim((string)($input['artist'] ?? ''));
        $relFile = ltrim(str_replace('\\', '/', trim((string)($input['file'] ?? ''))), '/');

        if ($target === 'artist' && $artistName !== '') {
            try {
                $stmtDelA = $pdo->prepare("UPDATE artist_metadata SET artist_photo = NULL WHERE LOWER(TRIM(artist)) = LOWER(TRIM(?))");
                $stmtDelA->execute([$artistName]);
            } catch (Throwable $eDelA) {}
        } elseif ($target !== 'artist' && $relFile !== '') {
            try {
                $coverKey = md5($vType . '|' . mb_strtolower($relFile, 'UTF-8'));
                $stmtDelV = $pdo->prepare("DELETE FROM video_covers WHERE cover_key = ?");
                $stmtDelV->execute([$coverKey]);
            } catch (Throwable $eDelV) {}
        }
        echo json_encode(['success' => true, 'target' => $target, 'type' => $vType]);
        break;

    case 'video_auto_frame_save':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
        }
        $type = strtolower(trim((string)($input['type'] ?? $_POST['type'] ?? 'shows')));
        $relFile = (string)($input['file'] ?? $_POST['file'] ?? '');
        $imgDataUri = trim((string)($input['image_data'] ?? $_POST['image_data'] ?? ''));
        if (($type !== 'shows' && $type !== 'clips') || trim($relFile) === '' || strpos($relFile, "\0") !== false || $imgDataUri === '') {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Parâmetros inválidos.']));
        }

        $cfgFrame = phplayer_get_media_dirs_config($pdo);
        $isEnabled = ($type === 'shows') ? $cfgFrame['shows_enabled'] : $cfgFrame['clips_enabled'];
        if (!$isEnabled && !is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'error' => 'Módulo desabilitado.']));
        }
        $configuredDir = ($type === 'shows') ? $cfgFrame['videos_dir'] : $cfgFrame['clips_dir'];
        $realBase = phplayer_resolve_dir_path($configuredDir, false);
        if ($realBase === false || !phplayer_dir_is_accessible($realBase)) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'error' => 'Diretório base não encontrado.']));
        }

        $cleanRel = ltrim(str_replace('\\', '/', $relFile), '/');
        $segments = explode('/', $cleanRel);
        $curTarget = $realBase;
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                http_response_code(403);
                exit(json_encode(['success' => false, 'error' => 'Caminho inválido.']));
            }
            $child = phplayer_resolve_child_entry($curTarget, $seg);
            if ($child === false) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Vídeo não encontrado.']));
            }
            $curTarget = $child['path'];
        }
        $realTarget = @realpath($curTarget) ?: $curTarget;
        $ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
        if (!phplayer_file_is_accessible($realTarget) || !in_array($ext, phplayer_allowed_video_extensions(), true)) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'error' => 'Arquivo de vídeo inválido.']));
        }

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=\r\n]+)$/', $imgDataUri, $mImg)) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Formato de imagem inválido.']));
        }
        $rawBytes = base64_decode($mImg[2], true);
        if ($rawBytes === false || strlen($rawBytes) < 500 || strlen($rawBytes) > 700000) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Tamanho de quadro inválido.']));
        }
        $imgInfo = @getimagesizefromstring($rawBytes);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Conteúdo de imagem corrompido.']));
        }

        if (!defined('IMAGES_DIR')) {
            define('IMAGES_DIR', __DIR__ . '/images/');
        }
        if (!is_dir(IMAGES_DIR)) {
            @mkdir(IMAGES_DIR, 0755, true);
        }
        $videoCoverKey = md5($type . '|' . mb_strtolower($cleanRel, 'UTF-8'));
        $frameFileName = 'vframe_' . $videoCoverKey . '.jpg';
        $frameAbs = rtrim(IMAGES_DIR, '/\\') . DIRECTORY_SEPARATOR . $frameFileName;
        if (!(@is_file($frameAbs) && @filesize($frameAbs) > 500)) {
            @file_put_contents($frameAbs, $rawBytes, LOCK_EX);
        }
        if (@is_file($frameAbs) && @filesize($frameAbs) > 500) {
            echo json_encode(['success' => true, 'cover_url' => 'images/' . $frameFileName]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Não foi possível salvar o quadro em images/.']);
        }
        break;

    case 'video_chapters':
        $type = strtolower(trim((string)($_GET['type'] ?? 'shows')));
        $relFile = (string)($_GET['file'] ?? '');
        if ($type !== 'shows' || trim($relFile) === '' || strpos($relFile, "\0") !== false) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Parâmetros inválidos para capítulos.']));
        }
        $cfgCh = phplayer_get_media_dirs_config($pdo);
        if (!$cfgCh['shows_enabled'] && !is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'error' => 'Módulo de Shows desabilitado.']));
        }
        $cleanRel = ltrim(str_replace('\\', '/', trim($relFile)), '/');
        foreach (explode('/', $cleanRel) as $segCh) {
            if ($segCh === '' || $segCh === '.' || $segCh === '..') {
                http_response_code(403);
                exit(json_encode(['success' => false, 'error' => 'Caminho de arquivo inválido.']));
            }
        }
        $videoKey = md5('shows|' . mb_strtolower($cleanRel, 'UTF-8'));
        $chaptersOut = [];
        $chaptersSource = 'db';
        $chaptersTxtFile = '';
        try {
            phplayer_ensure_video_chapters_table($pdo);
            $stmtGetCh = $pdo->prepare("SELECT id, title, time_seconds, subtitle FROM video_chapters WHERE video_key = ? AND media_type = 'shows' ORDER BY time_seconds ASC, sort_order ASC, id ASC");
            $stmtGetCh->execute([$videoKey]);
            while ($rCh = $stmtGetCh->fetch(PDO::FETCH_ASSOC)) {
                $chaptersOut[] = [
                    'id' => (int)$rCh['id'],
                    'title' => (string)$rCh['title'],
                    'time_seconds' => round(max(0.0, (float)$rCh['time_seconds']), 2),
                    'subtitle' => (string)($rCh['subtitle'] ?? '')
                ];
            }
        } catch (Throwable $eChRead) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'Erro ao consultar capítulos do show.']));
        }

        // Caso não existam capítulos no banco de dados, pesquisar arquivo .txt com o mesmo nome do vídeo
        $resolvedShow = phplayer_resolve_show_video_file($pdo, $cleanRel);
        $resolvedShowPath = (!empty($resolvedShow['ok']) && !empty($resolvedShow['path'])) ? $resolvedShow['path'] : '';
        if (empty($chaptersOut) && $resolvedShowPath !== '') {
            $sidecarTxt = phplayer_find_video_chapters_txt_file($resolvedShowPath);
            if ($sidecarTxt !== false) {
                $parsedFromTxt = phplayer_parse_video_chapters_txt($sidecarTxt);
                if (!empty($parsedFromTxt)) {
                    $chaptersSource = 'txt';
                    $chaptersTxtFile = basename($sidecarTxt);
                    // Sincronizar capítulos encontrados no .txt com o banco de dados (melhor esforço)
                    $syncedToDb = false;
                    try {
                        $pdo->beginTransaction();
                        $stmtInsTxt = $pdo->prepare("INSERT INTO video_chapters (video_key, media_type, rel_file, title, time_seconds, subtitle, sort_order) VALUES (?, 'shows', ?, ?, ?, ?, ?)");
                        foreach ($parsedFromTxt as $tIdx => $tCh) {
                            $tSub = (string)($tCh['subtitle'] ?? '');
                            $stmtInsTxt->execute([$videoKey, $cleanRel, $tCh['title'], $tCh['time_seconds'], $tSub !== '' ? $tSub : null, $tIdx]);
                            $chaptersOut[] = [
                                'id' => (int)$pdo->lastInsertId(),
                                'title' => $tCh['title'],
                                'time_seconds' => $tCh['time_seconds'],
                                'subtitle' => $tSub
                            ];
                        }
                        $pdo->commit();
                        $syncedToDb = true;
                    } catch (Throwable $eTxtSync) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                    }
                    if (!$syncedToDb) {
                        $chaptersOut = [];
                        foreach ($parsedFromTxt as $tIdx => $tCh) {
                            $chaptersOut[] = [
                                'id' => $tIdx + 1,
                                'title' => $tCh['title'],
                                'time_seconds' => $tCh['time_seconds'],
                                'subtitle' => (string)($tCh['subtitle'] ?? '')
                            ];
                        }
                    }
                }
            }
        }

        // Pesquisar legendas <nomedocapitulo>.srt dentro da pasta do artista quando a legenda não estiver preenchida no banco
        if (!empty($chaptersOut) && $resolvedShowPath !== '') {
            $artistDirCh = phplayer_resolve_show_artist_dir($pdo, $cleanRel, $resolvedShowPath);
            $videoDirCh = dirname($resolvedShowPath);
            $stmtUpdSrt = null;
            foreach ($chaptersOut as &$chRef) {
                if (trim((string)($chRef['subtitle'] ?? '')) !== '') continue;
                $foundSrt = phplayer_find_chapter_srt_file($artistDirCh, $videoDirCh, $chRef['title']);
                if ($foundSrt !== false) {
                    $rawSrtDisk = @file_get_contents($foundSrt);
                    if (is_string($rawSrtDisk) && trim($rawSrtDisk) !== '') {
                        $cleanSrtDisk = phplayer_sanitize_chapter_subtitle($rawSrtDisk);
                        if ($cleanSrtDisk !== '') {
                            $chRef['subtitle'] = $cleanSrtDisk;
                            try {
                                if (!empty($chRef['id'])) {
                                    if ($stmtUpdSrt === null) {
                                        $stmtUpdSrt = $pdo->prepare("UPDATE video_chapters SET subtitle = ? WHERE id = ? AND video_key = ?");
                                    }
                                    $stmtUpdSrt->execute([$cleanSrtDisk, (int)$chRef['id'], $videoKey]);
                                }
                            } catch (Throwable $eSrtSyncDb) {}
                        }
                    }
                }
            }
            unset($chRef);
        }

        // Pesquisar também legenda para o show inteiro (<nomedoshow>.srt ou .vtt)
        $showSubtitleContent = '';
        $showSubtitleFile = '';
        $showSubtitleTargetFile = ($resolvedShowPath !== '') ? ((string)pathinfo($resolvedShowPath, PATHINFO_FILENAME) . '.srt') : '';
        $showSubtitleDir = ($resolvedShowPath !== '') ? basename(dirname($resolvedShowPath)) : '';
        if ($resolvedShowPath !== '') {
            $artistDirFull = phplayer_resolve_show_artist_dir($pdo, $cleanRel, $resolvedShowPath);
            $foundShowSub = phplayer_find_full_show_subtitle_file($resolvedShowPath, $artistDirFull);
            if ($foundShowSub !== false && !empty($foundShowSub['path'])) {
                $rawFull = @file_get_contents($foundShowSub['path']);
                if (is_string($rawFull) && trim($rawFull) !== '') {
                    $showSubtitleContent = phplayer_sanitize_full_show_subtitle($rawFull);
                    $showSubtitleFile = (string)$foundShowSub['filename'];
                    $showSubtitleDir = (string)$foundShowSub['dir'];
                }
            }
        }

        echo json_encode([
            'success' => true,
            'type' => 'shows',
            'file' => $cleanRel,
            'source' => $chaptersSource,
            'txt_file' => $chaptersTxtFile,
            'chapters' => $chaptersOut,
            'has_show_subtitle' => ($showSubtitleContent !== ''),
            'show_subtitle' => $showSubtitleContent,
            'show_subtitle_file' => $showSubtitleFile,
            'show_subtitle_target_file' => $showSubtitleTargetFile,
            'show_subtitle_dir' => $showSubtitleDir
        ]);
        break;

    case 'video_chapters_save':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
        }
        $type = strtolower(trim((string)($input['type'] ?? 'shows')));
        $relFile = (string)($input['file'] ?? '');
        $rawChapters = $input['chapters'] ?? null;
        if ($type !== 'shows' || trim($relFile) === '' || strpos($relFile, "\0") !== false || strlen($relFile) > 1000 || !is_array($rawChapters)) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Dados de capítulos inválidos.']));
        }
        if (count($rawChapters) > 300) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Limite máximo de 300 capítulos por show.']));
        }

        $cleanRel = ltrim(str_replace('\\', '/', trim($relFile)), '/');
        $resolvedSave = phplayer_resolve_show_video_file($pdo, $cleanRel);
        if (empty($resolvedSave['ok']) || empty($resolvedSave['path'])) {
            http_response_code((int)($resolvedSave['status'] ?? 403));
            exit(json_encode(['success' => false, 'error' => (string)($resolvedSave['error'] ?? 'Arquivo de show inválido.')]));
        }
        $targetFileCh = $resolvedSave['path'];

        $normalizedChapters = [];
        foreach ($rawChapters as $rowCh) {
            if (!is_array($rowCh)) continue;
            $cTitle = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim((string)($rowCh['title'] ?? '')));
            $cTitle = mb_substr(trim((string)$cTitle), 0, 160, 'UTF-8');
            $cTimeRaw = $rowCh['time_seconds'] ?? null;
            if ($cTitle === '' || !is_numeric($cTimeRaw)) continue;
            $cTime = round((float)$cTimeRaw, 2);
            if (!is_finite($cTime) || $cTime < 0 || $cTime > 86400) continue;
            $cSubtitle = phplayer_sanitize_chapter_subtitle($rowCh['subtitle'] ?? '');
            $normalizedChapters[] = [
                'title' => $cTitle,
                'time_seconds' => $cTime,
                'subtitle' => $cSubtitle
            ];
        }
        usort($normalizedChapters, function($a, $b) {
            if ($a['time_seconds'] == $b['time_seconds']) {
                return strcasecmp($a['title'], $b['title']);
            }
            return ($a['time_seconds'] < $b['time_seconds']) ? -1 : 1;
        });

        $videoKey = md5('shows|' . mb_strtolower($cleanRel, 'UTF-8'));
        try {
            phplayer_ensure_video_chapters_table($pdo);

            $previousChapters = [];
            try {
                $stmtPrevCh = $pdo->prepare("SELECT title, subtitle FROM video_chapters WHERE video_key = ? AND media_type = 'shows'");
                $stmtPrevCh->execute([$videoKey]);
                $previousChapters = $stmtPrevCh->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $ePrevCh) {}

            $pdo->beginTransaction();
            $stmtDelCh = $pdo->prepare("DELETE FROM video_chapters WHERE video_key = ? AND media_type = 'shows'");
            $stmtDelCh->execute([$videoKey]);

            $savedChapters = [];
            if (!empty($normalizedChapters)) {
                $stmtInsCh = $pdo->prepare("INSERT INTO video_chapters (video_key, media_type, rel_file, title, time_seconds, subtitle, sort_order) VALUES (?, 'shows', ?, ?, ?, ?, ?)");
                foreach ($normalizedChapters as $sIdx => $chItem) {
                    $subVal = $chItem['subtitle'] !== '' ? $chItem['subtitle'] : null;
                    $stmtInsCh->execute([$videoKey, $cleanRel, $chItem['title'], $chItem['time_seconds'], $subVal, $sIdx]);
                    $savedChapters[] = [
                        'id' => (int)$pdo->lastInsertId(),
                        'title' => $chItem['title'],
                        'time_seconds' => $chItem['time_seconds'],
                        'subtitle' => $chItem['subtitle']
                    ];
                }
            }
            $pdo->commit();

            // Gravar (ou remover, se lista vazia) o arquivo .txt com o mesmo nome do vídeo
            $txtWriteRes = phplayer_write_video_chapters_txt($targetFileCh, $normalizedChapters);

            // Salvar cada legenda de capítulo como <nomedocapitulo>.srt dentro da pasta do artista
            $artistDirSave = phplayer_resolve_show_artist_dir($pdo, $cleanRel, $targetFileCh);
            $srtSyncRes = phplayer_sync_chapter_srt_files($artistDirSave, $targetFileCh, $normalizedChapters, $previousChapters);

            echo json_encode([
                'success' => true,
                'type' => 'shows',
                'file' => $cleanRel,
                'txt_saved' => (bool)$txtWriteRes['ok'],
                'txt_file' => (string)$txtWriteRes['file'],
                'txt_deleted' => (bool)$txtWriteRes['deleted'],
                'srt_saved' => (bool)$srtSyncRes['ok'],
                'srt_saved_count' => (int)$srtSyncRes['saved_count'],
                'srt_deleted_count' => (int)$srtSyncRes['deleted_count'],
                'srt_files' => $srtSyncRes['files'],
                'srt_dir' => (string)$srtSyncRes['dir'],
                'chapters' => $savedChapters
            ]);
        } catch (Throwable $eChSave) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'Erro ao salvar capítulos no banco de dados.']));
        }
        break;

    case 'video_show_subtitle_save':
        if ($method !== 'POST') {
            http_response_code(405);
            exit(json_encode(['success' => false, 'error' => 'Apenas requisições POST são permitidas.']));
        }
        if (!is_admin_user($pdo)) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'error' => 'Apenas administradores podem gerenciar a legenda do show.']));
        }
        $type = strtolower(trim((string)($input['type'] ?? 'shows')));
        $relFile = (string)($input['file'] ?? '');
        $actionSub = strtolower(trim((string)($input['action'] ?? 'save')));
        if ($type !== 'shows' || trim($relFile) === '' || strpos($relFile, "\0") !== false || strlen($relFile) > 1000) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'error' => 'Parâmetros inválidos para salvar legenda do show.']));
        }
        $cleanRel = ltrim(str_replace('\\', '/', trim($relFile)), '/');
        $resolvedSubShow = phplayer_resolve_show_video_file($pdo, $cleanRel);
        if (empty($resolvedSubShow['ok']) || empty($resolvedSubShow['path'])) {
            http_response_code((int)($resolvedSubShow['status'] ?? 404));
            exit(json_encode(['success' => false, 'error' => (string)($resolvedSubShow['error'] ?? 'Arquivo de vídeo não encontrado.')]));
        }
        $targetShowPath = $resolvedSubShow['path'];
        $artistDirShow = phplayer_resolve_show_artist_dir($pdo, $cleanRel, $targetShowPath);

        $rawToSave = '';
        if ($actionSub === 'delete') {
            $rawToSave = '';
        } elseif ($actionSub === 'merge_chapters') {
            $videoKeySub = md5('shows|' . mb_strtolower($cleanRel, 'UTF-8'));
            $chaptersForMerge = [];
            try {
                phplayer_ensure_video_chapters_table($pdo);
                $stmtMergeCh = $pdo->prepare("SELECT title, time_seconds, subtitle FROM video_chapters WHERE video_key = ? AND media_type = 'shows' ORDER BY time_seconds ASC, sort_order ASC, id ASC");
                $stmtMergeCh->execute([$videoKeySub]);
                while ($rM = $stmtMergeCh->fetch(PDO::FETCH_ASSOC)) {
                    $subM = (string)($rM['subtitle'] ?? '');
                    if (trim($subM) === '') {
                        $foundDiskCh = phplayer_find_chapter_srt_file($artistDirShow, dirname($targetShowPath), (string)$rM['title']);
                        if ($foundDiskCh !== false) {
                            $rawDiskCh = @file_get_contents($foundDiskCh);
                            if (is_string($rawDiskCh) && trim($rawDiskCh) !== '') {
                                $subM = phplayer_sanitize_chapter_subtitle($rawDiskCh);
                            }
                        }
                    }
                    $chaptersForMerge[] = [
                        'title' => (string)$rM['title'],
                        'time_seconds' => (float)$rM['time_seconds'],
                        'subtitle' => $subM
                    ];
                }
            } catch (Throwable $eMerge) {}
            $rawToSave = phplayer_build_merged_show_srt_from_chapters($chaptersForMerge);
            if ($rawToSave === '') {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Nenhum capítulo deste show possui legenda cadastrada para unir.']));
            }
        } else {
            $rawToSave = (string)($input['subtitle'] ?? '');
            if (strlen($rawToSave) > 2097152) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'Arquivo de legenda excede o limite de 2 MB.']));
            }
        }

        $saveShowRes = phplayer_save_full_show_subtitle_file($targetShowPath, $artistDirShow, $rawToSave);
        if (!$saveShowRes['ok']) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'Não foi possível salvar o arquivo .srt na pasta do show (verifique permissões de escrita).']));
        }

        echo json_encode([
            'success' => true,
            'file' => $cleanRel,
            'deleted' => (bool)$saveShowRes['deleted'],
            'has_show_subtitle' => ($saveShowRes['content'] !== ''),
            'show_subtitle' => (string)$saveShowRes['content'],
            'show_subtitle_file' => ($saveShowRes['content'] !== '') ? (string)$saveShowRes['filename'] : '',
            'show_subtitle_target_file' => (string)$saveShowRes['filename'],
            'show_subtitle_dir' => (string)$saveShowRes['dir'],
            'cues_count' => (int)$saveShowRes['cues_count']
        ]);
        break;

    case 'video_subtitle_download':
        $type = strtolower(trim((string)($_GET['type'] ?? 'shows')));
        $relFile = (string)($_GET['file'] ?? '');
        $sourceMode = strtolower(trim((string)($_GET['source'] ?? 'auto')));
        $chapterParam = trim((string)($_GET['chapter'] ?? ''));
        if (($type !== 'shows' && $type !== 'clips') || trim($relFile) === '' || strpos($relFile, "\0") !== false || strlen($relFile) > 1000) {
            http_response_code(400);
            exit('Parâmetros inválidos para download de legenda.');
        }

        $cfgSubDl = phplayer_get_media_dirs_config($pdo);
        $isEnabledSubDl = ($type === 'shows') ? $cfgSubDl['shows_enabled'] : $cfgSubDl['clips_enabled'];
        if (!$isEnabledSubDl && !is_admin_user($pdo)) {
            http_response_code(403);
            exit('Módulo desabilitado.');
        }

        $configuredDirSubDl = ($type === 'shows') ? $cfgSubDl['videos_dir'] : $cfgSubDl['clips_dir'];
        $realBaseSubDl = phplayer_resolve_dir_path($configuredDirSubDl, false);
        if ($realBaseSubDl === false || !phplayer_dir_is_accessible($realBaseSubDl)) {
            http_response_code(404);
            exit('Diretório base não encontrado.');
        }

        $cleanRelSubDl = ltrim(str_replace('\\', '/', trim($relFile)), '/');
        $curTargetSubDl = $realBaseSubDl;
        foreach (explode('/', $cleanRelSubDl) as $segDl) {
            if ($segDl === '' || $segDl === '.' || $segDl === '..') {
                http_response_code(403);
                exit('Caminho inválido.');
            }
            $childDl = phplayer_resolve_child_entry($curTargetSubDl, $segDl);
            if ($childDl === false) {
                http_response_code(404);
                exit('Arquivo de vídeo não encontrado.');
            }
            $curTargetSubDl = $childDl['path'];
        }
        $realTargetSubDl = @realpath($curTargetSubDl);
        $videoPathSubDl = ($realTargetSubDl !== false) ? $realTargetSubDl : $curTargetSubDl;
        if (!phplayer_file_is_accessible($videoPathSubDl)) {
            http_response_code(404);
            exit('Arquivo de vídeo não encontrado.');
        }
        $rootCanonSubDl = @realpath($realBaseSubDl) ?: $realBaseSubDl;
        if ($realTargetSubDl !== false) {
            $withinSubDl = phplayer_path_is_within($realTargetSubDl, $rootCanonSubDl) || phplayer_path_is_within($realTargetSubDl, $realBaseSubDl);
            if (!$withinSubDl && !phplayer_is_safe_symlink_target($realTargetSubDl)) {
                http_response_code(403);
                exit('Acesso negado.');
            }
        }
        $extSubDl = strtolower(pathinfo($videoPathSubDl, PATHINFO_EXTENSION));
        if (!in_array($extSubDl, phplayer_allowed_video_extensions(), true)) {
            http_response_code(403);
            exit('Formato de vídeo não permitido.');
        }

        $artistDirSubDl = ($type === 'shows') ? phplayer_resolve_show_artist_dir($pdo, $cleanRelSubDl, $videoPathSubDl) : dirname($videoPathSubDl);
        $videoDirSubDl = dirname($videoPathSubDl);
        $videoBaseSubDl = (string)pathinfo($videoPathSubDl, PATHINFO_FILENAME);

        $srtOutput = '';
        $downloadBaseName = phplayer_sanitize_chapter_srt_filename($videoBaseSubDl);
        if ($downloadBaseName === '') $downloadBaseName = 'legenda_show';

        if ($chapterParam !== '' && $type === 'shows') {
            $safeChDl = phplayer_sanitize_chapter_srt_filename($chapterParam);
            if ($safeChDl !== '') $downloadBaseName = $safeChDl;
            $foundChSrt = phplayer_find_chapter_srt_file($artistDirSubDl, $videoDirSubDl, $chapterParam);
            if ($foundChSrt !== false) {
                $rawChDisk = @file_get_contents($foundChSrt);
                if (is_string($rawChDisk) && trim($rawChDisk) !== '') {
                    $srtOutput = phplayer_format_full_show_subtitle_as_srt($rawChDisk);
                }
            }
            if ($srtOutput === '') {
                $videoKeyDl = md5('shows|' . mb_strtolower($cleanRelSubDl, 'UTF-8'));
                try {
                    phplayer_ensure_video_chapters_table($pdo);
                    $stmtChDl = $pdo->prepare("SELECT title, time_seconds, subtitle FROM video_chapters WHERE video_key = ? AND media_type = 'shows' ORDER BY time_seconds ASC, sort_order ASC, id ASC");
                    $stmtChDl->execute([$videoKeyDl]);
                    $rowsDl = $stmtChDl->fetchAll(PDO::FETCH_ASSOC);
                    $chParamLower = mb_strtolower($chapterParam, 'UTF-8');
                    $totalRowsDl = count($rowsDl);
                    for ($i = 0; $i < $totalRowsDl; $i++) {
                        $tLow = mb_strtolower(trim((string)$rowsDl[$i]['title']), 'UTF-8');
                        if ($tLow === $chParamLower || phplayer_sanitize_chapter_srt_filename($rowsDl[$i]['title']) === $safeChDl) {
                            $subRow = trim((string)($rowsDl[$i]['subtitle'] ?? ''));
                            if ($subRow !== '') {
                                $nextSecDl = ($i + 1 < $totalRowsDl) ? (float)$rowsDl[$i + 1]['time_seconds'] : null;
                                $srtOutput = phplayer_format_chapter_subtitle_as_srt($subRow, (float)$rowsDl[$i]['time_seconds'], $nextSecDl);
                            }
                            break;
                        }
                    }
                } catch (Throwable $eChDl) {}
            }
        } else {
            // 1. Tentar legenda do show inteiro (<nomedoshow>.srt ou .vtt) quando source = auto ou show
            if ($sourceMode === 'auto' || $sourceMode === 'show') {
                $foundFullDl = phplayer_find_full_show_subtitle_file($videoPathSubDl, $artistDirSubDl);
                if ($foundFullDl !== false && !empty($foundFullDl['path'])) {
                    $rawFullDl = @file_get_contents($foundFullDl['path']);
                    if (is_string($rawFullDl) && trim($rawFullDl) !== '') {
                        $srtOutput = ($foundFullDl['ext'] === 'srt')
                            ? (phplayer_sanitize_full_show_subtitle($rawFullDl) . "\n")
                            : phplayer_format_full_show_subtitle_as_srt($rawFullDl);
                    }
                }
            }
            // 2. Gerar/unir legenda completa a partir dos capítulos quando source = chapters ou fallback de auto
            if ($srtOutput === '' && $type === 'shows' && ($sourceMode === 'auto' || $sourceMode === 'chapters')) {
                $videoKeyDl = md5('shows|' . mb_strtolower($cleanRelSubDl, 'UTF-8'));
                $chaptersDl = [];
                try {
                    phplayer_ensure_video_chapters_table($pdo);
                    $stmtAllDl = $pdo->prepare("SELECT title, time_seconds, subtitle FROM video_chapters WHERE video_key = ? AND media_type = 'shows' ORDER BY time_seconds ASC, sort_order ASC, id ASC");
                    $stmtAllDl->execute([$videoKeyDl]);
                    while ($rD = $stmtAllDl->fetch(PDO::FETCH_ASSOC)) {
                        $subD = (string)($rD['subtitle'] ?? '');
                        if (trim($subD) === '') {
                            $diskChD = phplayer_find_chapter_srt_file($artistDirSubDl, $videoDirSubDl, (string)$rD['title']);
                            if ($diskChD !== false) {
                                $rawDiskD = @file_get_contents($diskChD);
                                if (is_string($rawDiskD) && trim($rawDiskD) !== '') {
                                    $subD = phplayer_sanitize_chapter_subtitle($rawDiskD);
                                }
                            }
                        }
                        $chaptersDl[] = [
                            'title' => (string)$rD['title'],
                            'time_seconds' => (float)$rD['time_seconds'],
                            'subtitle' => $subD
                        ];
                    }
                } catch (Throwable $eAllDl) {}
                $srtOutput = phplayer_build_merged_show_srt_from_chapters($chaptersDl);
            }
        }

        if (trim($srtOutput) === '') {
            http_response_code(404);
            exit('Nenhuma legenda encontrada para este vídeo.');
        }

        $safeOutName = str_replace(['"', "\r", "\n", '/', '\\'], '', $downloadBaseName) . '.srt';
        $asciiFallback = preg_replace('/[^\x20-\x7E]/', '_', $safeOutName);
        if (trim((string)$asciiFallback, '_.') === '' || $asciiFallback === '.srt') {
            $asciiFallback = 'legenda.srt';
        }

        if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
        while (ob_get_level()) { @ob_end_clean(); }
        header('Content-Type: application/x-subrip; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $asciiFallback . '"; filename*=UTF-8\'\'' . rawurlencode($safeOutName));
        header('Content-Length: ' . strlen($srtOutput));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $srtOutput;
        exit;

    case 'video_convert_mp4_list':
    case 'video_convert_mp4_start':
    case 'video_convert_mp4_status':
    case 'video_convert_mp4_cancel':
        if (!function_exists('phplayer_mp4_job_paths')) {
            function phplayer_mp4_job_paths($jobId) {
                $tmpDir = rtrim(sys_get_temp_dir(), '/\\');
                return [
                    'meta' => $tmpDir . DIRECTORY_SEPARATOR . 'phplayer_mp4_job_' . $jobId . '.json',
                    'progress' => $tmpDir . DIRECTORY_SEPARATOR . 'phplayer_mp4_prog_' . $jobId . '.txt',
                    'log' => $tmpDir . DIRECTORY_SEPARATOR . 'phplayer_mp4_log_' . $jobId . '.txt'
                ];
            }
        }
        if (!function_exists('phplayer_mp4_pid_running')) {
            function phplayer_mp4_pid_running($pid) {
                $pid = (int)$pid;
                if ($pid <= 1) return false;
                $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
                if ($isWin) {
                    if (!phplayer_php_func_enabled('exec')) return false;
                    $out = [];
                    @exec('tasklist /FI "PID eq ' . $pid . '" /NH 2>NUL', $out);
                    foreach ($out as $line) {
                        if (preg_match('/\b' . $pid . '\b/', (string)$line)) return true;
                    }
                    return false;
                }
                if (function_exists('posix_kill')) {
                    return @posix_kill($pid, 0);
                }
                if (@is_dir('/proc/' . $pid)) return true;
                if (phplayer_php_func_enabled('exec')) {
                    $code = 1;
                    $out = [];
                    @exec('kill -0 ' . $pid . ' 2>/dev/null', $out, $code);
                    return ($code === 0);
                }
                return false;
            }
        }
        if (!function_exists('phplayer_mp4_kill_pid')) {
            function phplayer_mp4_kill_pid($pid) {
                $pid = (int)$pid;
                if ($pid <= 1) return false;
                $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
                if ($isWin) {
                    if (phplayer_php_func_enabled('exec')) {
                        @exec('taskkill /F /PID ' . $pid . ' >NUL 2>&1');
                        return true;
                    }
                    return false;
                }
                if (function_exists('posix_kill')) {
                    @posix_kill($pid, 15);
                    usleep(150000);
                    if (@posix_kill($pid, 0)) @posix_kill($pid, 9);
                    return true;
                }
                if (phplayer_php_func_enabled('exec')) {
                    @exec('kill -15 ' . $pid . ' 2>/dev/null');
                    usleep(150000);
                    @exec('kill -9 ' . $pid . ' 2>/dev/null');
                    return true;
                }
                return false;
            }
        }
        if (!function_exists('phplayer_mp4_parse_progress')) {
            function phplayer_mp4_parse_progress($progressFile) {
                $res = ['out_time_sec' => 0.0, 'speed' => '', 'progress' => '', 'total_size' => 0];
                if (!@is_file($progressFile)) return $res;
                $raw = @file_get_contents($progressFile);
                if ($raw === false || $raw === '') return $res;
                $lines = preg_split('/\r\n|\r|\n/', $raw);
                foreach ($lines as $line) {
                    $pos = strpos($line, '=');
                    if ($pos === false) continue;
                    $k = trim(substr($line, 0, $pos));
                    $v = trim(substr($line, $pos + 1));
                    if ($k === 'out_time_us' && is_numeric($v)) {
                        $res['out_time_sec'] = max(0.0, ((float)$v) / 1000000.0);
                    } elseif ($k === 'out_time_ms' && is_numeric($v) && $res['out_time_sec'] <= 0.0) {
                        $res['out_time_sec'] = max(0.0, ((float)$v) / 1000000.0);
                    } elseif ($k === 'out_time' && preg_match('/^(\d+):(\d+):(\d+(?:\.\d+)?)$/', $v, $m)) {
                        $res['out_time_sec'] = ((int)$m[1]) * 3600 + ((int)$m[2]) * 60 + (float)$m[3];
                    } elseif ($k === 'speed' && $v !== 'N/A') {
                        $res['speed'] = $v;
                    } elseif ($k === 'progress') {
                        $res['progress'] = strtolower($v);
                    } elseif ($k === 'total_size' && is_numeric($v)) {
                        $res['total_size'] = max(0, (int)$v);
                    }
                }
                return $res;
            }
        }
        if (!function_exists('phplayer_mp4_resolve_video_target')) {
            function phplayer_mp4_resolve_video_target($pdo, $type, $relFile) {
                $type = strtolower(trim((string)$type));
                if ($type !== 'shows' && $type !== 'clips') {
                    return ['error' => 'Tipo de biblioteca inválido (use shows ou clips).', 'code' => 400];
                }
                $relFile = trim((string)$relFile);
                if ($relFile === '' || strpos($relFile, "\0") !== false) {
                    return ['error' => 'Arquivo de vídeo não informado.', 'code' => 400];
                }
                $cfg = phplayer_get_media_dirs_config($pdo);
                $configuredDir = ($type === 'shows') ? $cfg['videos_dir'] : $cfg['clips_dir'];
                $realBase = phplayer_resolve_dir_path($configuredDir, false);
                if ($realBase === false || !phplayer_dir_is_accessible($realBase)) {
                    return ['error' => 'Diretório de vídeos não encontrado no servidor.', 'code' => 404];
                }
                $cleanRel = ltrim(str_replace('\\', '/', $relFile), '/');
                $segments = explode('/', $cleanRel);
                $curTarget = $realBase;
                foreach ($segments as $seg) {
                    if ($seg === '' || $seg === '.' || $seg === '..') {
                        return ['error' => 'Caminho de arquivo inválido.', 'code' => 403];
                    }
                    $child = phplayer_resolve_child_entry($curTarget, $seg);
                    if ($child === false) {
                        return ['error' => 'Arquivo de vídeo não encontrado.', 'code' => 404];
                    }
                    $curTarget = $child['path'];
                }
                $realTarget = @realpath($curTarget);
                $targetPath = ($realTarget !== false) ? $realTarget : $curTarget;
                if (!phplayer_file_is_accessible($targetPath)) {
                    return ['error' => 'Arquivo de vídeo inacessível.', 'code' => 404];
                }
                $rootCanonical = @realpath($realBase) ?: $realBase;
                if ($realTarget !== false) {
                    $withinBase = phplayer_path_is_within($realTarget, $rootCanonical) || phplayer_path_is_within($realTarget, $realBase);
                    if (!$withinBase && !phplayer_is_safe_symlink_target($realTarget)) {
                        return ['error' => 'Acesso negado fora do diretório de vídeos.', 'code' => 403];
                    }
                }
                $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
                $allowedExts = array_unique(array_merge(
                    phplayer_allowed_video_extensions(),
                    ['vob', 'm2ts', 'mts', 'divx', 'rmvb', 'asf', 'f4v', 'm2v']
                ));
                if (!in_array($ext, $allowedExts, true)) {
                    return ['error' => 'Extensão de vídeo não suportada para conversão.', 'code' => 400];
                }
                return [
                    'cfg' => $cfg,
                    'type' => $type,
                    'base_dir' => $realBase,
                    'clean_rel' => $cleanRel,
                    'real_path' => $targetPath,
                    'ext' => $ext
                ];
            }
        }
        if (!function_exists('phplayer_mp4_poll_and_finalize_job')) {
            function phplayer_mp4_poll_and_finalize_job($pdo, $jobId) {
                $paths = phplayer_mp4_job_paths($jobId);
                if (!@is_file($paths['meta'])) {
                    return null;
                }
                $job = json_decode((string)@file_get_contents($paths['meta']), true);
                if (!is_array($job)) return null;

                $status = (string)($job['status'] ?? 'running');
                if ($status === 'running') {
                    $prog = phplayer_mp4_parse_progress($paths['progress']);
                    $dur = max(0.0, (float)($job['duration'] ?? 0));
                    $outSec = (float)$prog['out_time_sec'];
                    $pct = ($dur > 0.5) ? min(99, max(0, (int)round(($outSec / $dur) * 100))) : 0;
                    $job['out_time_sec'] = round($outSec, 1);
                    $job['speed'] = $prog['speed'];
                    $job['percent'] = $pct;
                    if (@is_file($job['temp_path'] ?? '')) {
                        $job['output_size'] = (int)@filesize($job['temp_path']);
                    }

                    $pid = (int)($job['pid'] ?? 0);
                    $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
                    $stillRunning = ($pid > 1) ? phplayer_mp4_pid_running($pid) : false;
                    $progressEnded = ($prog['progress'] === 'end');

                    // No Windows sem PID, consideramos encerrado quando progress=end ou o arquivo de log/progresso ficou inativo
                    if ($isWin && $pid <= 1) {
                        $lastTouch = max(
                            @filemtime($paths['progress']) ?: 0,
                            @filemtime($paths['log']) ?: 0,
                            (int)($job['started_at'] ?? 0)
                        );
                        $stillRunning = !$progressEnded && ((time() - $lastTouch) < 12);
                    }

                    if ($progressEnded || !$stillRunning) {
                        $tempPath = (string)($job['temp_path'] ?? '');
                        $finalPath = (string)($job['final_path'] ?? '');
                        $sourcePath = (string)($job['source_path'] ?? '');
                        $tempOk = ($tempPath !== '' && @is_file($tempPath) && (int)@filesize($tempPath) > 4096);

                        if ($progressEnded && $tempOk) {
                            $moved = false;
                            if ($finalPath === $sourcePath) {
                                // Substituição segura do próprio MP4
                                $backupOld = $sourcePath . '.phplayer_old_' . $jobId;
                                if (@rename($sourcePath, $backupOld)) {
                                    if (@rename($tempPath, $finalPath)) {
                                        @unlink($backupOld);
                                        $moved = true;
                                    } else {
                                        @rename($backupOld, $sourcePath);
                                    }
                                }
                            } else {
                                if (@is_file($finalPath)) {
                                    @unlink($finalPath);
                                }
                                $moved = @rename($tempPath, $finalPath);
                            }

                            if ($moved) {
                                $job['status'] = 'done';
                                $job['percent'] = 100;
                                $job['finished_at'] = time();
                                $job['output_size'] = (int)@filesize($finalPath);

                                // Opcionalmente remover o original e migrar capítulos/capas no banco de dados
                                if (!empty($job['delete_original']) && $sourcePath !== '' && $sourcePath !== $finalPath && @is_file($sourcePath)) {
                                    @unlink($sourcePath);
                                    $oldRel = (string)($job['source_rel'] ?? '');
                                    $newRel = (string)($job['final_rel'] ?? '');
                                    $mType = (string)($job['type'] ?? 'shows');
                                    if ($oldRel !== '' && $newRel !== '' && $oldRel !== $newRel) {
                                        $oldKey = md5($mType . '|' . mb_strtolower($oldRel, 'UTF-8'));
                                        $newKey = md5($mType . '|' . mb_strtolower($newRel, 'UTF-8'));
                                        try {
                                            if ($mType === 'shows') {
                                                phplayer_ensure_video_chapters_table($pdo);
                                                $stmtMigCh = $pdo->prepare("UPDATE video_chapters SET video_key = ?, rel_file = ? WHERE video_key = ? AND media_type = 'shows'");
                                                $stmtMigCh->execute([$newKey, $newRel, $oldKey]);
                                            }
                                            $stmtMigCov = $pdo->prepare("UPDATE video_covers SET cover_key = ?, rel_file = ? WHERE cover_key = ? AND media_type = ?");
                                            $stmtMigCov->execute([$newKey, $newRel, $oldKey, $mType]);
                                        } catch (Throwable $eMig) {}
                                    }
                                    $job['original_deleted'] = true;
                                }
                            } else {
                                $job['status'] = 'error';
                                $job['error'] = 'Conversão concluída, mas não foi possível salvar o arquivo .MP4 na pasta de destino (verifique permissões de escrita).';
                                @unlink($tempPath);
                            }
                        } else {
                            $logTail = '';
                            if (@is_file($paths['log'])) {
                                $rawLog = trim((string)@file_get_contents($paths['log']));
                                if ($rawLog !== '') {
                                    $logLines = array_slice(preg_split('/\r\n|\r|\n/', $rawLog), -6);
                                    $logTail = implode("\n", $logLines);
                                }
                            }
                            $job['status'] = 'error';
                            $job['finished_at'] = time();
                            $job['error'] = $logTail !== '' ? $logTail : 'FFmpeg encerrou antes de concluir a conversão.';
                            if ($tempPath !== '' && @is_file($tempPath)) {
                                @unlink($tempPath);
                            }
                        }
                        @file_put_contents($paths['meta'], json_encode($job, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                    } else {
                        @file_put_contents($paths['meta'], json_encode($job, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                    }
                }

                return [
                    'job_id' => $job['job_id'] ?? $jobId,
                    'status' => $job['status'] ?? 'unknown',
                    'type' => $job['type'] ?? 'shows',
                    'source_rel' => $job['source_rel'] ?? '',
                    'final_rel' => $job['final_rel'] ?? '',
                    'final_name' => basename((string)($job['final_path'] ?? '')),
                    'mode' => $job['mode'] ?? 'auto',
                    'effective_video_codec' => $job['effective_video_codec'] ?? '',
                    'quality' => $job['quality'] ?? 'balanced',
                    'duration' => (float)($job['duration'] ?? 0),
                    'out_time_sec' => (float)($job['out_time_sec'] ?? 0),
                    'percent' => (int)($job['percent'] ?? 0),
                    'speed' => (string)($job['speed'] ?? ''),
                    'output_size' => (int)($job['output_size'] ?? 0),
                    'delete_original' => !empty($job['delete_original']),
                    'original_deleted' => !empty($job['original_deleted']),
                    'started_at' => (int)($job['started_at'] ?? 0),
                    'finished_at' => (int)($job['finished_at'] ?? 0),
                    'error' => (string)($job['error'] ?? '')
                ];
            }
        }

        if ($route === 'video_convert_mp4_list') {
            $cfgConv = phplayer_get_media_dirs_config($pdo);
            $ffmpegBin = phplayer_find_media_binary('ffmpeg', $cfgConv['ffmpeg_path'] ?? '');
            $showsLib = phplayer_scan_video_library($pdo, $cfgConv['videos_dir'], 'shows');
            $clipsLib = phplayer_scan_video_library($pdo, $cfgConv['clips_dir'], 'clips');
            $items = [];
            foreach (['shows' => $showsLib, 'clips' => $clipsLib] as $vType => $libData) {
                foreach (($libData['videos'] ?? []) as $v) {
                    $extU = strtoupper((string)($v['ext'] ?? pathinfo((string)($v['file_name'] ?? ''), PATHINFO_EXTENSION)));
                    $items[] = [
                        'type' => $vType,
                        'artist' => (string)($v['artist'] ?? ''),
                        'title' => (string)($v['title'] ?? ''),
                        'file_name' => (string)($v['file_name'] ?? ''),
                        'file' => (string)($v['file'] ?? ''),
                        'ext' => $extU,
                        'is_mp4' => (strtolower($extU) === 'mp4'),
                        'size' => (int)($v['size'] ?? 0)
                    ];
                }
            }
            // Listar jobs ativos/recentes (últimas 6 horas)
            $jobsList = [];
            $tmpPattern = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'phplayer_mp4_job_*.json';
            foreach ((glob($tmpPattern) ?: []) as $jf) {
                if (preg_match('/phplayer_mp4_job_([a-f0-9]{16,32})\.json$/', $jf, $jm)) {
                    $jData = phplayer_mp4_poll_and_finalize_job($pdo, $jm[1]);
                    if ($jData) {
                        if ($jData['status'] !== 'running' && (time() - max($jData['finished_at'], $jData['started_at'])) > 21600) {
                            continue;
                        }
                        $jobsList[] = $jData;
                    }
                }
            }
            usort($jobsList, function($a, $b) { return ($b['started_at'] ?? 0) <=> ($a['started_at'] ?? 0); });
            echo json_encode([
                'success' => true,
                'ffmpeg_available' => ($ffmpegBin !== ''),
                'ffmpeg_binary' => $ffmpegBin,
                'videos' => $items,
                'jobs' => array_slice($jobsList, 0, 12)
            ]);
            break;
        }

        if ($route === 'video_convert_mp4_status') {
            $jobId = strtolower(trim((string)($_GET['job_id'] ?? '')));
            if (!preg_match('/^[a-f0-9]{16,32}$/', $jobId)) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'ID de conversão inválido.']));
            }
            $jobState = phplayer_mp4_poll_and_finalize_job($pdo, $jobId);
            if (!$jobState) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Tarefa de conversão não encontrada.']));
            }
            echo json_encode(['success' => true, 'job' => $jobState]);
            break;
        }

        if ($route === 'video_convert_mp4_cancel') {
            $rawBody = file_get_contents('php://input');
            $body = json_decode($rawBody ?: '{}', true);
            $jobId = strtolower(trim((string)($body['job_id'] ?? $_POST['job_id'] ?? $_GET['job_id'] ?? '')));
            if (!preg_match('/^[a-f0-9]{16,32}$/', $jobId)) {
                http_response_code(400);
                exit(json_encode(['success' => false, 'error' => 'ID de conversão inválido.']));
            }
            $paths = phplayer_mp4_job_paths($jobId);
            if (!@is_file($paths['meta'])) {
                http_response_code(404);
                exit(json_encode(['success' => false, 'error' => 'Tarefa não encontrada.']));
            }
            $job = json_decode((string)@file_get_contents($paths['meta']), true);
            if (is_array($job)) {
                $pid = (int)($job['pid'] ?? 0);
                if ($pid > 1) {
                    phplayer_mp4_kill_pid($pid);
                }
                if (!empty($job['temp_path']) && @is_file($job['temp_path'])) {
                    @unlink($job['temp_path']);
                }
                $job['status'] = 'cancelled';
                $job['finished_at'] = time();
                $job['error'] = 'Conversão cancelada pelo administrador.';
                @file_put_contents($paths['meta'], json_encode($job, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
            echo json_encode(['success' => true, 'status' => 'cancelled']);
            break;
        }

        // video_convert_mp4_start
        $rawBody = file_get_contents('php://input');
        $body = json_decode($rawBody ?: '{}', true);
        if (!is_array($body)) $body = [];
        $vType = strtolower(trim((string)($body['type'] ?? $_POST['type'] ?? 'shows')));
        $relFile = (string)($body['file'] ?? $_POST['file'] ?? '');
        $mode = strtolower(trim((string)($body['mode'] ?? 'auto')));
        if (!in_array($mode, ['auto', 'remux', 'h264'], true)) $mode = 'auto';
        $quality = strtolower(trim((string)($body['quality'] ?? 'balanced')));
        if (!in_array($quality, ['high', 'balanced', 'compact'], true)) $quality = 'balanced';
        $audioTrackIdx = max(0, min(15, (int)($body['audio_track'] ?? 0)));
        $deleteOriginal = !empty($body['delete_original']);

        $resolved = phplayer_mp4_resolve_video_target($pdo, $vType, $relFile);
        if (isset($resolved['error'])) {
            http_response_code((int)($resolved['code'] ?? 400));
            exit(json_encode(['success' => false, 'error' => $resolved['error']]));
        }

        $cfgStart = $resolved['cfg'];
        $ffmpegBin = phplayer_find_media_binary('ffmpeg', $cfgStart['ffmpeg_path'] ?? '');
        if ($ffmpegBin === '') {
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'FFmpeg não encontrado no servidor. Configure o caminho do FFmpeg em Configurações → Diretórios de Mídia.']));
        }
        if (!phplayer_php_func_enabled('exec') && !phplayer_php_func_enabled('popen')) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'Execução de processos (exec/popen) está desabilitada no PHP deste servidor.']));
        }

        $sourcePath = $resolved['real_path'];
        $sourceDir = dirname($sourcePath);
        if (!@is_writable($sourceDir)) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'error' => 'A pasta do vídeo não possui permissão de escrita no servidor para gravar o arquivo .MP4.']));
        }

        $probe = phplayer_probe_video_media($sourcePath, $cfgStart['ffmpeg_path'] ?? '');
        $durationSec = max(0.0, (float)($probe['duration'] ?? 0));
        $needsVideoReencode = !empty($probe['needs_video_transcode']);
        $useCopyVideo = ($mode === 'remux') || ($mode === 'auto' && !$needsVideoReencode);

        $baseName = pathinfo($sourcePath, PATHINFO_FILENAME);
        $sourceRelDir = str_replace('\\', '/', dirname($resolved['clean_rel']));
        if ($sourceRelDir === '.' || $sourceRelDir === '/') $sourceRelDir = '';

        $candidateName = $baseName . '.mp4';
        $finalPath = $sourceDir . DIRECTORY_SEPARATOR . $candidateName;
        if (strtolower($resolved['ext']) === 'mp4' && !$deleteOriginal) {
            $candidateName = $baseName . ' (MP4).mp4';
            $finalPath = $sourceDir . DIRECTORY_SEPARATOR . $candidateName;
            $nSuffix = 2;
            while (@file_exists($finalPath) && $nSuffix < 50) {
                $candidateName = $baseName . ' (MP4 ' . $nSuffix . ').mp4';
                $finalPath = $sourceDir . DIRECTORY_SEPARATOR . $candidateName;
                $nSuffix++;
            }
        } elseif (strtolower($resolved['ext']) !== 'mp4' && @file_exists($finalPath) && !$deleteOriginal) {
            $candidateName = $baseName . ' (Convertido).mp4';
            $finalPath = $sourceDir . DIRECTORY_SEPARATOR . $candidateName;
            $nSuffix = 2;
            while (@file_exists($finalPath) && $nSuffix < 50) {
                $candidateName = $baseName . ' (Convertido ' . $nSuffix . ').mp4';
                $finalPath = $sourceDir . DIRECTORY_SEPARATOR . $candidateName;
                $nSuffix++;
            }
        }
        $finalRel = ($sourceRelDir !== '' ? $sourceRelDir . '/' : '') . $candidateName;

        $jobId = bin2hex(random_bytes(10));
        $paths = phplayer_mp4_job_paths($jobId);
        $tempPath = $sourceDir . DIRECTORY_SEPARATOR . '.phplayer_converting_' . $jobId . '.mp4';

        $crfMap = ['high' => '19', 'balanced' => '22', 'compact' => '26'];
        $abrMap = ['high' => '256k', 'balanced' => '192k', 'compact' => '128k'];
        $crfVal = $crfMap[$quality] ?? '22';
        $abrVal = $abrMap[$quality] ?? '192k';

        $args = [
            $ffmpegBin,
            '-hide_banner',
            '-loglevel', 'error',
            '-y',
            '-i', $sourcePath,
            '-map', '0:v:0',
            '-map', '0:a:' . $audioTrackIdx . '?',
            '-sn',
            '-dn'
        ];
        if ($useCopyVideo) {
            $args[] = '-c:v';
            $args[] = 'copy';
        } else {
            $args[] = '-c:v';
            $args[] = 'libx264';
            $args[] = '-preset';
            $args[] = 'fast';
            $args[] = '-crf';
            $args[] = $crfVal;
            $args[] = '-pix_fmt';
            $args[] = 'yuv420p';
            $args[] = '-profile:v';
            $args[] = 'high';
            $args[] = '-level';
            $args[] = '4.1';
        }
        $args[] = '-c:a';
        $args[] = 'aac';
        $args[] = '-b:a';
        $args[] = $abrVal;
        $args[] = '-ac';
        $args[] = '2';
        $args[] = '-ar';
        $args[] = '48000';
        $args[] = '-movflags';
        $args[] = '+faststart';
        $args[] = '-progress';
        $args[] = $paths['progress'];
        $args[] = '-nostats';
        $args[] = $tempPath;

        $escapedCmd = implode(' ', array_map('escapeshellarg', $args));
        $isWin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $pid = 0;

        @file_put_contents($paths['progress'], '');
        @file_put_contents($paths['log'], '');

        if ($isWin) {
            if (phplayer_php_func_enabled('popen')) {
                $winCmd = 'start /B "" ' . $escapedCmd . ' 2> ' . escapeshellarg($paths['log']);
                $handle = @popen($winCmd, 'r');
                if ($handle) {
                    @pclose($handle);
                } else {
                    http_response_code(500);
                    exit(json_encode(['success' => false, 'error' => 'Não foi possível iniciar o processo FFmpeg no Windows.']));
                }
            } else {
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => 'Função popen desabilitada no Windows para conversão em segundo plano.']));
            }
        } else {
            $unixCmd = $escapedCmd . ' </dev/null >/dev/null 2>' . escapeshellarg($paths['log']) . ' & echo $!';
            $outPid = [];
            @exec($unixCmd, $outPid);
            $pid = isset($outPid[0]) ? (int)trim((string)$outPid[0]) : 0;
            if ($pid <= 1) {
                http_response_code(500);
                exit(json_encode(['success' => false, 'error' => 'Falha ao iniciar o processo FFmpeg em segundo plano.']));
            }
        }

        $jobMeta = [
            'job_id' => $jobId,
            'pid' => $pid,
            'status' => 'running',
            'type' => $vType,
            'source_rel' => $resolved['clean_rel'],
            'source_path' => $sourcePath,
            'temp_path' => $tempPath,
            'final_path' => $finalPath,
            'final_rel' => $finalRel,
            'mode' => $mode,
            'effective_video_codec' => $useCopyVideo ? 'copy (sem perda)' : 'libx264 (H.264)',
            'quality' => $quality,
            'duration' => $durationSec,
            'out_time_sec' => 0.0,
            'percent' => 0,
            'speed' => '',
            'output_size' => 0,
            'delete_original' => $deleteOriginal,
            'original_deleted' => false,
            'started_at' => time(),
            'finished_at' => 0,
            'error' => ''
        ];
        @file_put_contents($paths['meta'], json_encode($jobMeta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        echo json_encode([
            'success' => true,
            'job' => phplayer_mp4_poll_and_finalize_job($pdo, $jobId)
        ]);
        break;

    case 'video_info':
    case 'video_stream':
    case 'video_thumb':
    case 'video_auto_frame':
    case 'video_subtitle':
        $type = strtolower(trim((string)($_GET['type'] ?? 'shows')));
        $relFile = (string)($_GET['file'] ?? '');
        if (($type !== 'shows' && $type !== 'clips') || trim($relFile) === '' || strpos($relFile, "\0") !== false) {
            http_response_code(400);
            exit('Parâmetros inválidos.');
        }

        $cfgStream = phplayer_get_media_dirs_config($pdo);
        $isEnabled = ($type === 'shows') ? $cfgStream['shows_enabled'] : $cfgStream['clips_enabled'];
        if (!$isEnabled && !is_admin_user($pdo)) {
            http_response_code(403);
            exit('Módulo desabilitado.');
        }

        $configuredDir = ($type === 'shows') ? $cfgStream['videos_dir'] : $cfgStream['clips_dir'];
        $realBase = phplayer_resolve_dir_path($configuredDir, false);
        if ($realBase === false || !phplayer_dir_is_accessible($realBase)) {
            http_response_code(404);
            exit('Diretório base não encontrado.');
        }

        // Confinamento estrito de caminho por segmentos (bloqueio de Path Traversal e suporte a links simbólicos de mídia)
        $cleanRel = ltrim(str_replace('\\', '/', $relFile), '/');
        $segments = explode('/', $cleanRel);
        $curTarget = $realBase;
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                http_response_code(403);
                exit('Caminho inválido.');
            }
            $child = phplayer_resolve_child_entry($curTarget, $seg);
            if ($child === false) {
                http_response_code(404);
                exit('Arquivo não encontrado.');
            }
            $curTarget = $child['path'];
        }

        $realTarget = @realpath($curTarget);
        $targetFileToServe = ($realTarget !== false) ? $realTarget : $curTarget;
        if (!phplayer_file_is_accessible($targetFileToServe)) {
            http_response_code(404);
            exit('Arquivo não encontrado.');
        }
        $rootCanonical = @realpath($realBase) ?: $realBase;
        if ($realTarget !== false) {
            $withinBase = phplayer_path_is_within($realTarget, $rootCanonical) || phplayer_path_is_within($realTarget, $realBase);
            if (!$withinBase && !phplayer_is_safe_symlink_target($realTarget)) {
                http_response_code(403);
                exit('Acesso negado.');
            }
        }
        $realTarget = $targetFileToServe;

        $ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
        if ($route === 'video_info') {
            $allowedInfoExts = phplayer_allowed_video_extensions();
            if (!in_array($ext, $allowedInfoExts, true)) {
                http_response_code(403);
                exit(json_encode(['success' => false, 'error' => 'Formato de vídeo não permitido.']));
            }
            $probe = phplayer_probe_video_media($realTarget, $cfgStream['ffmpeg_path'] ?? '');
            $probe['success'] = true;
            echo json_encode($probe);
            break;
        }
        if ($route === 'video_thumb') {
            $thumbMimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
            if (!isset($thumbMimes[$ext])) {
                http_response_code(403);
                exit('Formato de imagem não permitido.');
            }
            if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
            while (ob_get_level()) { @ob_end_clean(); }
            header('Content-Type: ' . $thumbMimes[$ext]);
            header('Content-Length: ' . filesize($realTarget));
            header('Cache-Control: public, max-age=86400');
            readfile($realTarget);
            exit;
        }
        if ($route === 'video_auto_frame') {
            $allowedFrameExts = phplayer_allowed_video_extensions();
            if (!in_array($ext, $allowedFrameExts, true)) {
                http_response_code(403);
                exit('Formato de vídeo não permitido.');
            }
            if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
            if (!defined('IMAGES_DIR')) {
                define('IMAGES_DIR', __DIR__ . '/images/');
            }
            if (!is_dir(IMAGES_DIR)) {
                @mkdir(IMAGES_DIR, 0755, true);
            }
            $videoCoverKey = md5($type . '|' . mb_strtolower($cleanRel, 'UTF-8'));
            $cacheFile = rtrim(IMAGES_DIR, '/\\') . DIRECTORY_SEPARATOR . 'vframe_' . $videoCoverKey . '.jpg';
            if (!(@is_file($cacheFile) && @filesize($cacheFile) > 500)) {
                phplayer_extract_video_frame_ffmpeg($realTarget, $cacheFile, $cfgStream['ffmpeg_path'] ?? '');
            }
            if (@is_file($cacheFile) && @filesize($cacheFile) > 500) {
                while (ob_get_level()) { @ob_end_clean(); }
                header('Content-Type: image/jpeg');
                header('Content-Length: ' . filesize($cacheFile));
                header('Cache-Control: public, max-age=604800');
                readfile($cacheFile);
                exit;
            }
            http_response_code(404);
            exit('Não foi possível extrair quadro do vídeo.');
        }
        if ($route === 'video_subtitle') {
            if ($ext !== 'vtt' && $ext !== 'srt') {
                http_response_code(403);
                exit('Formato de legenda não permitido.');
            }
            if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
            while (ob_get_level()) { @ob_end_clean(); }
            header('Content-Type: text/vtt; charset=utf-8');
            if ($ext === 'srt') {
                $rawSrt = @file_get_contents($realTarget);
                $vttOut = phplayer_convert_srt_to_vtt($rawSrt !== false ? $rawSrt : '');
                header('Content-Length: ' . strlen($vttOut));
                echo $vttOut;
            } else {
                header('Content-Length: ' . filesize($realTarget));
                readfile($realTarget);
            }
            exit;
        }

        // video_stream
        $videoMimes = [
            'mp4' => 'video/mp4',
            'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'ogv' => 'video/ogg',
            'mov' => 'video/quicktime',
            'mkv' => 'video/x-matroska',
            'avi' => 'video/x-msvideo',
            'wmv' => 'video/x-ms-wmv',
            'flv' => 'video/x-flv',
            'f4v' => 'video/x-flv',
            'mpeg' => 'video/mpeg',
            'mpg' => 'video/mpeg',
            'm2v' => 'video/mpeg',
            'vob' => 'video/mpeg',
            'ts' => 'video/mp2t',
            'm2ts' => 'video/mp2t',
            'mts' => 'video/mp2t',
            '3gp' => 'video/3gpp',
            'divx' => 'video/x-msvideo',
            'rmvb' => 'application/vnd.rn-realmedia-vbr',
            'asf' => 'video/x-ms-asf'
        ];
        if (!isset($videoMimes[$ext])) {
            http_response_code(403);
            exit('Formato de vídeo não permitido.');
        }

        // Stream direto por padrão; transcodificação via FFmpeg só é ativada automaticamente se o áudio for AC-3/E-AC-3 (ou se solicitada manualmente)
        $transcodeMode = strtolower(trim((string)($_GET['transcode'] ?? '')));
        $audioTrackIdx = max(0, min(15, (int)($_GET['audio_track'] ?? 0)));
        $seekSec = max(0.0, (float)($_GET['t'] ?? 0));
        if (in_array($transcodeMode, ['auto', 'audio', 'full', '1'], true)) {
            $customFfmpeg = $cfgStream['ffmpeg_path'] ?? '';
            $ffmpegBin = phplayer_find_media_binary('ffmpeg', $customFfmpeg);
            if ($ffmpegBin !== '') {
                $probe = phplayer_probe_video_media($realTarget, $customFfmpeg);
                $selectedTrack = $probe['audio_tracks'][$audioTrackIdx] ?? ($probe['audio_tracks'][0] ?? null);
                $selectedIsAc3 = $selectedTrack
                    ? !empty($selectedTrack['is_strict_ac3'])
                    : !empty($probe['default_audio_is_ac3']);
                $shouldTranscode = ($transcodeMode === 'audio' || $transcodeMode === 'full' || $transcodeMode === '1')
                    || ($transcodeMode === 'auto' && ($selectedIsAc3 || $audioTrackIdx > 0));
                if ($shouldTranscode) {
                    $transcodeVideo = ($transcodeMode === 'full') || !empty($probe['needs_video_transcode']);
                    if (phplayer_stream_video_ffmpeg($realTarget, $ffmpegBin, $audioTrackIdx, $seekSec, $transcodeVideo)) {
                        exit;
                    }
                }
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
        while (ob_get_level()) { @ob_end_clean(); }
        @ini_set('zlib.output_compression', 'Off');
        @set_time_limit(0);

        $size = filesize($realTarget);
        $mtime = filemtime($realTarget);
        $etag = md5($realTarget . $mtime . $size);
        $fp = @fopen($realTarget, 'rb');
        if (!$fp) {
            http_response_code(500);
            exit('Erro ao abrir o vídeo.');
        }

        header('Content-Type: ' . $videoMimes[$ext]);
        header('Accept-Ranges: bytes');
        header('Cache-Control: public, max-age=3600');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('ETag: "' . $etag . '"');
        header('X-Accel-Buffering: no');

        $start = 0;
        $end = $size - 1;
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=\h*(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
            if ($m[1] !== '') {
                $start = (int)$m[1];
            }
            if ($m[2] !== '') {
                $end = (int)$m[2];
            }
            if ($m[1] === '' && $m[2] !== '') {
                $suffix = (int)$m[2];
                $start = max(0, $size - $suffix);
                $end = $size - 1;
            }
            if ($start < 0 || $start >= $size || $end < $start) {
                fclose($fp);
                http_response_code(416);
                header("Content-Range: bytes */$size");
                exit;
            }
            if ($end >= $size) {
                $end = $size - 1;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
            header('Content-Length: ' . ($end - $start + 1));
            fseek($fp, $start);
        } else {
            http_response_code(200);
            header('Content-Length: ' . $size);
        }

        $remaining = $end - $start + 1;
        while (!feof($fp) && $remaining > 0 && !connection_aborted()) {
            $chunkSize = min(65536, $remaining);
            $buf = fread($fp, $chunkSize);
            if ($buf === false || $buf === '') break;
            echo $buf;
            flush();
            $remaining -= strlen($buf);
        }
        fclose($fp);
        exit;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'API Endpoint Inválido']);
        break;
}
} catch (Throwable $exception) {
    header('Content-Type: application/json; charset=utf-8');
    $msg = 'Erro interno no servidor PHP (Throwable): ' . $exception->getMessage() . ' (' . basename($exception->getFile()) . ':' . $exception->getLine() . ')';
    @file_put_contents('api_errors.log', date('[Y-m-d H:i:s] ') . $msg . "
", FILE_APPEND);
    echo json_encode([
        'error' => $msg,
        'file' => basename($exception->getFile()),
        'line' => $exception->getLine()
    ]);
    exit(0);
}
