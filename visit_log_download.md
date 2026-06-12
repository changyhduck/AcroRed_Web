# 這個markdown檔案定義一支php，稱為visit_log_download.php的規格和功能

## visit_log_download.php會被本專案中的visit.html呼叫，並且沒有輸入值

## visit_log_download.php會回傳一個下載的url，讓visit.html下載

## visit_log_download.php被呼叫後會執行以下步驟

1. 讀出visit.json裡面的內容
2. 將內容建立成一個excel檔案
3. 提供這個excel檔案的url
4. 回傳給visit.html

## 定義excel檔案內的內容

### 共有４個columes

1. 訪問時間
2. IP位址
3. Domain Name
4. 訪問網頁的Title<

以上4個columes對應到json檔案每一個記錄的4個欄位

## visit.html收到回傳的url，自動下載剛剛產生的excel檔案。