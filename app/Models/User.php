<?php 
namespace App\Models;

use MiniMVC\Core\Model;

class User extends Model{
    protected $table = 'users';
    protected $fillable = ['name', 'email', 'password'];
}