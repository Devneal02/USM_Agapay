<?php

$host = getenv('DB_HOST') ?: 'sqlserver';
$port = getenv('DB_PORT') ?: '1433';
$database = getenv('DB_DATABASE') ?: 'USM_Agapay';
$username = getenv('DB_USERNAME') ?: 'sa';
$password = getenv('DB_PASSWORD') ?: getenv('MSSQL_SA_PASSWORD');
$encrypt = getenv('DB_ENCRYPT') ?: 'yes';
$trustServerCertificate = getenv('DB_TRUST_SERVER_CERTIFICATE') ?: 'true';

if (! extension_loaded('pdo_sqlsrv')) {
    fwrite(STDERR, "The pdo_sqlsrv extension is not loaded.\n");
    exit(1);
}

if (! preg_match('/\A[A-Za-z0-9_]+\z/', $database)) {
    fwrite(STDERR, "Unsafe database name [{$database}]. Use letters, numbers, and underscores only.\n");
    exit(1);
}

$dsn = "sqlsrv:Server={$host},{$port};Database=master;Encrypt={$encrypt};TrustServerCertificate={$trustServerCertificate}";
$pdo = null;
$lastError = null;

for ($attempt = 1; $attempt <= 60; $attempt++) {
    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        break;
    } catch (Throwable $exception) {
        $lastError = $exception;
        fwrite(STDOUT, "Waiting for SQL Server ({$attempt}/60)...\n");
        sleep(2);
    }
}

if (! $pdo) {
    fwrite(STDERR, "Could not connect to SQL Server: {$lastError?->getMessage()}\n");
    exit(1);
}

$statement = $pdo->prepare('SELECT DB_ID(?)');
$statement->execute([$database]);
$databaseId = $statement->fetchColumn();

if ($databaseId) {
    fwrite(STDOUT, "Database [{$database}] already exists.\n");
    exit(0);
}

$escapedDatabase = str_replace(']', ']]', $database);
$pdo->exec("CREATE DATABASE [{$escapedDatabase}]");

fwrite(STDOUT, "Database [{$database}] created.\n");
