# 訪問紀錄管理部署指南

## 與 index.html 同目錄的 log/（PHP 5.2.17 或 8.5，無 SQL）

預設以 index.html、visit.php 所在的網站目錄為基準，使用 `log/`，不依賴網頁伺服器的 DOCUMENT_ROOT、工作目錄或上一層資料夾。例：index.html 位於 httpdoc/ 時，紀錄位於 httpdoc/log/visits.php。只需授予 PHP 對 log/ 的讀寫權限。使用 HTTPS、PHP 的 JSON、Filter、Hash（SHA-256）、Session 和檔案鎖。主機商須提供可用的 Session 儲存空間。若要開放所有來源登入，不設定 ACRORED_ADMIN_IPS。請勿同時設定環境變數管理帳密。

### 首次安裝

1. 備份網站。如果遠端已有 log/，先停止寫入與公開下載，另行保管舊資料。舊 JSON、SQLite、JSONL 不能直接改名為 visits.php。請先處理既有資料，勿直接覆蓋。
2. 在本機專案根目錄執行 `php dev/scripts/publish.php`。透過 SFTP 二進位模式，將 `release/public_html/` 的內容合併至遠端 index.html 所在目錄，包含 app/。不要上傳工具、暫存目錄、舊設定或整個儲存庫。
3. 在本機 PowerShell 以 PHP 8.4 以上執行下列命令。登入密碼須為 12 至 72 個 UTF-8 位元組。此步驟只建立首次上傳用的 log/，不在正式站執行。產生的 config.php 含雜湊，仍要保密。重複初始化同一路徑會拒絕覆寫。

```powershell
$dest = Join-Path $env:LOCALAPPDATA 'AcroRed/hosted-no-htaccess'
New-Item -ItemType Directory -Force -Path $dest | Out-Null
$cred = Get-Credential -UserName 'admin' -Message '建立租用主機的管理帳密'
if ($cred) {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    $cred.GetNetworkCredential().Password | php dev/scripts/init-visit.php $cred.UserName --public-log $dest
    Remove-Variable cred
    if ($LASTEXITCODE -ne 0) { throw '初始化失敗，請勿上傳' }
    Join-Path $dest 'log'
}
```

4. 在遠端 index.html 旁建立普通資料夾 `log`，上傳 `log/index.html` 與 `log/config.php`。不需要任何隱藏檔案或目錄，也不必使用 .htaccess。使用二進位傳輸，保留主機的 PHP Session 設定，讓 PHP 能讀寫 log/。若已有有效的 config.php 請保留原檔。
5. 以 HTTPS 開啟 visit.html，登入後瀏覽首頁並重新整理管理頁。程式會自動建立 log/visits.php。確認直接請求 log/config.php 與 log/visits.php 回傳 403 或 404。若伺服器會提供 PHP 原始碼下載，立即停用並請主機商修正。不要在 log/ 內放置設定或紀錄的備份副本。

### 運作與更新

四個入口由 app/visit-mode.php 共用模式判斷。未指定 ACRORED_DATA_DIR 就使用 log/，即使目錄不存在也不回退。存在 log/ 時優先使用它，缺設定時停止服務，不改讀其他資料。config.php 和 visits.php 第一行會終止直接 PHP 請求，後續資料以檔案方式讀取，不作為 PHP 程式載入。visits.php 自動建立，每行一筆 JSON，讀寫使用檔案鎖，清除只移除資料列。顯示最近 250 筆，匯出包含全部紀錄。IP 查詢另見 [IP 查詢說明](ip_location.md)。

日後只合併更新公開檔案，**排除遠端 log/，勿使用刪除遠端額外檔案的同步模式**。更新前備份 log/ 至受保護的離線位置。資料夾若放入本機發布目錄，發布工具會停止以免遺失資料。既有使用外部目錄的站台保留相容性，不需要在單目錄主機執行下方舊版設定。

