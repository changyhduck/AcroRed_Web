---
name: acrored-deploy-test
description: 將 AcroRed 發布版備份、部署至 Ubuntu 測試主機 192.168.95.121，驗證網站、HTTPS 與訪問紀錄權限，必要時回復前版。也可單獨驗證該測試站。
---

# AcroRed 測試站

部署範圍限 `acrored@192.168.95.121` 的 `/var/www/acrored`。在儲存庫根目錄工作，遵循 AGENTS.md。單純驗證時跳過上傳和切換。只有使用者要求部署或回復時才改動測試主機。不提交 Git，不動正式站、Nginx、TLS 私鑰、管理帳密、`/var/www/private` 及原 `/var/lib/acrored` 訪問紀錄。

## 1. 準備發布版

依 [acrored-release](../acrored-release/SKILL.md) 建立並驗證 release，確認本機檢查全數通過。使用 Python 3.10 以上與 OpenSSH。在 PowerShell 執行：

```powershell
$tool = '.agents/skills/acrored-deploy-test/scripts/staging.py'
python $tool package
```

記下 archive、filename、sha256、tree 及 files。只使用此次產生的封裝，僅含 release/public_html 內的相對路徑，排除 private。SSH 必須核對既有主機金鑰；首次連線須先從可信管道核對指紋。憑證只透過互動提示或既有金鑰提供，不把密碼放進命令列、程式或 Git。

## 2. 傳輸與部署前檢查

將下列 ARCHIVE 換成輸出的完整路徑。以互動式終端執行：

```powershell
scp -o StrictHostKeyChecking=yes "ARCHIVE" acrored@192.168.95.121:
ssh -o StrictHostKeyChecking=yes acrored@192.168.95.121
```

在同一個遠端 Bash 工作階段將 FILENAME、SHA256、TREE 換成上一步輸出。逐步確認回傳值，出錯即停。先確認設定、空間及現有網站，檢查有無其他人正在部署。若目錄、服務或權限與預期不同，先釐清原因。

```bash
root=/var/www/acrored
pkg="$HOME/FILENAME"
digest=SHA256
expected=TREE
sudo -v
sudo nginx -t
systemctl is-active nginx php8.5-fpm
sudo -u www-data test -w /var/www/private
test "$(realpath "$root")" = "$root" && test -f "$root/index.html"
df -h "$root" /var/backups
mv --help | grep -- --exchange
treehash() {
    sudo bash -eo pipefail -c 'cd "$1"; find . -type f -print0 | LC_ALL=C sort -z | xargs -0 sha256sum | sha256sum | cut -d" " -f1' bash "$1"
}
previous=$(treehash "$root") && echo "$previous"
```

若 previous 與 expected 相同，確認沒有多餘的連結或特殊檔案後直接驗證，說明沒有切換或新增備份。若使用者明確要求獨立備份，仍須保留一份前版。若有差異，執行下一節。

## 3. 備份、切換與回復

在網站外建立僅 root 能進入的獨立目錄。先驗證受保護的封裝，確認主機支援同檔案系統交換。若任一步失敗，保留舊站，勿改用覆蓋式上傳。

```bash
b=$(sudo mktemp -d /var/backups/acrored-$(date +%Y%m%d-%H%M%S)-XXXXXX) && echo "$b"
stage="$b/site"
sudo install -m 600 "$pkg" "$b/release.tar.gz"
echo "$digest  $b/release.tar.gz" | sudo sha256sum -c -
sudo mkdir "$stage"
sudo tar --no-same-owner -xzf "$b/release.tar.gz" -C "$stage"
sudo find "$stage" -type d -exec chmod 755 {} +
sudo find "$stage" -type f -exec chmod 644 {} +
sudo find "$stage" -type f | wc -l
sudo find "$stage" -name '*.php' -print0 | sudo xargs -0 -n1 php -l
sudo diff -qr "$root" "$stage"
```

檔案數須等於 files，PHP 語法全部通過。diff 回傳 1 表示有差異，檢視後才切換。發現主機獨有設定、訪問資料或來源不明的檔案先停下確認。以下操作同時將舊站移至 `$b/site` 作為完整備份，避免中斷服務。

```bash
test -n "$previous" && test -n "$expected" &&
test "$(treehash "$stage")" = "$expected" &&
test "$(treehash "$root")" = "$previous" &&
sudo mv --exchange -T "$stage" "$root" && echo SWITCHED
```

僅在確認 SWITCHED 後記錄備份路徑，核對 `treehash "$root"` 等於 expected、`treehash "$stage"` 等於 previous。保持 SSH 連線並從本機執行下一節。若已切換且新版驗證失敗，先確認沒有其他部署介入，前版雜湊仍等於 previous，再執行一次 `sudo mv --exchange -T "$stage" "$root"` 回復，核對舊站雜湊與首頁。無法確認狀態時停止，回報兩個目錄和雜湊，不重複交換。保留備份，驗證成功後只清理本次傳輸的封裝。

## 4. 驗證 HTTPS 及權限

```powershell
$tool = '.agents/skills/acrored-deploy-test/scripts/staging.py'
python $tool verify
```

工具以目前 Windows 帳戶的 `%LOCALAPPDATA%\AcroRed\192.168.95.121\acrored-test.crt` 驗證自簽憑證與 IP，其他環境用 `--cert` 指定經可靠管道核對的 PEM 公開憑證。若憑證更新，從已驗證的 SSH 連線核對 `openssl x509 -in /etc/ssl/certs/acrored-test.crt -noout -fingerprint -sha256 -dates`。不略過 TLS 驗證。

- 核對 HTTPS 靜態檔、雙語首頁、HTTP 首頁、兩個 PHP 本地 IP 查詢。Nginx 以測試內容取代 home-entry.js，避免跳到正式站。
- HTTP visit.html 轉往 HTTPS，HTTP 管理 PHP 應為 404。所有可連線的來源均可透過 HTTPS 開啟 visit.html 及 visit.php?login=1 登入表單。未登入直接存取管理、匯出或清除端點須回傳 401。在主機用 `curl --cacert /etc/ssl/certs/acrored-test.crt -sS -o /dev/null -w '%{http_code}' https://192.168.95.121/visit.php` 核對 401。
- 使用者授權測試登入且目前為指定 Windows 帳戶時，用下列命令透過表單驗證登入、管理頁、匯出回應類型、GET 清除請求遭拒及登出後無法匯出。僅檢查狀態，不儲存或輸出紀錄，不送出清除 POST。

```powershell
$c = Import-Clixml "$env:LOCALAPPDATA\AcroRed\192.168.95.121\visit-admin.xml"
($c.UserName + ':' + $c.GetNetworkCredential().Password) | python $tool verify --admin
```

回報版本、發布檔案數、主機、前版備份位置、驗證與回復狀態。明確說明未執行的項目。
