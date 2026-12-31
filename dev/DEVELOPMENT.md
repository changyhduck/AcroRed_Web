# AcroRed 網站開發文件

審查基準為 `main` 的 `c3894e2`。下文開發路徑及命令以 `dev/` 為基準。本文記錄網站架構、開發方式與程式碼審查結果。測試步驟與實測紀錄見 [驗收文件](ACCEPTANCE.md)。專案維護約定見 [AGENTS.md](../AGENTS.md)。

## 架構與入口

網站有 12 個繁體中文公開頁面與 7 個英文公開頁面。公開頁面以靜態 HTML 提供，PHP 負責訪問紀錄、管理與 IP 查詢。共用版型放在 `templates/`，由開發指令產生並保留原有網址。

| 功能 | 入口與規格 |
| --- | --- |
| 首頁與最新消息 | [index.html](index.html)、[news.html](news.html) 及其同名 Markdown。首頁提供產品簡介 PDF 下載。 |
| 產品 | [雲計算](cloud_computing.html)、[雲儲存](cloud_storage.html)、[邊計算](edge_computing.html)、[端裝置](client.html)、[資料保全](backup.html)。 |
| 解決方案 | [資安解決方案](info_security.html)、[即將推出](coming_soon.html)。導航依 [nav.md](nav.md) 隱藏尚未推出的兩項方案。 |
| 公司資訊與表單 | [關於我們](about_acrored.html)、[徵經銷商](seeking_distributors.html)、[索取技術資料](get_spec.html)與[英文申請頁](en/get_spec.html)。多個公開頁另有聯絡表單。 |
| 前端程式與樣式 | `assets/css/home.css` 與 `assets/js/home.js` 負責兩種語言的首頁樣式及互動。所有公開頁面使用 `assets/js/visit-tracking.js` 共用訪問紀錄呼叫。 |
| 媒體與下載 | `pic/` 存放圖片、封面與 MP4，`download/` 存放公開 PDF。公開頁面透過 CDN 載入 Tailwind CSS 與 Font Awesome，公司頁另嵌入 Google 地圖。 |
| 訪問紀錄 | [visit.html](visit.html) 轉到 [visit.php](visit.php)。驗證管理者身分後，可檢視、匯出或清除訪問紀錄。單目錄主機以受保護的 log/ 儲存。 |

## 瀏覽器與 PHP 的資料流

| 入口 | 現行行為 |
| --- | --- |
| 聯絡及技術資料表單 | `assets/js/inquiry.js` 從表單讀取欄位名稱與語系文字，組裝寄往 `sales@acrored.com` 的草稿。經銷商頁保留自己的欄位與送出流程。 |
| `GET data_collection.php?title=…` | 公開頁面共用根目錄的收集端點。每次請求寫入一筆 `time`、`ip`、`domain`、`title`，使用 `Asia/Taipei` 時區。成功時回應正文為空。 |
| `GET visit.php` | 取得最近 250 筆紀錄，按新增順序由新到舊顯示。資料在伺服器端轉義後輸出。 |
| `GET visit_log_download.php` | 先回傳含 `downloadUrl` 的 JSON，直接取得 `?download=1` 時串流帶 UTF-8 BOM 的四欄 CSV。空紀錄匯出仍有表頭。 |
| `POST clear_logs.php` | 需要管理者登入、文件表單的 CSRF 權杖和明確清除確認。管理頁操作完成後回到 `visit.php`。 |
| `GET ip_location.php?ip=…`、`GET ipl.php?ip=…` | 共用位址驗證、TLS 憑證與主機名驗證，以及上游回應處理。對非全球可路由位址回傳「本地網路」。外部查詢優先使用 `IP2LOCATION_API_KEY`，缺少時走官方免金鑰服務，與訪問收集各自獨立。 |

## 本機開發與部署

