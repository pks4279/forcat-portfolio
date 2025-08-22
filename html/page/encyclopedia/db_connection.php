<?php
// page/encyclopedia/db_connection.php

require_once __DIR__ . '/../../vendor/autoload.php';

use MongoDB\Client;
use MongoDB\Driver\Exception\Exception as MongoDBException;

/**
 * MongoDB 클라이언트 인스턴스를 반환합니다.
 * 연결 실패 시 오류 메시지를 출력하고 스크립트를 중단합니다.
 * @return MongoDB\Client
 */
function getMongoClient() {

    $mongoUri = "mongodb+srv://Forcat-chl:4J4MBGpOgPNcoU48@forcat.1hnapct.mongodb.net/?retryWrites=true&w=majority&appName=Forcat";

    try {
        $client = new Client($mongoUri);
        // 연결 테스트: 서버 정보 가져오기 (실제 연결 확인)
        $client->admin->command(['ping' => 1]);
        return $client;
    } catch (MongoDBException $e) {
        // MongoDB 연결 실패 시 자세한 오류 메시지 출력
        die("MongoDB 연결 실패: " . htmlspecialchars($e->getMessage()) . "<br>" .
            "MongoDB 서버가 실행 중인지, URI가 올바른지 확인하세요 (예: mongodb://localhost:27017)." . "<br>" .
            "PHP 오류 로그도 확인해 보세요.");
    }
}
?>
