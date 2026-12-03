<?php

/*
|--------------------------------------------------------------------------
| ডাটাবেস কনফিগারেশন (Database Configuration)
|--------------------------------------------------------------------------
| এখানে আমরা আমাদের ডাটাবেসের সব সেটিংস একটি অ্যারের ভেতরে গুছিয়ে রাখব।
| এটি সরাসরি .env ফাইল থেকে ডাটা পড়বে। 
*/

return [
    
    // ডিফল্ট ডাটাবেস কানেকশন (বর্তমানে mysql)
    'default' => $_ENV['DB_CONNECTION'] ?? 'mysql',

    // বিভিন্ন ডাটাবেসের কনফিগারেশন
    'connections' => [

        'mysql' => [
            'driver'   => 'mysql',
            'host'     => $_ENV['DB_HOST'] ?? 'localhost', // .env এর সাথে মিলানো
            'port'     => $_ENV['DB_PORT'] ?? '3306',
            'database' => $_ENV['DB_NAME'] ?? 'learning',   // .env এর সাথে মিলানো
            'username' => $_ENV['DB_USER'] ?? 'root',       // .env এর সাথে মিলানো
            'password' => $_ENV['DB_PASS'] ?? '',           // .env এর সাথে মিলানো
            'charset'  => $_ENV['DB_CHARSET'] ?? 'utf8mb4', // .env এর সাথে মিলানো
        ],

        // ভবিষ্যতে চাইলে এখানে sqlite বা PostgreSQL এর সেটিংও রাখা যাবে!
        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => BASE_PATH . '/database/database.sqlite',
        ],

    ]
];