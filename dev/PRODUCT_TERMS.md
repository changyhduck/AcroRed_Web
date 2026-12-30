# 瑞紅科技產品名詞與架構圖指引

## AcroFlex 產品組成

**AcroFlex = AcroServer（Hypervisor） + AcroSAN（SDN） + AcroCube（超融合主機，Server 硬體） + AcroBK（虛擬機器備份） + AcroPFP（配合 UPS 的停電防護）**

AcroFlex 是瑞紅科技的軟硬體套裝產品。下列名稱適用於中英文產品說明、網站介面、架構圖、圖說與替代文字。

| 名稱 | 層級 | 標示與用法 |
| --- | --- | --- |
| AcroFlex | 完整產品 | 涵蓋以下五項組成，英文可寫為 integrated hardware and software package。 |
| AcroServer | 軟體 | Hypervisor，負責虛擬化運算。 |
| AcroSAN | 軟體 | 依瑞紅科技的產品命名標示為 SDN。描述儲存功能時仍須區分功能與產品名稱。 |
| AcroCube | 硬體 | 超融合主機（Server 硬體），英文為 hyperconverged server hardware。 |
| AcroBK | 軟體 | 虛擬機器備份。備份儲存器是存放備份資料的設備。 |
| AcroPFP | 軟體 | 配合 UPS 提供停電防護。UPS 為不斷電系統。 |

## 雲主機與實體主機

雲主機是虛擬機器（VM）。架構圖以標有 VM 的虛擬機器圖示表示雲主機，以機箱圖示表示 AcroCube 實體主機。主機雲是提供雲主機的環境，兩者須分開標示。

## 其他產品與選購功能

下列項目依應用情境另行介紹，不列入主機雲架構圖的五項組成。

| 名稱 | 類別 | 定義 |
| --- | --- | --- |
| AcroVDI | AcroServer 選購功能 | 桌面雲，虛擬桌面在資料中心執行。 |
| AcroIDV | AcroServer 選購功能 | 智慧桌面雲，虛擬機器資料集中存放於桌面雲，虛擬機器在智慧工作站執行。 |
| AcroViewer | Thin Client 軟體 | 優先介紹 Windows 安裝版，可連接雲主機與雲桌面。保留 Windows、Linux 與瀏覽器三平台說明。 |
| AcroTC | Thin Client 硬體 | 精簡型電腦，提供 x86 和 ARM 版本。 |
| AcroNAS | NAS 儲存器 | 瑞紅科技的 NAS 儲存器，支援避風港備份。 |
| AcroISCSI | iSCSI 儲存器 | 瑞紅科技的 iSCSI 儲存器，支援高可用性（HA）。產品名寫作 AcroISCSI，協定名寫作 iSCSI。 |

## 智慧工作站配置

三款均支援文書處理，虛擬機器在工作站執行，資料由智慧桌面雲集中管理。

| 工作站 | 擴充卡需求 | 本地快取（Cache） |
| --- | --- | --- |
| 智慧文書工作站 | 不需 3D 繪圖卡或控制卡 | 選購 |
| 智慧繪圖工作站（智慧 3D 工作站） | 必備 3D 繪圖卡 | 選購 |
| 智慧工控工作站 | 必備控制卡 | 標配，網路中斷或機房無法提供服務時支援離線作業 |

三款智慧工作站目前均無英文產品代號。使用中文品名，英文頁可描述用途，不自行編造代號或以 AcroIDV、AcroTC 代稱工作站。

## 繪圖與文案檢查

- AcroISCSI 架構圖中的伺服器統一標示 Hypervisor，平台範例另列。在大多數部署中，共用一套 HA 儲存器的伺服器會執行同一種 Hypervisor。這是常見配置，不代表產品相容性限制。
- 介紹完整產品時，將 AcroFlex 放在總標題或涵蓋軟體和硬體的群組上。只畫軟體時，標明是 AcroFlex 的軟體部分。
- 軟體層標示 AcroServer（Hypervisor）、AcroSAN（SDN）、AcroBK 與 AcroPFP，硬體層標示 AcroCube。混合、計算、儲存是主機角色，型號和角色可另列。
- UPS、備份儲存器與交換機可依部署情境另外呈現，不列入上述五項產品組成。
- 保留各品牌名稱的大小寫。AcroSAN 的 SDN 為指定產品用語，不自行改成 SDS 或推定縮寫全名。
- 更新定義時，同步核對中英文頁面、共用版型、SVG 圖說及驗收文件。
