<?php
$host = '211.46.52.154';
$port = '15432';
$dbname = 'postgres';
$user = 'team4';
$password = 'Gkrtod1@';

$conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password";
$db = pg_connect($conn_string);

if (!$db) {
    die("PostgreSQL 접속 실패: " . pg_last_error());
}
?>