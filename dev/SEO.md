# VMware 與 Microsoft Hyper-V 搜尋規劃

本文件供內部選詞與成效追蹤。沿用 robots.txt 與 sitemap.xml。繁簡中文首頁與 vmware.html、英文首頁透過 templates/platform-search.php 產生搜尋標題、摘要、Open Graph 及 JSON-LD。只更新 head，不新增頁面，保留既有正文、語言選單、產品功能和網址。

## 優先查詢與現有頁面

| 搜尋目的 | 繁體中文 | 簡體中文 | 英文 | 優先觀察頁 |
|---|---|---|---|---|
| 比較授權 | VMware 替代方案、VMware 買斷制 | VMware 替代品、永久授权虚拟化 | VMware alternative, perpetual license virtualization | vmware.html、zh-hans/vmware.html、en/ |
| 搬遷虛擬機器 | VMware 遷移、ESXi 虛擬機器移轉 | VMware 迁移、ESXi 虚拟机迁移 | VMware migration, ESXi VM migration | vmware.html、zh-hans/vmware.html、en/ |
| 更換平台 | Microsoft Hyper-V 替代方案、HyperV 替代品 | Hyper-V 替代方案、HyperV 替代品 | Hyper-V alternative, HyperV replacement | vmware.html、zh-hans/vmware.html、en/ |
| 移轉工作負載 | Hyper-V 遷移、HyperV 虛擬機器移轉 | Hyper-V 迁移、HyperV 虚拟机迁移 | Hyper-V VM migration, migrate from Hyper-V | vmware.html、zh-hans/vmware.html |
| 建置與擴充 | 虛擬化平台、虛擬機器、HCI 超融合系統、dHCI、虛擬桌面、雲桌面 | 虚拟化平台、虚拟机、超融合、云桌面 | virtualization platform, virtual machine, disaggregated HCI, virtual desktop | index.html、cloud_computing.html 與相應語系 |
| 共享儲存 | 高可用性、iSCSI 儲存器、避風港儲存器 | 高可用存储、iSCSI 存储设备 | high availability iSCSI storage, isolated backup storage | cloud_storage.html 與相應語系 |
| 資料保護 | 備份、快照、不可變快照、避風港備份 | 备份、快照、不可变快照、避风港备份 | VM backup, immutable snapshots, isolated backup | backup.html 與相應語系、中文 recovery.html |

英文首頁已有 VMware 遷移內容。目前英文正文未明確提到 Microsoft Hyper-V。兩種中文的 vmware.html 已有 Hyper-V 遷移示範與常見問答。英文首頁以替代平台選型為搜尋主題，不宣稱提供英文 Hyper-V 操作教學，不將中文頁標成英文，也不把 Hypervisor 計為 Hyper-V。

## 驗證與後續追蹤

1. 正式站上傳前先比對既有 robots.txt，保留主機原有的必要限制。網站地圖只列正式站 HTTPS 標準網址，不提交測試站。
2. 透過正式站的 Google Search Console 和 Bing Webmaster Tools 檢查首頁與兩個中文 vmware.html 的抓取結果。若仍有 406，請主機商依存取紀錄確認來源與觸發規則。
3. 驗證正式站 robots.txt、sitemap.xml 與各收錄網址均可正常讀取後，提交網站地圖。不得將尚未上線的測試頁提交給搜尋引擎。
4. 每 28 天按網址、地區及裝置比較曝光、點擊、點閱率與平均排名。以查詢正規表示式分組：`(?i)(vmware|esxi|vsphere)` 與 `(?i)hyper[- ]?v\b`。中文連寫可改用 `(?i)hyper[- ]?v([^a-z]|$)`。記錄是否有授權、替代、遷移等購買意圖。
5. 不用網站地圖插入關鍵字、虛假更新日期或多餘的參數網址。網站地圖僅協助發現頁面及對應語言版本，無法替代頁面內容或保證排名。
