<?php

namespace App\Libraries;

/**
 * Pure-PHP MS-TDS 7.1 Client for SQL Server (e.g. SQL Server 2008 db_TMS on 192.168.132.130).
 *
 * Used automatically as a fallback when PHP's native `sqlsrv`, `pdo_sqlsrv`, and `pdo_dblib`
 * extensions are not installed on the Linux/Nginx web server.
 *
 * Implements MS-TDS 7.1 (0x71000001):
 *   - PRELOGIN (0x12) with ENCRYPT_NOT_SUP (0x02)
 *   - LOGIN7   (0x10) with SQL Server Authentication (obfuscated UTF-16LE password)
 *   - SQLBATCH (0x01) with safe parameterized `?` binding
 *   - TABULAR RESULT (0x04) token parser (COLMETADATA, ROW, ENVCHANGE, INFO, ERROR, LOGINACK, DONE*)
 */
class SqlSrvTdsClient
{
    private const PKT_SQL_BATCH   = 0x01;
    private const PKT_TABULAR_RES = 0x04;
    private const PKT_LOGIN7      = 0x10;
    private const PKT_PRELOGIN    = 0x12;

    private const STATUS_NORMAL = 0x00;
    private const STATUS_EOM    = 0x01;

    private const TDS_VERSION_71 = 0x71000001;

    /** @var array<string, self> Request-scoped connection pool */
    private static array $pool = [];

    /** @var resource|null */
    private $socket = null;
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $database;
    private int $timeout;
    private int $packetSize = 4096;
    private int $packetId = 0;
    private bool $connected = false;

    public function __construct(
        string $host,
        int $port,
        string $username,
        string $password,
        string $database,
        int $timeout = 5
    ) {
        $this->host     = $host;
        $this->port     = $port;
        $this->username = $username;
        $this->password = $password;
        $this->database = $database;
        $this->timeout  = $timeout;
    }

    /**
     * Get or create a pooled connection for the given database configuration array.
     */
    public static function fromConfig(array $config, int $timeout = 5): self
    {
        $host     = trim((string)($config['hostname'] ?? ''));
        $port     = (int)($config['port'] ?? 1433);
        $username = (string)($config['username'] ?? '');
        $password = (string)($config['password'] ?? '');
        $database = (string)($config['database'] ?? '');

        if ($host === '') {
            throw new \RuntimeException('SQL Server hostname is empty.');
        }

        $key = md5($host . '|' . $port . '|' . $username . '|' . $database);
        if (isset(self::$pool[$key]) && self::$pool[$key]->isAlive()) {
            return self::$pool[$key];
        }

        $client = new self($host, $port, $username, $password, $database, $timeout);
        $client->connect();
        self::$pool[$key] = $client;

        return $client;
    }

    public function isAlive(): bool
    {
        if (!$this->connected || !is_resource($this->socket)) {
            return false;
        }
        $meta = @stream_get_meta_data($this->socket);
        return empty($meta['eof']) && empty($meta['timed_out']);
    }

    public function connect(): void
    {
        $this->close();

        $errno  = 0;
        $errstr = '';
        $sock   = @stream_socket_client(
            "tcp://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT
        );

        if (!$sock) {
            throw new \RuntimeException("TDS TCP connect failed to {$this->host}:{$this->port} ({$errno}: {$errstr})");
        }

        stream_set_timeout($sock, $this->timeout);
        $this->socket = $sock;

        try {
            $this->doPrelogin();
            $this->doLogin7();
            $this->connected = true;
        } catch (\Throwable $e) {
            $this->close();
            throw $e;
        }
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket    = null;
        $this->connected = false;
    }

    public function __destruct()
    {
        $this->close();
    }

