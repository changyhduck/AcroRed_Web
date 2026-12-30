# AcroRed 網站維護指引

本文件說明在此儲存庫開發與維護 AcroRed 網站時應遵循的工作約定。

## 目錄與發布

開發只修改 `dev/` 內的網站來源。下文檔案路徑相對於 `dev/`，命令從儲存庫根目錄執行。發布使用 [acrored-release](.agents/skills/acrored-release/SKILL.md)，執行 `php dev/scripts/publish.php` 產生 `release/`。新增公開素材須同步更新 `dev/scripts/release-assets.txt`。僅上傳 `release/` 內的網站內容，禁止提交發布副本與備份。

## 專案概況

本儲存庫是 AcroRed 公開網站，主要由靜態 HTML 組成，另以 PHP 提供訪問紀錄與 IP 查詢功能。

- 網站主要頁面是 `dev/` 下的 `.html` 檔。
- 頁面規格及內容需求記錄在 Markdown 文件中。
- 圖片與影片放在 `pic/`。
- 公開下載檔放在 `download/`。
- 訪問紀錄儲存在網站目錄外的 `ACRORED_DATA_DIR`，禁止提交至 Git。

產生的 HTML 可直接部署至支援 PHP 的網頁主機。修改 `templates/` 中的共用版型或語系資料後，執行 `php dev/scripts/render-site.php` 更新公開頁面。GitHub Actions 使用 Node.js 與 Chrome 執行瀏覽器回歸檢查。

## 本機開發

- 使用 Git 及已啟用 DOM、`pdo_sqlite` 擴充的 PHP 8.4。持續整合使用相同的 PHP 版本。
- 在專案根目錄執行 `php dev/scripts/serve.php`，再開啟 `http://127.0.0.1:8000/`。如需使用其他連接埠，可把連接埠號碼作為第一個引數。
- 啟動器預設將 SQLite 資料庫放在系統暫存目錄。測試寫入、匯出或刪除時，使用隔離的資料目錄與合成資料。
- 安裝與啟動步驟見 [README.md](README.md)，架構與審查結果見 [開發文件](dev/DEVELOPMENT.md)，驗收條件與測試紀錄見 [驗收文件](dev/ACCEPTANCE.md)。

## 修改約定

- 定義產品、撰寫中英文文案或繪製架構圖前，先查閱 [瑞紅科技產品名詞與架構圖指引](dev/PRODUCT_TERMS.md)。AcroFlex 是包含 AcroServer（Hypervisor）、AcroSAN（SDN）、AcroCube（超融合主機硬體）、AcroBK（虛擬機器備份）及 AcroPFP（配合 UPS 的停電防護）的軟硬體套裝產品，圖中區分軟體與配套設備。其他產品及選購功能依指引另列，三款智慧工作站不自訂英文代號。
- 只有在使用者明確要求時，才可修改 `data_collection.php`。
- 禁止將執行時的訪問紀錄、產生的 CSV、`.DS_Store`、診斷檔案或測試專用頁面提交至 Git。
- 禁止在 PHP、HTML、Markdown 或 JavaScript 中寫死 API 金鑰、密碼、權杖或其他機密。
- 將變更限於需求範圍。網站有多處重複的 HTML 區塊，大範圍重構須由使用者提出。
- 保留既有繁體中文文案，除非使用者要求改寫。
- 變更既有行為時，同步更新相關 Markdown 規格及驗收條件。

## 安全與部署

- `ip_location.php` 與 `ipl.php` 應從環境變數 `IP2LOCATION_API_KEY` 讀取 IP2Location 金鑰。
- `visit.html`、`visit_log_download.php` 與 `clear_logs.php` 屬於管理功能，正式啟用前應設置存取控制。
- `php_info.php`、網路診斷與測試頁面已列入 Git 忽略規則，應排除於公開部署清單。
- PHP 對外請求應維持 SSL 憑證驗證。

## 提交前檢查

提交前執行以下檢查。

```bash
git status --short
git diff --check
rg -il 'api[_-]?key|password|secret|token|phpinfo\(' --glob '*.php' --glob '*.html' --glob '*.js' .
git ls-files -- .DS_Store ':(glob)**/.DS_Store' log dev/log
```

確認下列結果。

- 逐一檢視憑證關鍵字搜尋列出的檔案。透過環境變數讀取設定是預期用法。
- Git 未追蹤 `.DS_Store` 檔案。
- 儲存庫中沒有真實的 API 金鑰或其他機密。
- Git 未追蹤 `log/visit.json` 及訪問紀錄匯出的 CSV。
- 測試與診斷頁面符合 Git 忽略規則。

## HTML 維護

- 共用頁首、語言對應與頁尾由 `templates/` 管理。
- 修改導覽時對照 `nav.md`，用 `php dev/scripts/render-site.php` 同步更新相關公開頁面。
- 修改圖片、影片、PDF 或頁面路徑後，檢查連結與本機資源參照是否有效。
- 繁體中文頁面優先使用 `lang="zh-Hant"` 或 `lang="zh-TW"`。
- 公開頁面應保留 `title`、`description`、`keywords`、`og:title`、`og:description` 和 `og:type`。

## 媒體資產

- 大型資產放在 `pic/`，多數是 MP4 產品展示影片。
- 優先重用既有資產，避免增加重複檔案。
- 更換影片時，盡可能保留原有封面圖片。
- 若影片無須立即播放，使用 `preload="metadata"` 減少初始載入量。

## 建議改善規劃

1. 以身分驗證、權杖驗證或 IP 允許清單保護管理及訪問紀錄頁面。
2. 恢復對外 IP 查詢的 SSL 憑證驗證。
3. 將繁體中文頁面的 HTML 語言屬性調整為繁體中文。
4. 將共用 CSS 與 JavaScript 抽出為可重用的檔案。
5. 以 PHP `include` 或簡易的靜態網站產生流程整合重複的導覽與頁首標記。
6. 依各頁內容撰寫各自的 SEO 描述。
7. 改善正式環境中大型圖片與影片的傳輸效率。

## 驗證方式

在專案根目錄執行檢查。

```bash
php dev/scripts/check.php
php dev/scripts/publish.php
node dev/scripts/browser-check.mjs --release
```

- 上述指令檢查 PHP 語法，以及 HTML `href`、`src` 和 `poster` 屬性指向的本機檔案。推送至 `main` 或提出合併請求時，GitHub Actions 也會執行此指令。
- 瀏覽器行為、頁內錨點、郵件草稿與部署後的存取控制，依適用的驗收案例檢查。
- 記錄實際執行的檢查，並註明因工具或環境權限而無法執行的項目。
