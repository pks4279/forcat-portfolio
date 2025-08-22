import requests
from pymongo import MongoClient

def fetch_products():
    url = "https://bff.api.pet-friends.co.kr/tab/component/8445"
    params = {
        "mobileDeviceId": "5b15ee98-2d67-4c6d-a650-ea8c78601d5c",
        "mobileOsCode": "P",
        "page": "0",
        "productGroup1Id": "2"
    }
    headers = {
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64)",
        "Accept": "application/json",
        "Origin": "https://m.pet-friends.co.kr"
    }

    response = requests.get(url, params=params, headers=headers)
    response.raise_for_status()
    json_data = response.json()
    return json_data['data']['data']['contents']

def extract_keywords(product_name, keywords):
    return [k for k in keywords if k in product_name]

def make_purchase_url(product_id):
    return f"https://m.pet-friends.co.kr/product/detail/{product_id}"

def main():
    client = MongoClient("mongodb://192.168.0.180:27017/")
    db = client['shop']
    collection = db['products']

    keywords = ["관절", "헤어볼", "변냄새 감소", "치아", "피모관리"]

    products = fetch_products()

    for p in products:
        product_doc = {
            "productId": p['productId'],
            "productName": p['productName'],
            "price": p.get('discountApplyPrice') or p.get('sellingPrice'),
            "imageUrl": p['topImageUrl'],
            "keywords": extract_keywords(p['productName'], keywords),
            "category": "사료/간식",
            "purchase_url": make_purchase_url(p['productId'])  # 구매 링크 추가
        }

        collection.update_one(
            {"productId": product_doc["productId"]},
            {"$set": product_doc},
            upsert=True
        )
        print(f"저장 완료: {product_doc['productName']}")

if __name__ == "__main__":
    main()