    /**
     * Execute a SELECT (or batch) SQL query with optional positional `?` parameters.
     *
     * @return list<array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        if (!$this->isAlive()) {
            $this->connect();
        }

        $boundSql = empty($params) ? $sql : $this->bindParams($sql, $params);
        $payload  = $this->toUtf16Le($boundSql);

        $this->sendPacket(self::PKT_SQL_BATCH, $payload);
        $rawStream = $this->readMessage();

        return $this->parseTokenStream($rawStream)['rows'];
    }

    /**
     * Safely substitute positional `?` placeholders outside of SQL string literals.
     */
    private function bindParams(string $sql, array $params): string
    {
        $idx     = 0;
        $len     = strlen($sql);
        $out     = '';
        $inQuote = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($ch === "'") {
                $out .= $ch;
                if ($inQuote && ($i + 1) < $len && $sql[$i + 1] === "'") {
                    $out .= "'";
                    $i++;
                } else {
                    $inQuote = !$inQuote;
                }
                continue;
            }

            if (!$inQuote && $ch === '?') {
                if (!array_key_exists($idx, $params)) {
                    throw new \InvalidArgumentException("Missing bound parameter at index {$idx}");
                }
                $out .= $this->quoteLiteral($params[$idx]);
                $idx++;
                continue;
            }

            $out .= $ch;
        }

