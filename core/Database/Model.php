<?php 
namespace MiniMVC\Core\Database;

use PDO;
use PDOException;

class Model{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $attributes = [];
    protected $fillable = [];
    protected $exists = false;

    public function __construct(){
        $this->db = Database::getInstance();
    }

    /**
     * ম্যাজিক মেথড: যখন নতুন প্রপার্টি সেট করা হবে ($model->title = 'X')
     */
    public function __set($key, $value) {
        $this->attributes[$key] = $value;
    }

    /**
     * ম্যাজিক মেথড: যখন প্রপার্টি পড়তে চাওয়া হবে (echo $model->title)
     */
    public function __get($key) {
        return $this->attributes[$key] ?? null;
    }


    /**
     * লারাভেলের মতো Active Record সেভ করা
     */
    public function save() {
        // যদি ডাটা না থাকে, তবে সেভ করার দরকার নেই
        if (empty($this->attributes)) {
            return false;
        }

        if($this->exists){
            $setParams = []; 
            foreach($this->attributes as $key => $value){
                if($this->primaryKey !== $key ){
                    $setParams[] = "{$key} = :{$key}";
                }
            }
            $fields = implode(', ', $setParams);
            $sql = "UPDATE {$this->table} SET {$fields} WHERE {$this->primaryKey} = :id";

            try{
                $stmt = $this->db->prepare($sql);
                return $stmt->execute($this->attributes);

            }catch(PDOException $e){
                return false;
            }

        }else{

            // ==========================================
            // INSERT লজিক (কারণ এটি একদম নতুন ডাটা)
            // ==========================================
            $columns = implode(', ', array_keys($this->attributes));
            $placeholders = ':' . implode(', :', array_keys($this->attributes));

            $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";

            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute($this->attributes);

                $this->attributes[$this->primaryKey] = $this->db->lastInsertId();
                $this->exists = true; 
                
                return true;
            } catch (PDOException $e) {
                return false;
            }
        }
    }


    /**
     * ডাটাবেসের সব ডাটা অবজেক্ট আকারে নিয়ে আসা (Collection Hydration)
     */
    public function all() {
        $stmt = $this->db->query("SELECT * FROM {$this->table}");
        $results = $stmt->fetchAll();
        
        $objects = [];
        foreach ($results as $row) {
            $obj = new static();
            $obj->attributes = $row;
            $obj->exists = true;
            $objects[] = $obj; 
        }
        
        return $objects;
    }

    public function get() {
        return $this->all();
    }


    public function find(int $id): null|static
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if( $data ){
            $obj = new static();
            $obj->attributes = $data;
            $obj->exists = true;
            return $obj;
        }

        return null;
    }

    /**
     * ৩. নতুন ডেটা ইনসার্ট করা (Create)
     * ডাইনামিক ফিল্ড এবং ভ্যালু জেনারেট করা হয়েছে
     */
    public function create(array $data) {
        // ধাপ ১: গার্ড (Guard)
        $cleanData = [];
        foreach ( $data as $key => $value ) {
            if (in_array($key, $this->fillable)) {
                $cleanData[$key] = $value;
            }
        }

        if( empty($cleanData) ){
            return false;
        }

         // ধাপ ২: দ্য ম্যাজিক লুপ (The Magic Loop) - এখানে আমরা ডাইনামিক ফিল্ড এবং ভ্যালু জেনারেট করছি
        $columns = implode(', ', array_keys($cleanData));
        $placeholders = ':' . implode(', :', array_keys($cleanData));

        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($cleanData);

        // ইনসার্ট হওয়া নতুন ডেটার আইডি রিটার্ন করবে
        return $this->db->lastInsertId(); 
    }

    /**
     * সিকিউর মাস আপডেট (Mass Assignment Protection)
     */
    public function update(array $data) {
        if (!$this->exists) {
            return false;
        }

        // $fillable দিয়ে হ্যাকিং প্রটেকশন
        foreach ($data as $key => $value) {
            if (in_array($key, $this->fillable)) {
                $this->$key = $value; 
            }
        }
        
        return $this->save(); // এখন এটি সঠিকভাবে UPDATE লজিক ট্রিগার করবে
    }


    public function delete( )
    {
        if( !$this->exists || !isset($this->attributes[$this->primaryKey])  ){
            return false; 
        }

        $id = $this->attributes[$this->primaryKey];
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";

        try{
            $stmt = $this->db->prepare( $sql );
            $result = $stmt->execute(['id' => $id]);

            if($result){
                $this->attributes = [];
                $this->exists = false;
            }

            return $result;

        }catch(PDOException $e){
            return false;

        }


    }



}