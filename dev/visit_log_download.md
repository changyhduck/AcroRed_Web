# 訪問紀錄 CSV 匯出規格

管理頁提供 CSV 下載。匯出端點為 `visit_log_download.php`，每次請求都驗證管理者身分。

- GET 不帶參數時回傳包含 `downloadUrl` 的 JSON。
- GET 帶 `download=1` 時送出帶 UTF-8 BOM 的 CSV 附件。CSV 直接從 SQLite 或逐行 JSON 檔案串流輸出，並依紀錄寫入順序排列。空紀錄仍保留表頭。

CSV 包含四欄，依序為訪問時間、IP 位址、網域名稱、訪問網頁標題。

PHP 5.2.17 使用登入表單所建立的工作階段，僅從 JSON Lines 逐筆匯出。PHP 8.5 保留 SQLite、JSON Lines 及先前的管理驗證方式。
