<?php
namespace MiniMVC\Core\Database;

use PDO;
use PDOException;
use Exception;
use MiniMVC\Core\Support\Config;

class Database{
    private static $instance = null;
    private $connection;

    private function __construct(){


        // সরাসরি $_ENV এর বদলে আমাদের স্মার্ট Config ক্লাস ব্যবহার করছি
        $driver  = Config::get('database.connections.mysql.driver', 'mysql');
        $host    = Config::get('database.connections.mysql.host', 'localhost');
        $dbname  = Config::get('database.connections.mysql.database', 'learning');
        $user    = Config::get('database.connections.mysql.username', 'root');
        $pass    = Config::get('database.connections.mysql.password', '');
        $port    = Config::get('database.connections.mysql.port', '3306');
        $charset = Config::get('database.connections.mysql.charset', 'utf8mb4');

        
        try{
            $dsn = "$driver:host=$host;dbname=$dbname;port=$port;charset=$charset";
            $options = [
                \PDO::ATTR_ERRMODE              => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE   => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES     => false,
            ];

            $this->connection = new PDO($dsn, $user, $pass, $options);

        }catch(PDOException $e){
            throw new Exception("Database Connection Error: " . $e->getMessage());
        }
    }

    public static function getInstance(){
        if( !self::$instance ){
            self::$instance = new self();
        }

        return self::$instance->connection;
    }


    private function __clone(){}
    public function __wakeup(){
        throw new Exception("Cannot unserialize a singleton.");
    }

}