        return $out;
    }

    private function quoteLiteral($value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }
        $str = str_replace("\0", '', (string)$value);
        $str = str_replace("'", "''", $str);
        return "N'{$str}'";
    }

    private function doPrelogin(): void
    {
        // Option headers: VERSION(5) + ENCRYPTION(5) + INSTOPT(5) + THREADID(5) + TERMINATOR(1) = 21 bytes
        $payload = pack(
            'CnnCnnCnnCnnC',
            0x00, 21, 6,  // VERSION
            0x01, 27, 1,  // ENCRYPTION
            0x02, 28, 1,  // INSTOPT
            0x03, 29, 4,  // THREADID
            0xFF          // TERMINATOR
        );

        $payload .= pack('CCCCCC', 0x09, 0x00, 0x00, 0x00, 0x00, 0x00); // Version
        $payload .= chr(0x02);                                           // ENCRYPT_NOT_SUP
        $payload .= chr(0x00);                                           // Empty instance name
        $payload .= pack('V', getmypid() & 0xFFFFFFFF);                  // Thread ID

        $this->sendPacket(self::PKT_PRELOGIN, $payload);
        $resp = $this->readMessage();

        // Parse encryption option from Prelogin response
        $pos = 0;
        $len = strlen($resp);
        while ($pos < $len) {
            $opt = ord($resp[$pos]);
            if ($opt === 0xFF) {
                break;
            }
            if ($pos + 5 > $len) {
                break;
            }
            $u = unpack('noffset/nlength', substr($resp, $pos + 1, 4));
            if ($opt === 0x01 && $u['length'] >= 1 && ($u['offset'] + 1) <= $len) {
                $enc = ord($resp[$u['offset']]);
                // 0x01 = ENCRYPT_ON, 0x03 = ENCRYPT_REQ -> TLS required
                if ($enc === 0x01 || $enc === 0x03) {
                    throw new \RuntimeException('SQL Server requires TLS encryption which is not enabled in SqlSrvTdsClient.');
                }
            }
            $pos += 5;
        }
    }

    private function doLogin7(): void
    {
        $hostName   = gethostname() ?: 'php-client';
        $appName    = 'FormBuilder-CI4';
        $cltIntName = 'PHP-TDS';
        $serverName = $this->host;
        $language   = '';

        $uHost   = $this->toUtf16Le($hostName);
        $uUser   = $this->toUtf16Le($this->username);
        $uPass   = $this->obfuscatePassword($this->password);
        $uApp    = $this->toUtf16Le($appName);
        $uServer = $this->toUtf16Le($serverName);
        $uCltInt = $this->toUtf16Le($cltIntName);
        $uLang   = $this->toUtf16Le($language);
        $uDb     = $this->toUtf16Le($this->database);

        // TDS 7.1 Login7 fixed header is 86 bytes
        $offset = 86;

        $ibHost   = $offset; $cchHost   = intdiv(strlen($uHost), 2);   $offset += strlen($uHost);
        $ibUser   = $offset; $cchUser   = intdiv(strlen($uUser), 2);   $offset += strlen($uUser);
        $ibPass   = $offset; $cchPass   = intdiv(strlen($uPass), 2);   $offset += strlen($uPass);
        $ibApp    = $offset; $cchApp    = intdiv(strlen($uApp), 2);    $offset += strlen($uApp);
        $ibServer = $offset; $cchServer = intdiv(strlen($uServer), 2); $offset += strlen($uServer);
        $ibUnused = 0;       $cbUnused  = 0;
        $ibCltInt = $offset; $cchCltInt = intdiv(strlen($uCltInt), 2); $offset += strlen($uCltInt);
        $ibLang   = $offset; $cchLang   = intdiv(strlen($uLang), 2);   $offset += strlen($uLang);
        $ibDb     = $offset; $cchDb     = intdiv(strlen($uDb), 2);     $offset += strlen($uDb);
        $ibSspi   = $offset; $cbSspi    = 0;
        $ibAtch   = $offset; $cchAtch   = 0;

        $totalLen = $offset;

        $header = pack(
            'VVVVVVCCCCVV',
            $totalLen,
            self::TDS_VERSION_71,
            $this->packetSize,
            0x07000000,               // ClientProgVer
            getmypid() & 0xFFFFFFFF,  // ClientPID
            0,                        // ConnectionID
            0xE0,                     // OptionFlags1: fUseDB | fDatabase | fSetLang
            0x03,                     // OptionFlags2: fInitLang | fODBC (SQL Auth, fIntSecurity=0)
            0x00,                     // TypeFlags
            0x00,                     // OptionFlags3
            0,                        // ClientTimeZone
            0x00000409                // ClientLCID (en-US)
        );

        $header .= pack(
            'vvvvvvvvvvvvvvvvvv',
            $ibHost,   $cchHost,
            $ibUser,   $cchUser,
            $ibPass,   $cchPass,
            $ibApp,    $cchApp,
            $ibServer, $cchServer,
            $ibUnused, $cbUnused,
            $ibCltInt, $cchCltInt,
            $ibLang,   $cchLang,
            $ibDb,     $cchDb
        );

        $header .= "\x00\x00\x00\x00\x00\x00"; // ClientID (6 bytes)
        $header .= pack('vvvv', $ibSspi, $cbSspi, $ibAtch, $cchAtch);

        $payload = $header . $uHost . $uUser . $uPass . $uApp . $uServer . $uCltInt . $uLang . $uDb;

        $this->sendPacket(self::PKT_LOGIN7, $payload);
        $resp   = $this->readMessage();
        $parsed = $this->parseTokenStream($resp);

        if (empty($parsed['login_ack'])) {
            $errMsg = !empty($parsed['errors']) ? implode(' | ', $parsed['errors']) : 'SQL Server did not acknowledge Login7.';
            throw new \RuntimeException('TDS Login failed: ' . $errMsg);
        }
    }

    private function obfuscatePassword(string $password): string
    {
        $utf16 = $this->toUtf16Le($password);
        $len   = strlen($utf16);
        $out   = '';
        for ($i = 0; $i < $len; $i++) {
            $b = ord($utf16[$i]);
            $swapped = (($b << 4) & 0xF0) | (($b >> 4) & 0x0F);
            $out .= chr($swapped ^ 0xA5);
        }
        return $out;
    }

    private function sendPacket(int $type, string $payload): void
    {
        $maxChunk = max(512, $this->packetSize - 8);
        $len      = strlen($payload);
        $offset   = 0;

        do {
            $chunk  = substr($payload, $offset, $maxChunk);
            $offset += strlen($chunk);
            $status = ($offset >= $len) ? self::STATUS_EOM : self::STATUS_NORMAL;

            $this->packetId = ($this->packetId + 1) & 0xFF;
            $pktLen         = 8 + strlen($chunk);
            $header         = pack('CCnnCC', $type, $status, $pktLen, 0, $this->packetId, 0);
            $frame          = $header . $chunk;

            $written = 0;
            $toWrite = strlen($frame);
            while ($written < $toWrite) {
                $n = @fwrite($this->socket, substr($frame, $written));
                if ($n === false || $n === 0) {
                    throw new \RuntimeException('Failed to write TDS packet to SQL Server.');
                }
                $written += $n;
            }
        } while ($offset < $len);
    }

    private function readExact(int $length): string
    {
        $buf = '';
        while (strlen($buf) < $length) {
            $chunk = @fread($this->socket, $length - strlen($buf));
            if ($chunk === false || $chunk === '') {
                $meta = is_resource($this->socket) ? @stream_get_meta_data($this->socket) : [];
                if (!empty($meta['timed_out'])) {
                    throw new \RuntimeException('TDS read timed out waiting for SQL Server response.');
                }
                throw new \RuntimeException('Unexpected EOF reading TDS packet from SQL Server.');
            }
            $buf .= $chunk;
        }
        return $buf;
    }

    private function readMessage(): string
    {
        $message = '';
        while (true) {
            $hdr = $this->readExact(8);
            $h   = unpack('Ctype/Cstatus/nlength/nspid/CpacketId/Cwindow', $hdr);

            $bodyLen = max(0, (int)$h['length'] - 8);
            if ($bodyLen > 0) {
                $message .= $this->readExact($bodyLen);
            }

            if (((int)$h['status'] & self::STATUS_EOM) === self::STATUS_EOM) {
                break;
            }
        }
        return $message;
    }

    /**
     * Parse MS-TDS 7.1 tabular result token stream.
     *
     * @return array{rows: list<array<string, mixed>>, login_ack: bool, errors: list<string>}
     */
    private function parseTokenStream(string $data): array
    {
        $pos      = 0;
        $len      = strlen($data);
        $columns  = [];
        $rows     = [];
        $loginAck = false;
        $errors   = [];

        while ($pos < $len) {
            $token = ord($data[$pos++]);

            switch ($token) {
                case 0x81: // COLMETADATA
                    $columns = $this->parseColMetaData($data, $pos);
                    break;

                case 0xD1: // ROW
                    $rows[] = $this->parseRow($data, $pos, $columns);
                    break;

                case 0xE3: // ENVCHANGE
                    $tLen = $this->readUInt16($data, $pos);
                    $envData = substr($data, $pos, $tLen);
                    $pos += $tLen;
                    // Type 4 = Packet size negotiated by server
                    if ($tLen >= 2 && ord($envData[0]) === 4) {
                        $newLen = ord($envData[1]) * 2;
                        if ($newLen > 0 && (2 + $newLen) <= $tLen) {
                            $newSize = (int)$this->fromUtf16Le(substr($envData, 2, $newLen));
                            if ($newSize >= 512 && $newSize <= 32767) {
                                $this->packetSize = $newSize;
                            }
                        }
                    }
                    break;

                case 0xAB: // INFO
                    $tLen = $this->readUInt16($data, $pos);
                    $pos += $tLen;
                    break;

                case 0xAA: // ERROR
                    $tLen    = $this->readUInt16($data, $pos);
                    $endPos  = $pos + $tLen;
                    $errNum  = $this->readInt32($data, $pos);
                    $state   = ord($data[$pos++]);
                    $class   = ord($data[$pos++]);
                    $msgLen  = $this->readUInt16($data, $pos);
                    $msgText = $this->fromUtf16Le(substr($data, $pos, $msgLen * 2));
                    $pos     = $endPos;
                    if ($class > 10) {
                        $errors[] = "[SQL {$errNum}] {$msgText}";
                    }
                    break;

                case 0xAD: // LOGINACK
                    $tLen     = $this->readUInt16($data, $pos);
                    $pos     += $tLen;
                    $loginAck = true;
                    break;

                case 0xFD: // DONE
                case 0xFE: // DONEPROC
                case 0xFF: // DONEINPROC
                    // TDS 7.1 DONE token is 8 bytes: status(2), curCmd(2), rowCount(4)
                    $status = $this->readUInt16($data, $pos);
                    $pos   += 6;
                    break;

                case 0x79: // RETURNSTATUS
                    $pos += 4;
                    break;

                case 0xA9: // ORDER
                    $tLen = $this->readUInt16($data, $pos);
                    $pos += $tLen;
                    break;

                case 0xA4: // TABNAME
                case 0xA5: // COLINFO
                case 0x78: // OFFSET
                    $tLen = $this->readUInt16($data, $pos);
                    $pos += $tLen;
                    break;

                default:
                    throw new \RuntimeException(sprintf('Unsupported TDS token 0x%02X at offset %d', $token, $pos - 1));
            }
        }

        if (!empty($errors) && !$loginAck && empty($rows)) {
            throw new \RuntimeException('SQL Server error: ' . implode(' | ', $errors));
        }

        return [
            'rows'      => $rows,
            'login_ack' => $loginAck,
            'errors'    => $errors,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseColMetaData(string $data, int &$pos): array
    {
        $colCount = $this->readUInt16($data, $pos);
        if ($colCount === 0xFFFF) {
            return [];
        }

        $cols = [];
        for ($i = 0; $i < $colCount; $i++) {
            // TDS 7.1: UserType is 2 bytes, Flags is 2 bytes
            $pos += 4;
            $type = ord($data[$pos++]);
            $col  = ['type' => $type, 'len' => 0, 'prec' => 0, 'scale' => 0];

            switch ($type) {
                // Fixed-length types (no extra type info)
                case 0x1F: // NULL
                case 0x30: // TINYINT
                case 0x32: // BIT
                case 0x34: // SMALLINT
                case 0x38: // INT
                case 0x3A: // SMALLDATETIME
                case 0x3B: // REAL
                case 0x3C: // MONEY
                case 0x3D: // DATETIME
                case 0x3E: // FLOAT
                case 0x7A: // SMALLMONEY
                case 0x7F: // BIGINT
                    break;

                // 1-byte max length
                case 0x24: // UNIQUEIDENTIFIER
                case 0x25: // VARBINARY
                case 0x26: // INTN
                case 0x27: // VARCHAR
                case 0x2D: // BINARY
                case 0x2F: // CHAR
                case 0x68: // BITN
                case 0x6D: // FLTN
                case 0x6E: // MONEYN
                case 0x6F: // DATETIMN
                    $col['len'] = ord($data[$pos++]);
                    break;

                // Decimal / Numeric: 1-byte len + precision + scale
                case 0x6A: // DECIMALN
                case 0x6C: // NUMERICN
                    $col['len']   = ord($data[$pos++]);
                    $col['prec']  = ord($data[$pos++]);
                    $col['scale'] = ord($data[$pos++]);
                    break;

                // 2-byte max length without collation
                case 0xA5: // BIGVARBINARY
                case 0xAD: // BIGBINARY
                    $col['len'] = $this->readUInt16($data, $pos);
                    break;

                // 2-byte max length + 5-byte collation (TDS 7.1)
                case 0xA7: // BIGVARCHAR
                case 0xAF: // BIGCHAR
                case 0xE7: // NVARCHAR
                case 0xEF: // NCHAR
                    $col['len'] = $this->readUInt16($data, $pos);
                    $pos       += 5; // 5-byte COLLATION
                    break;

                // LOB types: TEXT(0x23), NTEXT(0x63), IMAGE(0x22)
                case 0x23: // TEXT
                case 0x63: // NTEXT
                    $col['len'] = $this->readInt32($data, $pos);
                    $pos       += 5; // 5-byte COLLATION
                    $this->skipTableName($data, $pos);
                    break;

                case 0x22: // IMAGE
                    $col['len'] = $this->readInt32($data, $pos);
                    $this->skipTableName($data, $pos);
                    break;

                case 0x62: // SQL_VARIANT
                    $col['len'] = $this->readInt32($data, $pos);
                    break;

                default:
                    throw new \RuntimeException(sprintf('Unsupported TDS column type 0x%02X', $type));
            }

            $nameCharLen = ord($data[$pos++]);
            $name        = $nameCharLen > 0
                ? $this->fromUtf16Le(substr($data, $pos, $nameCharLen * 2))
                : ('col_' . $i);
            $pos += $nameCharLen * 2;

            $col['name'] = $name;
            $cols[]      = $col;
        }

        return $cols;
    }

    /**
     * Skip multi-part table name in TDS 7.1 LOB column metadata (TEXT/NTEXT/IMAGE).
     */
    private function skipTableName(string $data, int &$pos): void
    {
        // TDS 7.1 uses US_VARCHAR for table name in COLMETADATA (not numParts-prefixed like 7.2)
        // Actually in TDS 7.1: TableName = US_VARCHAR (2-byte char len + UTF-16LE chars)
        $charLen = $this->readUInt16($data, $pos);
        $pos    += $charLen * 2;
    }

    /**
     * @param list<array<string, mixed>> $columns
     * @return array<string, mixed>
     */
    private function parseRow(string $data, int &$pos, array $columns): array
    {
        $row = [];
        foreach ($columns as $col) {
            $type = $col['type'];
            $val  = null;

            switch ($type) {
                case 0x1F: // NULL
                    $val = null;
                    break;

                case 0x30: // TINYINT
                    $val = ord($data[$pos++]);
                    break;

                case 0x32: // BIT
                    $val = ord($data[$pos++]) !== 0 ? 1 : 0;
                    break;

                case 0x34: // SMALLINT
                    $val = $this->readInt16($data, $pos);
                    break;

                case 0x38: // INT
                    $val = $this->readInt32($data, $pos);
                    break;

                case 0x7F: // BIGINT
                    $val = $this->readInt64($data, $pos);
                    break;

                case 0x3B: // REAL (float32)
                    $val = unpack('g', substr($data, $pos, 4))[1];
                    $pos += 4;
                    break;

                case 0x3E: // FLOAT (float64)
                    $val = unpack('e', substr($data, $pos, 8))[1];
                    $pos += 8;
                    break;

                case 0x3A: // SMALLDATETIME (4 bytes)
                    $val = $this->decodeSmallDateTime(substr($data, $pos, 4));
                    $pos += 4;
                    break;

                case 0x3D: // DATETIME (8 bytes)
                    $val = $this->decodeDateTime(substr($data, $pos, 8));
                    $pos += 8;
                    break;

                case 0x3C: // MONEY (8 bytes)
                    $val = $this->decodeMoney8(substr($data, $pos, 8));
                    $pos += 8;
                    break;

                case 0x7A: // SMALLMONEY (4 bytes)
                    $val = $this->readInt32($data, $pos) / 10000;
                    break;

                case 0x26: // INTN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } elseif ($n === 1) {
                        $val = ord($data[$pos++]);
                    } elseif ($n === 2) {
                        $val = $this->readInt16($data, $pos);
                    } elseif ($n === 4) {
                        $val = $this->readInt32($data, $pos);
                    } elseif ($n === 8) {
                        $val = $this->readInt64($data, $pos);
                    } else {
                        $pos += $n;
                    }
                    break;

                case 0x68: // BITN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } else {
                        $val = ord($data[$pos++]) !== 0 ? 1 : 0;
                    }
                    break;

                case 0x6D: // FLTN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } elseif ($n === 4) {
                        $val = unpack('g', substr($data, $pos, 4))[1];
                        $pos += 4;
                    } elseif ($n === 8) {
                        $val = unpack('e', substr($data, $pos, 8))[1];
                        $pos += 8;
                    } else {
                        $pos += $n;
                    }
                    break;

                case 0x6E: // MONEYN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } elseif ($n === 4) {
                        $val = $this->readInt32($data, $pos) / 10000;
                    } elseif ($n === 8) {
                        $val = $this->decodeMoney8(substr($data, $pos, 8));
                        $pos += 8;
                    } else {
                        $pos += $n;
                    }
                    break;

                case 0x6F: // DATETIMN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } elseif ($n === 4) {
                        $val = $this->decodeSmallDateTime(substr($data, $pos, 4));
                        $pos += 4;
                    } elseif ($n === 8) {
                        $val = $this->decodeDateTime(substr($data, $pos, 8));
                        $pos += 8;
                    } else {
                        $pos += $n;
                    }
                    break;

                case 0x6A: // DECIMALN
                case 0x6C: // NUMERICN
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } else {
                        $val = $this->decodeDecimal(substr($data, $pos, $n), (int)$col['scale']);
                        $pos += $n;
                    }
                    break;

                case 0x24: // UNIQUEIDENTIFIER
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } elseif ($n === 16) {
                        $raw = substr($data, $pos, 16);
                        $pos += 16;
                        $u   = unpack('Vd1/vd2/vd3/n2d4/Nd5', $raw);
                        $val = sprintf(
                            '%08X-%04X-%04X-%04X-%04X%08X',
                            $u['d1'] & 0xFFFFFFFF,
                            $u['d2'] & 0xFFFF,
                            $u['d3'] & 0xFFFF,
                            $u['d41'] & 0xFFFF,
                            $u['d42'] & 0xFFFF,
                            $u['d5'] & 0xFFFFFFFF
                        );
                    } else {
                        $pos += $n;
                    }
                    break;

                case 0x27: // VARCHAR (1-byte len)
                case 0x2F: // CHAR (1-byte len)
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } else {
                        $val = $this->fromAnsi(substr($data, $pos, $n));
                        $pos += $n;
                    }
                    break;

                case 0x25: // VARBINARY (1-byte len)
                case 0x2D: // BINARY (1-byte len)
                    $n = ord($data[$pos++]);
                    if ($n === 0) {
                        $val = null;
                    } else {
                        $val = substr($data, $pos, $n);
                        $pos += $n;
                    }
                    break;

                case 0xA7: // BIGVARCHAR (2-byte len, 0xFFFF = NULL)
                case 0xAF: // BIGCHAR
                    $n = $this->readUInt16($data, $pos);
                    if ($n === 0xFFFF) {
                        $val = null;
                    } else {
                        $val = $this->fromAnsi(substr($data, $pos, $n));
                        $pos += $n;
                    }
                    break;

                case 0xE7: // NVARCHAR (2-byte byte-len, 0xFFFF = NULL)
                case 0xEF: // NCHAR
                    $n = $this->readUInt16($data, $pos);
                    if ($n === 0xFFFF) {
                        $val = null;
                    } else {
                        $val = $this->fromUtf16Le(substr($data, $pos, $n));
                        $pos += $n;
                    }
                    break;

                case 0xA5: // BIGVARBINARY (2-byte len, 0xFFFF = NULL)
                case 0xAD: // BIGBINARY
                    $n = $this->readUInt16($data, $pos);
                    if ($n === 0xFFFF) {
                        $val = null;
                    } else {
                        $val = substr($data, $pos, $n);
                        $pos += $n;
                    }
                    break;

                case 0x23: // TEXT
                case 0x63: // NTEXT
                case 0x22: // IMAGE
                    $ptrLen = ord($data[$pos++]);
                    if ($ptrLen === 0) {
                        $val = null;
                    } else {
                        $pos += $ptrLen; // textptr
                        $pos += 8;       // timestamp
                        $byteLen = $this->readInt32($data, $pos);
                        $raw     = $byteLen > 0 ? substr($data, $pos, $byteLen) : '';
                        $pos    += max(0, $byteLen);
                        if ($type === 0x63) {
                            $val = $this->fromUtf16Le($raw);
                        } elseif ($type === 0x23) {
                            $val = $this->fromAnsi($raw);
                        } else {
                            $val = $raw;
                        }
                    }
                    break;

                case 0x62: // SQL_VARIANT
                    $n = $this->readInt32($data, $pos);
                    if ($n === 0) {
                        $val = null;
                    } else {
                        $pos += $n;
                        $val = null;
                    }
                    break;

                default:
                    throw new \RuntimeException(sprintf('Unsupported TDS row value type 0x%02X', $type));
            }

            $row[$col['name']] = $val;
        }

        return $row;
    }

    private function decodeDateTime(string $bytes): string
    {
        $days  = $this->unpackSignedInt32(substr($bytes, 0, 4));
        $ticks = unpack('V', substr($bytes, 4, 4))[1]; // 1/300th of a second
        $secs  = (int)round($ticks / 300);

        $dt = new \DateTimeImmutable('1900-01-01 00:00:00', new \DateTimeZone('UTC'));
        if ($days !== 0) {
            $dt = $dt->modify(($days >= 0 ? '+' : '') . $days . ' days');
        }
        if ($secs > 0) {
            $dt = $dt->modify('+' . $secs . ' seconds');
        }
        return $dt->format('Y-m-d H:i:s');
    }

    private function decodeSmallDateTime(string $bytes): string
    {
        $u    = unpack('vdays/vmins', $bytes);
        $dt   = new \DateTimeImmutable('1900-01-01 00:00:00', new \DateTimeZone('UTC'));
        $dt   = $dt->modify('+' . (int)$u['days'] . ' days')->modify('+' . (int)$u['mins'] . ' minutes');
        return $dt->format('Y-m-d H:i:s');
    }

    private function decodeMoney8(string $bytes): float
    {
        // High 4 bytes first, then Low 4 bytes
        $hi = $this->unpackSignedInt32(substr($bytes, 0, 4));
        $lo = unpack('V', substr($bytes, 4, 4))[1];
        $val = ($hi * 4294967296.0) + $lo;
        return $val / 10000.0;
    }

    private function decodeDecimal(string $bytes, int $scale): string
    {
        $sign = ord($bytes[0]) === 0 ? '-' : '';
        $num  = 0.0;
        $mult = 1.0;
        for ($i = 1, $n = strlen($bytes); $i < $n; $i++) {
            $num  += ord($bytes[$i]) * $mult;
            $mult *= 256.0;
        }
        if ($scale > 0) {
            return $sign . number_format($num / (10 ** $scale), $scale, '.', '');
        }
        return $sign . (string)$num;
    }

    private function readUInt16(string $data, int &$pos): int
    {
        $v    = unpack('v', substr($data, $pos, 2))[1];
        $pos += 2;
        return (int)$v;
    }

    private function readInt16(string $data, int &$pos): int
    {
        $v    = unpack('v', substr($data, $pos, 2))[1];
        $pos += 2;
        return ($v >= 0x8000) ? ($v - 0x10000) : (int)$v;
    }

    private function readInt32(string $data, int &$pos): int
    {
        $v    = $this->unpackSignedInt32(substr($data, $pos, 4));
        $pos += 4;
        return $v;
    }

    private function unpackSignedInt32(string $bytes): int
    {
        $v = unpack('V', $bytes)[1];
        return ($v >= 0x80000000) ? ($v - 0x100000000) : (int)$v;
    }

    private function readInt64(string $data, int &$pos): int
    {
        $v    = unpack('P', substr($data, $pos, 8))[1];
        $pos += 8;
        return (int)$v;
    }

    private function toUtf16Le(string $str): string
    {
        if ($str === '') {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($str, 'UTF-16LE', 'UTF-8');
        }
        return (string)iconv('UTF-8', 'UTF-16LE//IGNORE', $str);
    }

    private function fromUtf16Le(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($bytes, 'UTF-8', 'UTF-16LE');
        }
        return (string)iconv('UTF-16LE', 'UTF-8//IGNORE', $bytes);
    }

    private function fromAnsi(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        }
        return (string)iconv('CP1252', 'UTF-8//IGNORE', $bytes);
    }
}
