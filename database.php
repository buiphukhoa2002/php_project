<?php

use MongoDB\Client;
use MongoDB\BSON\ObjectId;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/');
$dotenv->load();

$client = new Client($_ENV['MONGO_URI']);
$db = $client->selectDatabase($_ENV['MONGO_DB'] ?: 'test');
