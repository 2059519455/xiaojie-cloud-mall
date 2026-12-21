<?php

namespace lib;



class PdoHelper

{

	private $sqlPrefix = "pre_";

	private $db;

	private $fetchStyle = \PDO::FETCH_ASSOC;

	private $prefix;

	private $errorInfo;

	
	public $queryCount = 0;

	
	public $connReused = null;
	
	public $newPdoMs = null;
	
	public $probeMs = null;
	
	public $connId = 0;
	
	public $connectTries = 0;
	
	public $dbHostUsed = '';
	
	public $dnsCached = false;
	
	public $connVia = '';
	
	public $sockPath = '';



	

	
	private static function resolveDbHost($host, &$fromCache)
	{
		$fromCache = false;
		$isIp   = (bool)preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $host);
		$isLocal = in_array(strtolower($host), array('localhost', '127.0.0.1', '::1'), true);
		
		if($isIp || $isLocal) return $host;

		$ttl = 3600;
		if(defined('DB_DNS_CACHE_TTL')) $ttl = (int)DB_DNS_CACHE_TTL;
		if($ttl < 0) return $host;   

		$ip = '';
		try {
			$dir = defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : sys_get_temp_dir() . '/';
			if(!is_dir($dir)) @mkdir($dir, 0755, true);
			$f = $dir . 'dbdns_' . md5($host) . '.txt';
			if(is_file($f)) {
				$raw = (string)@file_get_contents($f);
				$p   = explode('|', $raw);
				if(count($p) === 2 && preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $p[0]) && (time() - intval($p[1])) < $ttl) {
					$ip = $p[0];
					$fromCache = true;
				}
			}
			if($ip === '') {
				$t0 = microtime(true);
				$r = @gethostbyname($host);
				self::$dnsMs = round((microtime(true) - $t0) * 1000, 1);
				if($r && $r !== $host && preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $r)) {
					$ip = $r;
					@file_put_contents($f, $ip . '|' . time());
				}
			}
		} catch(\Exception $e) {}
		return ($ip !== '') ? $ip : $host;
	}

	
	public static $dnsMs = null;

	
	private static function findMysqlSocket()
	{
		$dir = defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : sys_get_temp_dir() . '/';
		$cacheFile = $dir . 'dbsock.txt';

		
		try {
			if(is_file($cacheFile)) {
				$p = trim((string)@file_get_contents($cacheFile));
				if($p !== '' && @file_exists($p)) return $p;
			}
		} catch(\Exception $e) {}

		
		$cands = array();
		foreach(array('mysqli.default_socket', 'pdo_mysql.default_socket', 'mysql.default_socket') as $k) {
			$v = @ini_get($k);
			if(is_string($v) && $v !== '') $cands[] = $v;
		}

		
		$cands = array_merge($cands, array(
			'/tmp/mysql.sock',
			'/www/server/mysql/mysql.sock',
			'/www/server/data/mysql.sock',
			'/var/run/mysqld/mysqld.sock',
			'/run/mysqld/mysqld.sock',
			'/var/lib/mysql/mysql.sock',
			'/var/run/mysql/mysql.sock',
			'/data/mysql/mysql.sock',
			'/usr/local/mysql/data/mysql.sock',
			'/usr/local/mysql/tmp/mysql.sock',
			'/opt/mysql/mysql.sock',
			'/tmp/mysqld.sock',
		));

		$found = '';
		foreach($cands as $p) {
			if($p === '' ) continue;
			
			if(@file_exists($p)) { $found = $p; break; }
		}

		if($found !== '') {
			try {
				if(!is_dir($dir)) @mkdir($dir, 0755, true);
				@file_put_contents($cacheFile, $found);
			} catch(\Exception $e) {}
		}
		return $found;
	}

	function __construct($dbconfig)
	{
		$this->prefix = $dbconfig['dbqz'].'_';

		

		
		$__persist = true;
		if(defined('DB_PERSISTENT'))       $__persist = (bool)DB_PERSISTENT;
		if(isset($dbconfig['persistent'])) $__persist = (bool)$dbconfig['persistent'];

		
		$__timeout = 3;
		if(defined('DB_CONNECT_TIMEOUT'))        $__timeout = (int)DB_CONNECT_TIMEOUT;
		if(isset($dbconfig['connect_timeout']))   $__timeout = (int)$dbconfig['connect_timeout'];
		if($__timeout < 1) $__timeout = 1;

		
		$__tries = 3;
		if(defined('DB_CONNECT_TRIES'))          $__tries = (int)DB_CONNECT_TRIES;
		if(isset($dbconfig['connect_tries']))     $__tries = (int)$dbconfig['connect_tries'];
		if($__tries < 1) $__tries = 1;

		
		$__fromCache = false;
		$__host = self::resolveDbHost($dbconfig['host'], $__fromCache);
		$this->dbHostUsed = $__host;
		$this->dnsCached  = $__fromCache;

		$__user = $dbconfig['user'];
		$__pwd  = $dbconfig['pwd'];

		
		$__mkDsn = function($host) use ($dbconfig) {
			return "mysql:host=" . $host
			     . ";dbname=" . $dbconfig['dbname']
			     . ";port=" . $dbconfig['port']
			     . ";charset=utf8mb4";
		};

		$__opts = array(\PDO::ATTR_TIMEOUT => $__timeout);
		if($__persist) $__opts[\PDO::ATTR_PERSISTENT] = true;

		
		$__t1 = microtime(true);
		$this->connectTries = 0;
		$this->connVia = 'tcp';
		$__lastErr = '';
		$__pdo = null;

		
		$__isLocalHost = in_array(strtolower($__host), array('localhost', '127.0.0.1', '::1'), true);
		$__noSocket = false;
		if(defined('DB_NO_SOCKET'))           $__noSocket = (bool)DB_NO_SOCKET;
		if(isset($dbconfig['no_socket']))     $__noSocket = (bool)$dbconfig['no_socket'];

		
		try {

		if($__isLocalHost && !$__noSocket) {
			$__sock = self::findMysqlSocket();
			if($__sock !== '') {
				$this->sockPath = $__sock;
				$__sockDsn = "mysql:unix_socket=" . $__sock . ";dbname=" . $dbconfig['dbname'] . ";charset=utf8mb4";
				$this->connectTries = 1;
				try {
					$__pso = new \PDO($__sockDsn, $__user, $__pwd, $__opts);
					if($__pso->query('SELECT 1')) {
						$__pdo = $__pso;
						$this->connVia = 'socket';      
					}
				} catch(\Exception $e) {
					$__lastErr = $e->getMessage();
					$__pdo = null;
					
					try {
						$__cf = (defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : sys_get_temp_dir() . '/') . 'dbsock.txt';
						if(is_file($__cf)) @unlink($__cf);
					} catch(\Exception $e2) {}
				}
			}
		}

		
		if($__pdo === null) {
			for($__i = 1; $__i <= $__tries; $__i++) {
				$this->connectTries = $__i;
				try {
					$__pdo = new \PDO($__mkDsn($__host), $__user, $__pwd, $__opts);
					
					if($__pdo->query('SELECT 1')) break;
					$__pdo = null;                       
					$__lastErr = '连接已失效';
				} catch(\Exception $e) {
					$__lastErr = $e->getMessage();
					$__pdo = null;
				}
				
				if($__i === $__tries && $__pdo === null) {
					$__alt = (strtolower($__host) === 'localhost') ? '127.0.0.1'
					       : ((strtolower($__host) === '127.0.0.1') ? 'localhost' : '');
					if($__alt !== '') {
						$this->connectTries = $__i + 1;
						try {
							$__pdo = new \PDO($__mkDsn($__alt), $__user, $__pwd, $__opts);
							if(!$__pdo->query('SELECT 1')) $__pdo = null;
							else { $__host = $__alt; $this->dbHostUsed = $__alt; }
						} catch(\Exception $e) { $__pdo = null; }
					}
				}
				if($__pdo === null && $__i < $__tries) usleep(50000); 
			}
		}

		} catch(\Throwable $__ex) {
			
			$__pdo = null;
			$this->connVia = 'tcp';
			try {
				$__pdo = new \PDO($__mkDsn($dbconfig['host']), $__user, $__pwd,
					array(\PDO::ATTR_TIMEOUT => $__timeout));
			} catch(\Throwable $__ex2) {
				$__lastErr = $__ex2->getMessage();
			}
		}

		if($__pdo === null) {
			throw new \Exception('链接数据库失败（已重试 ' . $this->connectTries . ' 次）:' . $__lastErr);
		}

		$this->db = $__pdo;
		$__t2 = microtime(true);
		$this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);

		
		if($__persist) {
			try {
				if(method_exists($this->db, 'inTransaction') && $this->db->inTransaction()) {
					@$this->db->rollBack();
				}
			} catch(\Exception $e) {}
		}

		
		$this->connId = 0;
		try {
			$r = $this->db->query('SELECT CONNECTION_ID() AS cid');
			if($r) { $row = $r->fetch(\PDO::FETCH_ASSOC); if($row) $this->connId = intval($row['cid']); }
		} catch(\Exception $e) {}

		$__last = 0;
		try {
			$f = sys_get_temp_dir() . '/dbcid_' . getmypid() . '.tmp';
			if(is_file($f)) $__last = intval(@file_get_contents($f));
			@file_put_contents($f, (string)$this->connId);
		} catch(\Exception $e) {}
		
		$this->connReused = ($this->connId > 0 && $__last > 0 && $this->connId === $__last);

		
		$__wt = 28800;
		if(defined('DB_SESSION_WAIT_TIMEOUT')) $__wt = (int)DB_SESSION_WAIT_TIMEOUT;
		$this->db->exec("SET sql_mode='', time_zone='+8:00'"
			. ($__persist && $__wt > 0 ? ", wait_timeout=" . $__wt : ""));
		

		$__t3 = microtime(true);
		$this->newPdoMs = round(($__t2 - $__t1) * 1000, 1);
		$this->probeMs  = round(($__t3 - $__t2) * 1000, 1);
	}



	



	public function setFetchStyle($_style)

	{

		$this->fetchStyle = $_style;

	}



	

	private function dealPrefix($_sql){

		return str_replace($this->sqlPrefix,$this->prefix,$_sql);

	}



	private function _where($conditions){

		$result = array( "_where" => " ","_bindParams" => array());

		if(is_array($conditions) && !empty($conditions)){

			$fieldss = array(); $sql = null; $join = array();

			if(isset($conditions[0]) && $sql = $conditions[0]) unset($conditions[0]);

			foreach( $conditions as $key => $condition ){

				if(substr($key, 0, 1) != ":"){

					unset($conditions[$key]);

					$conditions[":".$key] = $condition;

				}

				$join[] = "`{$key}` = :{$key}";

			}

			if(!$sql) $sql = join(" AND ",$join);



			$result["_where"] = " WHERE ". $sql;

			$result["_bindParams"] = $conditions;

		}elseif(!empty($conditions)){

			$result["_where"] = " WHERE ". $conditions;

		}

		return $result;

	}



	private function _select($table, $fields = '*', $where = array(), $sort = null, $limit = null){

		$sort = !empty($sort) ? ' ORDER BY '.$sort : '';

		$fields = !empty($fields) ? $fields : '*';

		if(is_array($fields)){

			$fields = implode(',',$fields);

		}

		$conditions = $this->_where($where);



		$sql = ' FROM pre_'.$table.$conditions["_where"];

		if(is_array($limit)){

			$limit = ' LIMIT '.$limit[0].','.$limit[1];			

		}elseif(!empty($limit)){

			$limit = ' LIMIT '.$limit;

		}else{

			$limit = '';

		}

		return array('sql'=>'SELECT '. $fields . $sql . $sort . $limit, 'bind'=>$conditions["_bindParams"]);

	}



	

	public function find($table, $fields = '*', $where = array(), $sort = null, $limit = null){

		$sql_arr = $this->_select($table, $fields, $where, $sort, $limit);

		return $this->getRow($sql_arr['sql'], $sql_arr['bind']);

	}



	

	public function findAll($table, $fields = '*', $where = array(), $sort = null, $limit = null){

		$sql_arr = $this->_select($table, $fields, $where, $sort, $limit);

		return $this->getAll($sql_arr['sql'], $sql_arr['bind']);

	}



	

	public function findColumn($table, $fields, $where = array(), $sort = null){

		$sql_arr = $this->_select($table, $fields, $where, $sort, 1);

		return $this->getColumn($sql_arr['sql'], $sql_arr['bind']);

	}



	

	public function insert($table, $data){

		$values = array();

		foreach ($data as $k=>$v){

			$keys[] = "`{$k}`";

			$values[":".$k] = $v;

			$marks[] = ":".$k;

		}

		$rowCount = $this->exec("INSERT INTO pre_".$table." (".implode(', ', $keys).") VALUES (".implode(', ', $marks).")", $values);

		if($rowCount){

			return $this->lastInsertId();

		}else{

			return false;

		}

	}



	

	public function update($table, $data, $where){

		if(is_array($data) && !empty($data)){

			$values = array();

			foreach ($data as $k=>$v){

				$values[":M_UPDATE_".$k] = $v;

				$setstr[] = "`{$k}` = ".":M_UPDATE_".$k;

			}

			$update = implode(', ', $setstr);

		}elseif(!empty($data)){

			$update = $data;

		}else{

			return false;

		}

		$conditions = $this->_where($where);

		$rowCount = $this->exec("UPDATE pre_".$table." SET ".$update.$conditions["_where"], $conditions["_bindParams"] + $values);

		return $rowCount;

	}



	

	public function delete($table, $where){

		$conditions = $this->_where($where);

		$rowCount = $this->exec("DELETE FROM pre_".$table.$conditions["_where"], $conditions["_bindParams"]);

		return $rowCount;

	}



	

	public function count($table, $where){

		$conditions = $this->_where($where);

		$count = $this->getColumn("SELECT COUNT(*) FROM pre_".$table.$conditions["_where"], $conditions["_bindParams"]);

		return $count;

	}





	

		public function exec($_sql, $_array = null)

	{

		$_sql = $this->dealPrefix($_sql);

		if (is_array($_array)) {

			$stmt = $this->db->prepare($_sql);

			if($stmt) {

				$result = $stmt->execute($_array);

				if($result!==false){

					return $result;

				}else{

					$this->errorInfo = $stmt->errorInfo();

					return false;

				}

			}else{

				$this->errorInfo = $this->db->errorInfo();

				return false;

			}

		} else {

			$result = $this->db->exec($_sql);

			if($result!==false){

				return $result;

			}else{

				$this->errorInfo = $this->db->errorInfo();

				return false;

			}

		}

	}



	

		public function query($_sql, $_array = null)

	{

		$_sql = $this->dealPrefix($_sql);

		if (is_array($_array)) {

			$stmt = $this->db->prepare($_sql);

			if($stmt) {

				if($stmt->execute($_array)){

					return $stmt;

				}else{

					$this->errorInfo = $stmt->errorInfo();

					return false;

				}

			}else{

				$this->errorInfo = $this->db->errorInfo();

				return false;

			}

		} else {

			if($stmt = $this->db->query($_sql)){

				return $stmt;

			}else{

				$this->errorInfo = $this->db->errorInfo();

				return false;

			}

		}

	}



	

	public function getRow($_sql, $_array = null)

	{

		$stmt = $this->query($_sql, $_array);

		if($stmt) {

			return $stmt->fetch($this->fetchStyle);

		}else{

			return false;

		}

	}



	

	public function getAll($_sql, $_array = null)

	{

		$stmt = $this->query($_sql, $_array);

		if($stmt) {

			return $stmt->fetchAll($this->fetchStyle);

		}else{

			return false;

		}

	}



	

	public function getCount($_sql, $_array = null)

	{

		$stmt = $this->query($_sql, $_array);

		if($stmt) {

			return $stmt->rowCount();

		}else{

			return false;

		}

	}



	

	public function getColumn($_sql, $_array = null)

	{

		$stmt = $this->query($_sql, $_array);

		if($stmt) {

			return $stmt->fetchColumn();

		}else{

			return false;

		}

	}



	

	public function lastInsertId()

	{

		return $this->db->lastInsertId();

	}



	

	public function error()

	{

		$error = $this->errorInfo;

		if($error){

			return '['.$error[1].']'.$error[2];

		}else{

			return null;

		}

	}



	

	public function beginTransaction()

	{

		return $this->db->beginTransaction();

	}



	

	public function commit()

	{

		return $this->db->commit();

	}



	

	public function rollBack()

	{

		return $this->db->rollBack();

	}



	function __get($name)

	{

		return $this->$name;

	}



	function __destruct()

	{

		$this->db = null;

	}





}