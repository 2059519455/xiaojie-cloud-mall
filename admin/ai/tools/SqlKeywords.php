<?php
// MySQL 5.7 保留字识别与标识符转义工具
if(!defined('AI_GUARD')) exit('Access Denied');

class SqlKeywords {

    const RESERVED57 = 'ACCESSIBLE ADD ALL ALTER ANALYZE AND AS ASC ASENSITIVE BEFORE BETWEEN BIGINT BINARY BLOB BOTH BY '
        . 'CALL CASCADE CASE CHANGE CHAR CHARACTER CHECK COLLATE COLUMN CONDITION CONSTRAINT CONTINUE CONVERT CREATE CROSS '
        . 'CURRENT_DATE CURRENT_TIME CURRENT_TIMESTAMP CURRENT_USER CURSOR DATABASE DATABASES DAY_HOUR DAY_MICROSECOND '
        . 'DAY_MINUTE DAY_SECOND DEC DECIMAL DECLARE DEFAULT DELAYED DELETE DESC DESCRIBE DETERMINISTIC DISTINCT DISTINCTROW '
        . 'DIV DOUBLE DROP DUAL EACH ELSE ELSEIF ENCLOSED ESCAPED EXISTS EXIT EXPLAIN FALSE FETCH FLOAT FLOAT4 FLOAT8 FOR '
        . 'FORCE FOREIGN FROM FULLTEXT GENERATED GET GRANT GROUP HAVING HIGH_PRIORITY HOUR_MICROSECOND HOUR_MINUTE '
        . 'HOUR_SECOND IF IGNORE IN INDEX INFILE INNER INOUT INSENSITIVE INSERT INT INT1 INT2 INT3 INT4 INT8 INTEGER '
        . 'INTERVAL INTO IO_AFTER_GTIDS IO_BEFORE_GTIDS IS ITERATE JOIN KEY KEYS KILL LEADING LEAVE LEFT LIKE LIMIT LINEAR '
        . 'LINES LOAD LOCALTIME LOCALTIMESTAMP LOCK LONG LONGBLOB LONGTEXT LOOP LOW_PRIORITY MASTER_BIND '
        . 'MASTER_SSL_VERIFY_SERVER_CERT MATCH MAXVALUE MEDIUMBLOB MEDIUMINT MEDIUMTEXT MIDDLEINT MINUTE_MICROSECOND '
        . 'MINUTE_SECOND MOD MODIFIES NATURAL NOT NO_WRITE_TO_BINLOG NULL NUMERIC ON OPTIMIZE OPTIMIZER_COSTS OPTION '
        . 'OPTIONALLY OR ORDER OUT OUTER OUTFILE PARTITION PRECISION PRIMARY PROCEDURE PURGE RANGE READ READS READ_WRITE '
        . 'REAL REFERENCES REGEXP RELEASE RENAME REPEAT REPLACE REQUIRE RESIGNAL RESTRICT RETURN REVOKE RIGHT RLIKE SCHEMA '
        . 'SCHEMAS SECOND_MICROSECOND SELECT SENSITIVE SEPARATOR SET SHOW SIGNAL SMALLINT SPATIAL SPECIFIC SQL SQLEXCEPTION '
        . 'SQLSTATE SQLWARNING SQL_BIG_RESULT SQL_CALC_FOUND_ROWS SQL_SMALL_RESULT SSL STARTING STORED STRAIGHT_JOIN TABLE '
        . 'TERMINATED THEN TINYBLOB TINYINT TINYTEXT TO TRAILING TRIGGER TRUE UNDO UNION UNIQUE UNLOCK UNSIGNED UPDATE '
        . 'USAGE USE USING UTC_DATE UTC_TIME UTC_TIMESTAMP VALUES VARBINARY VARCHAR VARCHARACTER VARYING VIRTUAL WHEN '
        . 'WHERE WHILE WITH WRITE XOR YEAR_MONTH ZEROFILL';

    private static $set = null;

    private static function set() {
        if(self::$set === null) {
            self::$set = array_fill_keys(explode(' ', trim(self::RESERVED57)), true);
        }
        return self::$set;
    }

        // 字段名是否为 MySQL 5.7 保留字（大小写不敏感）
    public static function isReserved($name) {
        $s = self::set();
        return isset($s[strtoupper(trim($name))]);
    }

        // 生成可安全写入 SQL 的列名：保留字加反引号，普通名原样返回
    public static function quote($name) {
        $name = trim($name);
        if($name === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $name)) return '';
        return self::isReserved($name) ? '`' . $name . '`' : $name;
    }

        // 给定表的字段列表，返回其中必须加反引号的字段名
    public static function reservedIn($columns) {
        $out = array();
        foreach($columns as $c) {
            if(self::isReserved($c)) $out[] = $c;
        }
        return $out;
    }

        // 把一组列名拼成 SQL 列名串，保留字自动转义
    public static function quoteList($columns) {
        $out = array();
        foreach($columns as $c) {
            $q = self::quote($c);
            if($q !== '') $out[] = $q;
        }
        return implode(', ', $out);
    }
}
