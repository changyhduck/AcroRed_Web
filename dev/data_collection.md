# 訪問紀錄收集規格

公開頁面載入後，由共用腳本對 `data_collection.php` 發出 GET 請求，並以 `title` 參數傳入頁面標題。成功回應的正文為空。

每個請求將時間、呼叫端 IP、反查網域及頁面標題寫入一筆紀錄（SQLite 或逐行 JSON）。時間採用 `Asia/Taipei`。網域無法取得時留空。資料存放於網站目錄外的 `ACRORED_DATA_DIR`，或文件根目錄旁預先建立的 `private/`（舊站若有 `acrored-private/` 則優先沿用）。詳見 [儲存選擇](VISIT_SETUP.md)。

訪問紀錄目前維持四欄。地理位置由獨立的 IP 查詢端點提供。是否在收集流程加入地理位置，須先確認保留政策和第三方查詢需求。

PHP 5.2.17 透過相容程式寫入 JSON Lines，PHP 8.5 可讀寫相同紀錄或沿用 SQLite。

管理入口為 [visit.php](visit.php)。舊 JSON 的私有備份可透過匯入指令保留，詳見 [部署與資料遷移](DEVELOPMENT.md#部署與資料遷移)。
