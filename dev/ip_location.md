# IP 地理位置查詢

`ip_location.php` 和 `ipl.php` 都接受 GET 參數 `ip`，共用 `app/ip-location.php`。成功時回傳 JSON 欄位 success、ip、country、city、region。失敗時 success 為 false，提供 error 訊息。缺少區域時沿用城市，缺少城市時顯示「未知」。

- 先檢查 IPv4、IPv6 格式。無效輸入不發出查詢。內網、回送、文件範例和保留位址直接回傳「本地網路」。
- 僅主動查詢公開 IP 時才將地址傳送至 [IP2Location.io](https://www.ip2location.io/ip2location-documentation)。不會自動上傳訪問紀錄。若有 `IP2LOCATION_API_KEY`，以 Authorization 標頭帶入。未設定時使用官方免金鑰服務，額度為每天 1,000 次，額度由出口 IP 共用，超額或上游異常時回報暫時無法使用。
- PHP 5.2.17 需要 Filter、JSON、支援 HTTPS 的 cURL、有效 CA 與可連外的網路。PHP 8.5 可在沒有 cURL 時使用支援 TLS 的 HTTPS stream。兩者都驗證伺服器憑證和主機名，且不追蹤重新導向。
- 本機測試可用 `?ip=127.0.0.1`、`?ip=::1` 和 `?ip=invalid`，確認不需外部服務。外部驗收使用官方範例 `?ip=8.8.8.8`，核對 JSON 欄位，不固定城市名稱。

## 訪問紀錄管理頁

從 `visit.html` 登入後，在 IP 位址旁顯示國家、地區、城市。非公開位址由伺服器判定為本地網路，不呼叫外部服務。公開位址按「查詢位置」查單筆，或按「查詢本頁位置」查詢目前表格內的公開 IP。查詢前顯示第三方服務提示，頁面載入時不自動送出。每次最多同時處理兩個不同 IP，重複位址共用結果。查詢失敗可重試。結果僅保留在目前頁面，不寫入訪問紀錄與 CSV。地理位置為網路出口估計值。
