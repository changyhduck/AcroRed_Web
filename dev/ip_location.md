# 本markdown檔案是描述ip_location.php的功能和實作方式

## 功能

1. 接受到一個合法的IP位址後，回報該IP位址在地理上的位置。
2. 地理上的位置以國家、都市、區域3個欄位回報

## 實作

1. 呼叫一個IP地理位置查詢的網站，以輸入的IP得到該IP所在位置的國家、都市、區域
2. 請用以下API來取得IP地理位置資訊，API key 必須從伺服器環境變數 `IP2LOCATION_API_KEY` 讀取，不可寫死在程式碼或文件中

   https://api.ip2location.io/?key={IP2LOCATION_API_KEY}&ip=59.120.179.62
3. 回傳的資料是JSON格式

   {"ip":"59.120.179.62","country_code":"TW","country_name":"Taiwan (Province of China)","region_name":"Taoyuan","city_name":"Taoyuan","latitude":24.99386,"longitude":121.29688,"zip_code":"330","time_zone":"+08:00","asn":"3462","as":"Data Communication Business Group","is_proxy":false}
4. 請用php的語言實作
5. 請建立一個ip_location.html網頁，讓我輸入IP，列出位置來測試功能
