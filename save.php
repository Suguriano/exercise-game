<?php
/**
 * 配合《操練》RPG遊戲的後端同步 API
 * 此檔案負責接收來自 index.html 的 POST 請求，並安全地覆蓋寫入 data.txt 
 */

// 允許同源跨域標頭 (視主機環境需要)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// 處理預檢 (Preflight) 請求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 讀取前端 POST 傳送過來的 JSON 字串
    $raw_input = file_get_contents('php://input');
    
    // 安全性驗證：確認是否為合法的 JSON 格式
    $decoded_data = json_decode($raw_input, true);
    
    if ($decoded_data !== null && is_array($decoded_data)) {
        // 使用排版縮排 & Unicode 保留中文字元，確保 data.txt 擁有極高可讀性
        $formatted_json = json_encode($decoded_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        // 寫入根目錄的 data.txt (使用 LOCK_EX 排他鎖，防止多玩家同時寫入造成資料毀損)
        $write_status = file_put_contents('data.txt', $formatted_json, LOCK_EX);
        
        if ($write_status !== false) {
            http_response_code(200);
            echo json_encode([
                "status" => "success", 
                "message" => "眾聖徒生命數據已無縫同步覆蓋寫入 data.txt！"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            http_response_code(500);
            echo json_encode([
                "status" => "error", 
                "message" => "硬碟寫入失敗，請檢查 data.txt 檔案寫入權限 (chmod 666 或 777)。"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } else {
        http_response_code(400);
        echo json_encode([
            "status" => "error", 
            "message" => "無效的生命數據 JSON 結構。"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} else {
    http_response_code(405);
    echo json_encode([
        "status" => "error", 
        "message" => "僅接受 POST 數據同步請求。"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>