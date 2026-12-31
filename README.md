# AcroRed 網站

瑞紅科技的公開網站，包含產品、解決方案、最新消息、聯絡表單與訪問紀錄功能。HTML、CSS、JavaScript 與 PHP 可直接執行，開發時無需安裝網站套件或進行編譯。

## 開發與發布

| 目錄 | 用途 |
| --- | --- |
| [dev/](dev/) | 維護網站、版型、文件、素材與測試的工作目錄。 |
| [release/](release/) | public_html 為可整批合併上傳的網站，含本機已初始化的 log/ 設定。初次下載專案後請先產生，Git 不保存副本。 |

在 Codex 輸入「請使用 $acrored-release 產生並驗證發布版」，或在儲存庫根目錄執行下列命令。

```sh
php dev/scripts/publish.php
node dev/scripts/browser-check.mjs --release
```

程式會先核對共用版型，逐檔複製並驗證暫存網站。檔案相同時保留現有發布版，有變更時將前版保存在 `dev/.release-history/`。新素材需登記在 [發布資源清單](dev/scripts/release-assets.txt)。影片要一併登記同名 PNG 封面。新增測試頁或草稿無須加入清單。

首次安裝請依[租用主機設定](dev/VISIT_SETUP.md)準備管理帳密。發布保留現有 `release/public_html/log/config.php` 和 `log/index.html`。將 `release/public_html/` 的內容合併上傳，不刪除遠端多出的檔案。若需保留不同的線上帳密，略過 log/config.php。發布命令只建立本機檔案。正式環境的資料目錄、金鑰、管理權限及伺服器規則須另行設定。詳見 [發布操作](.agents/skills/acrored-release/SKILL.md) 與 [部署說明](dev/DEVELOPMENT.md#部署與資料遷移)。

## 測試站部署

在 Codex 輸入「請使用 $acrored-deploy-test 備份、部署並驗證測試站」。[測試站部署指引](.agents/skills/acrored-deploy-test/SKILL.md) 說明如何核對發布內容、交換目錄、保留前版及驗證 HTTPS。單獨執行 $acrored-release 只產生本機檔案。測試站的憑證與管理登入資料保留在專案外。

## 本機開發

先安裝 Git 與含 DOM、`pdo_sqlite` 擴充的 PHP 8.4，並將 `php` 加入 `PATH`。瀏覽器回歸檢查另需 Node.js 24 與 Chrome，網站本身由 PHP 提供服務。

```sh
git clone https://github.com/changyhduck/AcroRed_Web.git
cd AcroRed_Web
php dev/scripts/serve.php
```

在瀏覽器開啟 [本機首頁](http://127.0.0.1:8000/)。若未指定資料目錄，啟動器會在系統暫存目錄建立 SQLite 資料庫。若連接埠已被占用，可用 `php dev/scripts/serve.php 8001` 改用其他埠。按 `Ctrl+C` 停止伺服器。[PHP 本機伺服器說明](https://www.php.net/manual/en/features.commandline.webserver.php)

## 檢查與驗收

```sh
php dev/scripts/render-site.php --check
php dev/scripts/check.php
php dev/scripts/publish.php
node dev/scripts/browser-check.mjs --release
git diff --check
```

檢查涵蓋產生的頁面版型、PHP 語法、本機資源、錨點、重複 ID、手機導覽、雙語表單與管理端點。GitHub Actions 會在推送到 `main` 或提出、更新合併請求時執行這些檢查。完整項目見 [驗收文件](dev/ACCEPTANCE.md)。

## 專案結構與維護

下表的網站路徑以 `dev/` 為基準，所有命令都在儲存庫根目錄執行。

產品定義與架構圖標示請參閱 [瑞紅科技產品名詞與架構圖指引](dev/PRODUCT_TERMS.md)。

| 路徑 | 用途 |
| --- | --- |
| 開發目錄的 `.html`、`.php` | 網站入口、產品頁及 PHP 端點。 |
| `en/` | 英文首頁、五類產品頁與技術資料申請頁。 |
| `templates/` | 共用頁首、頁尾、語系對應與英文頁面內容。執行 `php dev/scripts/render-site.php` 更新靜態 HTML。 |
| `app/` | 訪問紀錄、管理授權及 IP 查詢的 PHP 共用程式。 |
| `assets/css/`、`assets/js/` | 首頁樣式、首頁互動與公開頁面共用程式。 |
| `pic/`、`download/` | 網站圖片、影片和公開下載檔。 |
| `scripts/` | 本機開發伺服器啟動與專案檢查。 |
| `ACRORED_DATA_DIR` | 網站目錄外的 SQLite 資料目錄，由環境變數指定。 |
| [DEVELOPMENT.md](dev/DEVELOPMENT.md) | 網站架構、資料流、部署方式與審查結果。 |
| [AGENTS.md](AGENTS.md) | 維護本儲存庫的工作約定。 |

正式部署使用支援 PHP 的 HTTPS 主機。管理登入、舊紀錄匯入、IP 查詢與發布清單見 [部署與資料遷移](dev/DEVELOPMENT.md#部署與資料遷移)。

## 網站語言

繁體中文是預設語言，既有網址繼續使用。英文內容校對期間，主導覽暫停顯示語言選單。可直接開啟[英文首頁](http://127.0.0.1:8000/en/)校對，英文頁保留返回繁體中文的連結。新增譯文的步驟見 [多語系架構](dev/DEVELOPMENT.md#多語系架構)。

## 動畫與影片互動

中英文首頁的 AcroFlex 互動架構預設只有兩台混合主機。計算主機每次增加一台，最多增加兩台。儲存主機一次加入兩台。按「回初始狀態」可回到只有兩台混合主機的配置。減少動態效果模式直接顯示結果。原版影片由圖下方的連結開啟，點選後才載入。

互動圖由 [雙語架構模板](dev/templates/architecture.php)產生。修改圖示或文字後執行 `php dev/scripts/render-site.php`。影片操作仍由 [首頁互動程式](dev/assets/js/home.js)管理。

## 導航欄

共用導航的項目、頁面及互動規格見 [nav.md](dev/nav.md)。

## SEO優化規則

- 每個HTML頁面必須包含以下SEO標籤：
  - `<meta name="description">`：瑞紅科技 AcroFlex 非聚合式超融合虛擬化平台，代替VMware的新選擇。
  - `<meta name="keywords">`：包含相關關鍵字（代替、replace、alternative、VMware、vSphere、vSAN、叢集儲存、軟體定義儲存、SDS、Software Defined Storage、超融合、HCI、Hyper-Converged Infrastructure、非聚合式、Disaggregated、dHCI、虛擬機器、VM、Virtual Machine、虛擬桌面、Virtual Desktop、vdi、idv、3D繪圖、渲染、GPU、vGPU、計算主機、混合主機、儲存主機、computing node、hybrid node、storage node、雲基礎設備、cloud、雲主機、雲桌面、快照、snapshot、備份、backup、避風港、Air Gap、離線式備份、停電防護、邊緣運算、edge computing、人工智慧、AI、精簡型電腦、Thin Client、工控、儲存器、Storage、iSCSI、NAS、samba、HA、高可用性、不可變快照、immutable snapshot、USB passthrough、Keypro）
  - Open Graph標籤：`og:title`、`og:description`、`og:type`
- `<title>` 標籤必須包含相關關鍵字並簡潔有力
- 確保頁面內容自然融入關鍵字，避免關鍵字堆砌