PHP 5.2 已停止安全維護，應規劃升級。[PHP 官方版本狀態](https://www.php.net/eol.php)

---

## 以下僅供明確設定 ACRORED_DATA_DIR 且沒有 log/ 的舊站

舊站如需繼續使用原資料，請在更新前明確指定原本的絕對路徑。程式不再自動搜尋同層或上層私人目錄。

### 從既有發布版更新到 PHP 5.2.17 與 8.5 共用版

1. 先備份遠端網站與私人目錄。使用 SFTP 或主機商的加密檔案管理介面，將 `release/public_html/` 內的檔案合併到網站根目錄。務必一併上傳 `app/` 下的 PHP 檔案。網站文件根目錄不得指向 release 或其上一層。
2. **這次也需要更新私人設定。** 使用相同帳密產生的雙版本 `release/private/visit-admin.json` 置於網站根目錄旁的 `private/`。只更新該檔，勿覆蓋 `visits.jsonl`、sessions 或其他既有資料。若遠端已更改帳密，請先確認要保留的帳號。僅有舊密碼雜湊時無法直接轉換，請在本機備份並移出舊設定，依下方第 3 步用原密碼或新密碼重新建立。
3. 開啟 HTTPS 網址 `/visit.html`，確認登入表單正常，瀏覽首頁後重新整理管理頁，核對新紀錄及 CSV，再登出。若顯示 503，依訊息檢查私有路徑、雙版本設定、PHP 擴充與 Session 權限。若回傳 500，請主機商檢查 PHP 錯誤紀錄，避免公開 phpinfo 或帳密。
4. PHP 5.2.17 只用 JSON Lines 和表單登入，需 JSON、Filter、Hash（SHA-256）、Session、檔案鎖及私有目錄讀寫。須允許 PHP 在 private 下建立 sessions 子目錄及設定工作階段路徑和 Cookie 選項。不得同時指定主機環境變數的管理帳密。PHP 8.5 仍支援原有登入方式與 SQLite。要交替使用兩版本，請沿用同一份 JSON Lines，若新版主機有 SQLite 擴充且尚無紀錄，先設定 `ACRORED_VISIT_STORE=file`。切換後請重新登入。
5. 訪問管理、收集、匯出、清除及 [IP 地理位置查詢](ip_location.md) 均支援 PHP 5.2.17。公開 IP 查詢需要可驗證 HTTPS 的 cURL。開發及發布工具仍使用現代 PHP。PHP 5.2 已於 2011 年停止安全更新，程式相容無法修補執行環境，請優先規劃移轉到受支援的 PHP。參閱 [PHP 官方版本狀態](https://www.php.net/eol.php)。

### 舊站使用外部目錄且沒有 SQL 時

不需要申請 MySQL。主機須能透過 HTTPS 執行 PHP（建議 8.4），支援 PHP 工作階段、檔案鎖定及網站根目錄外的私有檔案讀寫。只有靜態空間時無法使用管理功能。

1. 執行 `php dev/scripts/publish.php` 後，將 `release/public_html/` 的內容上傳到網站根目錄，例如 `/home/account/public_html`。切勿將整個 release 放入網站根目錄。
2. 在檔案管理員建立同層的 `/home/account/private`。在主機明確設定 `ACRORED_DATA_DIR` 指向該目錄。要改名時請先備份、暫停寫入，再將原目錄整個改名為 `private/`，同步更新已設定的路徑。若目標目錄已存在，請勿覆蓋。請確定其他網站也無法公開讀取它。若 PHP 與帳戶同一身分，目錄權限可設為 700，檔案為 600。若受 open_basedir 限制，請主機商提供允許讀寫的私有路徑。
3. 若本機 `release/private/visit-admin.json` 已備妥且含 `pbkdf2_sha256_600000`，直接進入第 4 步。否則先手動建立 release/private/，在本機專案根目錄開啟新的 PowerShell，確認可執行 PHP CLI，再執行以下指令。請為正式站設定獨立密碼，長度為 12 至 72 位元組。工具不會覆寫既有帳密。

```powershell
$private = (Resolve-Path 'release/private').Path
$env:ACRORED_DATA_DIR = $private
$env:ACRORED_VISIT_STORE = 'file'
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$cred = Get-Credential -UserName 'admin' -Message '建立正式站專用帳密'
if ($cred) {
    $cred.GetNetworkCredential().Password | php dev/scripts/init-visit.php $cred.UserName --credentials-only
}
Remove-Variable cred
Remove-Item Env:ACRORED_DATA_DIR, Env:ACRORED_VISIT_STORE
```

4. 從本機 `release/private/` **只取 visit-admin.json**，透過 SFTP 或主機商的 HTTPS 檔案管理員放入遠端私有目錄。檔案包含帳號與密碼雜湊，請勿放到公開目錄或 Git。PHP 8.5 已有環境變數 `ACRORED_ADMIN_USER` 和 `ACRORED_ADMIN_PASSWORD_HASH` 時優先使用它們。
5. 以 HTTPS 開啟網站的 `/visit.html`，使用剛建立的帳密登入。日後只更新 public_html，保留主機端 private，勿以空目錄同步或刪除遠端紀錄。

### 舊站儲存方式

- 預設 `ACRORED_VISIT_STORE=auto`。新站有 pdo_sqlite 時使用 visits.sqlite3，否則使用 visits.jsonl，每行一筆 JSON，以檔案鎖協調讀寫。若希望固定使用檔案，請在主機端對所有相關 PHP 路徑設定 `ACRORED_VISIT_STORE=file`。本機指令的設定只作用於本機。
- 自動模式會沿用既有格式。兩種檔案並存或只有 SQLite 檔卻缺少擴充時，請先確認原始資料和主機設定。切換模式不會轉換舊資料，請先備份。檔案模式會掃描紀錄，流量大時應評估 SQLite。
- 管理頁顯示最近 250 筆，CSV 可匯出全部。閒置 30 分鐘或登入滿 8 小時須重新登入，PHP 的工作階段回收設定可能使期限更短。

### 舊站 Apache 與 Nginx

兩者都須設定 HTTP 轉 HTTPS，確認 PHP 收到 HTTPS 狀態，並避免公開 PHP 原始碼。若由反向代理終止 TLS，請在受信任的伺服器端傳遞狀態。管理表單不依賴伺服器的 Basic 驗證。

選用的 `ACRORED_ADMIN_IPS` 以逗號分隔個別 IP，依 PHP 的 REMOTE_ADDR 比對。若要連靜態入口一起限制，可採以下設定。範例 IP 須換成管理電腦對主機呈現的實際來源 IP。

### Apache 2.4

在網站目錄設定中加入以下規則。租用主機使用 .htaccess 時須允許相應的 AuthConfig 覆寫。另在 app 目錄設定 `Require all denied` 保護內部程式。

```apache
<FilesMatch "^(visit[.]html|visit[.]php|visit_log_download[.]php|clear_logs[.]php)$">
    Require ip 192.0.2.10
</FilesMatch>
```

### Nginx

在 HTTPS server 區段加入 `location ^~ /app/ { return 404; }`。若需限制來源，請在 visit.html 與上述三個管理 PHP 路徑的既有處理區段加入 `allow 192.0.2.10;` 和 `deny all;`，保留 PHP-FPM 處理。自訂私有路徑或強制檔案模式時，所有相關 PHP 路徑含 data_collection.php 都要套用相同參數。

```nginx
fastcgi_param HTTPS $https if_not_empty;
fastcgi_param ACRORED_DATA_DIR /home/account/private;
fastcgi_param ACRORED_VISIT_STORE file;
```

## 上線驗收

1. 未登入直接開啟管理頁與 CSV 下載網址，確認無法讀取資料。啟用來源限制時從未授權位址確認拒絕存取。
2. 瀏覽公開頁面後登入，確認有新紀錄並能匯出 CSV。登出後再次請求下載，應無法取得資料。
3. 清除功能限在隔離目錄用合成資料驗證。正式站勿以清除資料測試權限。

參考 [PHP 工作階段安全](https://www.php.net/manual/en/features.session.security.management.php)、[Apache 來源限制](https://httpd.apache.org/docs/2.4/mod/mod_authz_host.html) 與 [Apache PHP-FPM 設定](https://httpd.apache.org/docs/2.4/mod/mod_proxy_fcgi.html)。
