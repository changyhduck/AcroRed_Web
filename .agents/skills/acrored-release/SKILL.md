---
name: acrored-release
description: 將 AcroRed_Web 的 dev 開發資料產生為可上傳的 release 網站。使用者要求產生發布版、整理上傳檔案、重建或驗證網站發布目錄時使用。
---

# 產生 AcroRed 發布版

在含有 `dev/scripts/publish.php` 的儲存庫根目錄工作，遵循根目錄 AGENTS.md。使用 PHP 8.4（DOM、pdo_sqlite）、Git、Node.js 24 與 Chrome。若 PHP 不在 PATH，可用已設定的 PHP_CLI 執行檔並讓瀏覽器測試沿用它。

1. 檢視 `git status --short`。發布讀取工作目錄，包括尚未提交的修改。確認新增資源已逐行列於 `dev/scripts/release-assets.txt`，使用相對於 dev 的路徑。注意 CSS 背景、動態載入的影片及同名 PNG 封面。頁面依 `dev/templates/site.php` 的 siteRoutes，執行端點依發布程式的清單。勿用整批複製取代清單。
2. 執行 `php dev/scripts/render-site.php --check`。若版型過期，先確認生成區段沒有要保留的手改內容，再執行 `php dev/scripts/render-site.php` 並核對差異。執行 `php dev/scripts/check.php`。
3. 執行 `php dev/scripts/publish.php`。每次發布都從現有 `release/public_html/log/` 原樣保留 `config.php` 和 `index.html`，程式會比對 SHA-256。不要把帳密加入 dev、資源清單或 Git，也不要顯示設定內容。若沒有 config.php，仍可產生網站，但須說明首次啟用訪問管理需依 [單目錄設定](../../../dev/VISIT_SETUP.md) 初始化。不要從舊 private 或備份猜測帳密。
4. 確認原有設定仍在，log/ 不可包含 visits.php、工作階段、CSV 或其他檔案。有變更時，前版移至 `dev/.release-history/`，其中可能有管理設定，請妥善保管。內容相同時保留原目錄。遇到錯誤先查明原因，勿藉由刪除 log/ 或重新產生帳密來繞過錯誤。
5. 執行 `node dev/scripts/browser-check.mjs --release`，測試自動使用排除 log/ 的暫存副本。修改發布流程時另執行 `python dev/scripts/check-release-log.py`，測試初次發布、變更後重建、重複發布及執行資料排除。若檢查失敗，標示尚未通過驗收並保留前版。
6. 回報發布路徑、上傳檔案數、設定保留情況、備份位置及驗證結果。單純發布不連線到主機，也不提交 Git。租用主機可將 `release/public_html/` 的內容全部合併上傳至 index.html 所在目錄，不啟用刪除遠端額外檔案。全量覆蓋會套用本機帳密，若線上有獨立設定則略過 log/config.php。測試站封裝工具自動排除 log/ 設定，保留主機自己的帳密與紀錄。
