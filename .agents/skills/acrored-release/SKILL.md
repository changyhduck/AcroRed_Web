---
name: acrored-release
description: 將 AcroRed_Web 的 dev 開發資料產生為可上傳的 release 網站。使用者要求產生發布版、整理上傳檔案、重建或驗證網站發布目錄時使用。
---

# 產生 AcroRed 發布版

在含有 `dev/scripts/publish.php` 的儲存庫根目錄工作，遵循根目錄 AGENTS.md。使用 PHP 8.4（DOM、pdo_sqlite）、Git、Node.js 24 與 Chrome。若 PHP 不在 PATH，可用已設定的 PHP_CLI 執行檔並讓瀏覽器測試沿用它。

1. 檢視 `git status --short`。發布讀取工作目錄，包括尚未提交的修改。確認新增資源已逐行列於 `dev/scripts/release-assets.txt`，使用相對於 dev 的路徑。注意 CSS 背景、動態載入的影片及同名 PNG 封面。頁面依 `dev/templates/site.php` 的 siteRoutes，執行端點依發布程式的清單。勿用整批複製取代清單。
2. 執行 `php dev/scripts/render-site.php --check`。若版型過期，先確認生成區段沒有要保留的手改內容，再執行 `php dev/scripts/render-site.php` 並核對差異。執行 `php dev/scripts/check.php`。
3. 執行 `php dev/scripts/publish.php`。它會驗證暫存網站，再更新 release/public_html。首次產生同層 release/private，管理設定依 dev/VISIT_SETUP.md 初始化，後續發布保留此目錄。內容相同時保留原目錄，變更時前版移至 dev/.release-history。遇到錯誤先查明缺檔、版型、權限或目錄占用問題，修正來源後重跑，勿直接修改 release。
4. 執行 `node dev/scripts/browser-check.mjs --release`。檢查 public_html只有網站頁面、執行用 PHP 及公開資源，不含文件、腳本、憑證或訪問資料。如果瀏覽器檢查失敗，標記為尚未通過驗收，保留前版備份。
5. 回報發布路徑、檔案數、備份位置及檢查結果。單純產生發布版不連線到主機，也不提交 Git。使用者另有部署要求時，測試站僅上傳 release/public_html 的內容，租用主機首次安裝另將 private 放在網站根目錄外的同層位置，依 dev/DEVELOPMENT.md 核對伺服器設定並驗證目標網站。
