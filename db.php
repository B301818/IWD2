<?php
// ------------------------------------------------------------
// db.php  —  PDO database connection
// ------------------------------------------------------------

$DATABASE_HOST = 'localhost';
$DATABASE_USER = 's2095264';
$DATABASE_PASS = 'Qk3UxizAsaJO8ld_w6xrb1xdG2HRXoQpR$';
$DATABASE_NAME = 's2095264_protein_pipeline_json';

try {
    $con = new PDO(
        "mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=$DATABASE_NAME;charset=utf8",
        $DATABASE_USER,
        $DATABASE_PASS
    );
    $con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    exit('Database connection failed: ' . $e->getMessage());
}
?>
