<?php

    // Configuración de la base de datos en Neon.tech
    $host = getenv('DB_HOST') ?: 'ep-round-tree-a551uewg-pooler.us-east-2.aws.neon.tech';
    $database = getenv('DB_NAME') ?: 'Panaderia';
    $user = getenv('DB_USER') ?: 'AGV';
    $password = getenv('DB_PASSWORD') ?: 'TtfvlRibHh93';
    $port = getenv('DB_PORT') ?: 5432;

    // Configuración específica para Neon.tech (requiere SSL)
    $sslMode = 'require';

    try {
        // Crear la conexión PDO con SSL
        $dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=$sslMode";
        $conexion = new PDO($dsn, $user, $password);

         // Verificación de conexión
        $stmt = $conexion->query("SELECT current_database(), current_user");
        $connectionInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Conexión establecida con: " . print_r($connectionInfo, true));

    } catch (PDOException $e) {
        $errorMsg = "Error de conexión a Neon.tech: \n";
        $errorMsg .= "Mensaje: " . $e->getMessage() . "\n";
        $errorMsg .= "Código: " . $e->getCode() . "\n";
        $errorMsg .= "DSN intentado: $dsn\n";
        
        error_log($errorMsg);
        die("Lo sentimos, estamos experimentando problemas técnicos con la base de datos. Por favor intente más tarde.");
        echo($errorMsg);
    }
?>