本機與 CI 使用 PHP 8.4、DOM、`pdo_sqlite` 與 Git。執行 `php scripts/serve.php` 啟動回送位址的測試伺服器。未指定資料目錄時，本機啟動器使用系統暫存目錄。Node.js 24 與 Chrome 僅供瀏覽器回歸檢查使用。[PHP 內建網頁伺服器](https://www.php.net/manual/en/features.commandline.webserver.php)

### 訪問紀錄跨版本支援

四個公開入口須維持 PHP 5.2.17 可解析語法，依 PHP 版本載入 app/visit-legacy.php 或 app/modern-*.php。兩條路徑共用 visit.php 的 HTML 和 JSON Lines 四欄格式。PHP 8.5 維持原本的 Session、bcrypt 與 SQLite 選項。舊版使用獨立工作階段、簽章 Cookie、CSRF 權杖和 PBKDF2-HMAC-SHA256。管理檔僅在本機以現代 PHP 建立，使用含隨機鹽的 bcrypt 字串作為 PBKDF2 的鹽，依 [OWASP 密碼儲存建議](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html) 使用 600,000 次迭代。更新步驟見 [租用主機部署指南](VISIT_SETUP.md)。勿將舊版 CGI 測試工具放到公開網站。

## 部署與資料遷移

在 `dev/` 內執行 `php scripts/publish.php`，再用 `node scripts/browser-check.mjs --release` 測試實際產物。若版型過期，檢查後執行 `php scripts/render-site.php` 同步版型，再重新發布。

- [發布程式](scripts/publish.php) 從 siteRoutes 取得雙語頁面，另列管理頁、網站端點與 app 執行檔。公開靜態檔逐行列於 [資源清單](scripts/release-assets.txt)，路徑相對於 dev。新增、改名或移除檔案時，同步維護清單及頁面引用。影片與同名 PNG、CSS 背景及下載檔均須列入。
- 每次先建立獨立暫存網站，檢查檔案雜湊、PHP、HTML、錨點、影片封面及背景資源。驗證失敗時維持舊版。若內容改變，舊版會移入 `.release-history/` 的時間戳記目錄，新版網站移至 `../release/public_html/`。瀏覽器測試在切換後執行，若失敗須先修正再部署。前版可供回復，確認不再需要後可自行清理。
- 開發與發布目錄不共用執行資料。依 [單目錄設定](VISIT_SETUP.md) 初始化本機 release/public_html/log/。發布會從舊版逐檔保留 config.php 與 index.html，驗證內容一致。其他 log/ 檔案僅保留於前版備份，不進入新版。合併上傳 public_html 內容，不刪除遠端紀錄。發布版與備份包含管理設定，勿提交 Git。部署時另行核對遠端舊檔，避免殘留已下架的頁面。

1. 將網頁伺服器文件根目錄指向發布內容。拒絕直接以 HTTP 存取 `app/`（PHP 端點仍從檔案系統讀取），並從公開清單排除 `log/`、`templates/`、`scripts/`、Git 設定、Markdown 及測試或診斷檔。舊主機若有 `log/`，切換前先保留私有備份並阻擋原路徑的 HTTP 存取。[OWASP 紀錄指引](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)
2. 單目錄主機不要求 .htaccess，請確認 log/ 內的 PHP 檔案由 PHP 執行。四個端點以 app/visit-mode.php 從程式所在位置解析與 index.html 同層的 log/。目錄缺失時回傳 503，不搜尋父目錄。以下外部儲存及匯入僅適用明確設定 ACRORED_DATA_DIR 且未建立 log/ 的舊站。舊站在網站與文件根目錄外建立 `ACRORED_DATA_DIR`，僅授予 PHP 執行帳號所需的讀寫權限。依 [Apache 與 Nginx 管理設定](VISIT_SETUP.md) 建立雜湊帳密、選用純檔案或 SQLite。正式站需提供 HTTPS，並確保 PHP 收到正確的 HTTPS 狀態。表單登入無須轉送 Basic Authentication。部署後驗證管理頁與匯出拒絕匿名存取、清除需要表單權杖。沒有管理憑證時，管理端點維持停用。[OWASP 授權指引](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [OWASP CSRF 指引](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)
3. 若需保留舊紀錄，先停止舊版寫入並備份 `visit.json` 到私有路徑。在與 PHP 服務相同的 `ACRORED_DATA_DIR` 設定下執行 `php scripts/import-visits.php <私有備份路徑>`。同一份檔案重跑會跳過，匯入失敗會回滾。核對筆數與 CSV 後再切換流量。
4. IP 查詢使用伺服器環境變數 `IP2LOCATION_API_KEY`。未設定時使用 [官方免金鑰查詢](ip_location.md)。PHP 5.2.17 使用 cURL，PHP 8.5 在未安裝 cURL 時可改用 HTTPS stream，兩條路徑均驗證憑證與主機名。正式啟用前須以部署主機的 CA 設定驗證上游查詢。[PHP SSL context 選項](https://www.php.net/context.ssl.php) · [PHP cURL 常數](https://www.php.net/curl.constants)

## 多語系架構

- `index.html` 與根目錄公開頁保留繁中網址，頁面使用 `lang="zh-Hant"`。英文頁放在 `en/`，使用 `lang="en"`。語言由網址決定。`zh-hans/` 的簡中頁使用 `lang="zh-Hans"`，選單只提供繁中與簡中，英文仍保留原網址。
- 在根目錄執行 `php dev/scripts/render-site.php` 從繁中原稿與含中文的 SVG 產生簡中版本。`dev/scripts/simplified.php` 使用本機 OpenCC 字典，保留網址、表單欄位名稱與原始下載檔名。字形轉換後由 `dev/scripts/mainland-terms.php` 套用簡體版專用詞表，完整詞組優先，比方「精简型电脑」改為「瘦客户机」，「技术资料」則保留。不要手改 `dev/zh-hans/`。新增公開頁或含中文的 SVG 時將對應的 `zh-hans/` 路徑加入 `dev/scripts/release-assets.txt`。
- `templates/site.php` 維護頁面與語系對應。每頁各自有 `canonical`，並互列 `zh-Hant`、`zh-Hans`、`x-default` 與已有的 `en` 版本。[Google Search Central 多語版本指南](https://developers.google.com/search/docs/specialty/international/localized-versions)
- 翻譯產品或技術資料頁時，調整 `templates/english.php` 的內容及語系對應，並執行 `php scripts/render-site.php` 產生公開 HTML。英文首頁正文在 `en/index.html` 維護。新頁面需核對正文、SEO 欄位、替代文字及表單標籤。
- `templates/header.php` 與 `templates/footer.php` 提供共用版型。`assets/js/inquiry.js` 依表單欄位標籤、`data-subject-template`、`data-requirements-label` 及 `data-message-label` 產生各語系草稿。
- 部署後確認 `/`、`/zh-hans/`、`/en/` 與各組 `canonical`、`hreflang` 指向的正式網址均可取得所屬語言的內容。

## 修改與驗證

- 調整導覽前先讀 [nav.md](nav.md)，在 `templates/site.php` 檢查連結及語系，並執行 `php scripts/render-site.php`。
- 新增或更名錨點、表單欄位與影片視窗時，同步檢查 `href`、`id`、`label for`、JavaScript 選取器。調整資產時檢查相對路徑、檔名大小寫及含空格或中文的下載連結。
- 提交前執行下列指令，並依變更範圍完成 [驗收案例](ACCEPTANCE.md#功能案例)。實際紀錄、產出的 CSV 與憑證留在部署或測試環境。

```sh
php scripts/render-site.php --check
php scripts/check.php
php scripts/publish.php
node scripts/browser-check.mjs --release
git diff --check
git status --short
```

## 程式碼審查發現

P1 為安全或核心功能缺陷，應在相關功能上線前處理。P2 為功能或規格落差，列入修正與回歸驗收。表內安全發現依程式碼判定，實際曝露範圍取決於主機設定。

| 編號 | 優先 | 發現與修正方向 |
| --- | --- | --- |
| R-01 | P1 | 已在程式端保護檢視、匯出與清除。SQLite 必須放在公開目錄之外。正式主機仍需驗證 HTTPS 與存取設定。 [管理授權](app/visit-admin.php) · [部署與資料遷移](#部署與資料遷移) |
| R-02 | P1 | 管理頁已改為伺服器端輸出訪問紀錄並轉義每個紀錄欄位，CSV 會保護可能被試算表當成公式的欄位。 [管理頁](visit.php) · [CSV 匯出](visit_log_download.php) |
| R-03 | P1 | 兩支 IP 查詢端點已共用同一服務，恢復 TLS 憑證與主機名驗證，統一處理上游錯誤。實際 IP2Location 查詢須以部署金鑰驗收。 [查詢服務](app/ip-location.php) |
| R-04 | P1 | 八個繁中聯絡頁已使用獨立聯絡人 ID 與共用草稿程式，並沿用各頁的郵件主旨。 [草稿程式](assets/js/inquiry.js) |
| R-05 | P2 | 基準版資安頁的兩個資料保全連結指向當頁不存在的錨點。已改為連到資料保全頁的「快照和排程快照」與「備份和排程備份」。[資安頁](info_security.html) · [資料保全頁](backup.html) |
| R-06 | P2 | 首頁及雲計算頁已移除重複影片彈窗 ID，CI 檢查所有靜態頁面的 ID 唯一性。實際影片播放仍依驗收案例檢查。 [首頁](index.html) · [雲計算](cloud_computing.html) |
| R-07 | P2 | 訪問紀錄採 SQLite 單筆寫入，CSV 直接串流，空紀錄會回傳表頭。已加入並行寫入與重複匯入檢查。 [紀錄儲存](app/visit-store.php) · [CSV 匯出](visit_log_download.php) |
| R-08 | P2 | 訪問紀錄保留時間、IP、網域與標題，匯出已明確標為 CSV。登入後由 assets/js/visit-location.js 按需向 ip_location.php 查詢公開 IP 地理位置，僅在頁面中顯示，不保存或匯出位置欄位。 [收集規格](data_collection.md) · [匯出規格](visit_log_download.md) |
| R-09 | P2 | 基準版本在任何 HTTP 網域都轉到正式網域。開發環境已涵蓋回送位址的 HTTP 首頁。非回送的 HTTP 測試站仍適用原轉址，請在 HTTPS 測試站驗收。[index.html](index.html#L6) |
| R-10 | P2 | 基準版有 11 個繁體中文公開頁將 `lang` 設為 `en`，可能影響輔助技術的發音。12 個繁體中文公開頁已改用 `zh-Hant`，英文首頁使用 `en`。[繁中首頁](index.html#L2) · [英文首頁](en/index.html#L2) |
| R-11 | 待確認 | 基準版 `AGENTS.md` 的搜尋範例曾含一段疑似憑證的長十六進位值，現行範例已改為通用搜尋。版本歷史仍保有原值，請由憑證管理者確認來源。若曾作為金鑰使用，應撤銷並更換。[現行維護指引](../AGENTS.md) |

另有一項維護決策需要確認。訪問紀錄含 IP，且第三方查詢會將查詢 IP 傳給服務商。正式啟用前應確認資料用途、保留期限、存取角色與刪除方式，並在部署文件留下對應設定。[OWASP 紀錄指引](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)

## 勒索攻擊復原互動示意

recovery.html 以共用繁簡版產生流程維護。兩種資料來源共用遠端 AcroRR 讀取機制，AcroBK 只處理 AcroFlex 虛擬機器。assets/js/recovery.js 只切換瀏覽器中的示範狀態與選取時間，不存取實際設備或檔案。assets/css/recovery.css 以方向箭頭、色彩及文字區分讀取請求、資料傳送、隔離與復原，手機改為垂直排列。攻擊與復原情境假設已保留可信快照，原環境持續隔離。

避風港互動圖的 restore 階段示範驗證完成、乾淨主機接手後的正式服務狀態。attack 與 transfer 保留紅色鎖頭。傳送動畫完成才進入 restore，切換步驟取消動畫，更換復原點重新傳送。減少動態時直接顯示結果。

## 無痛遷移互動示意

vmware.html 的遷移精靈以範例主機示意操作。vmware.js 控制連線、傳輸、轉換與完成狀態，保留各來源的遷移結果。所有操作在瀏覽器內完成，不蒐集連線資訊。

## 老舊系統延壽方案

legacy.html 沿用 solution.css。legacy.js 以 data-stage 切換五種示意狀態，由 legacy.css 呈現機台生命週期、控制權移轉與本地快取。示範不連接真實設備。簡體版由共用產生器同步。

## 搜尋引擎探索與語系驗證

依 siteRoutes() 的既有路徑與 HTML 語系配對維護網站地圖。調整公開路徑後用 `php dev/scripts/check-seo.php --write` 更新 dev/robots.txt 與 dev/sitemap.xml。執行 `php dev/scripts/check-seo.php` 僅驗證，不寫入頁面。發布會再次驗證暫存網站。搜尋規劃見 [SEO.md](SEO.md)。

平台搜尋資料集中於 `templates/platform-search.php`，只在 `render-site.php` 按語系輸出時替換 head 內的 site:search 區段。更新後執行產生器與 SEO 檢查。分頁標題亦用於訪問紀錄，新舊標題可能分開統計。
