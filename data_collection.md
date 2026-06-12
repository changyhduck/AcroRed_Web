# 撰寫一支php程式，稱為data_collection.php。

# 它接受javascript呼叫，但是不回傳任何值。

# javascript會帶網頁的tittle字串給本php。

# 它會收集呼叫端的IP位址，並用該IP位址查詢該IP位址的Domain Name。如果沒有查到也沒關係。

# 利用收集到的IP位址，查詢該IP位址的地理位置(國家、省市)。
1. 請用免費的API來做這件事，例如ipinfo.io或ipapi.co等。
2. 請注意免費API的使用限制，避免超過限制而無法查詢。
3. 如果查詢失敗，請將地理位置設為"未知"。
4. 若該IP已經存在log/visit.json檔案中，則不需要重複查詢地理位置，直接使用已存在的資料。

# 完成以上查詢後，請將呼叫時間、IP位址、該IP位址的Domain Name(Optional)、訪問網頁的tittle、該IP位址的地理位置這5個資訊寫到一個叫log/visit.json的檔案
地理位置請包涵國家與省市兩個欄位。

# log/visit.json檔案可以記錄複數的訪問資料。

# 撰寫一個網頁，稱為visit.html，它可以顯示log/visit.json的內容。

# 最後撰寫一個test.html來測試data_collection.php