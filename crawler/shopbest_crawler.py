import requests
from bs4 import BeautifulSoup
from pymongo import MongoClient
from pymongo.errors import BulkWriteError, CollectionInvalid 
from pymongo.operations import UpdateOne 
import datetime
import re 
import time # 요청 간 지연을 위한 time 모듈 추가

# 웹사이트의 기본 URL
BASE_URL = "https://catpre.com"
# 크롤링할 모든 카테고리 맵핑 (카테고리 ID: {"이름", "URL 경로 세그먼트"})
# Catpre.com 웹사이트를 직접 탐색하여 URL에서 카테고리 ID와 경로를 확인했습니다.
CATEGORY_MAP = {
    "001": {"name": "사료/간식", "path_segment": "food"},
    "002": {"name": "모래/화장실", "path_segment": "litter"},
    "003": {"name": "급식기/급수기", "path_segment": "foodstation"},
    "004": {"name": "미용/목욕", "path_segment": "grooming"},
    "005": {"name": "이동장/하우스", "path_segment": "supplies"}, # supplies 경로를 사용
    "006": {"name": "스크래쳐/타워", "path_segment": "supplies"}, # supplies 경로를 사용
    "065": {"name": "장난감", "path_segment": "supplies"}, # 사용자님이 알려주신 장난감 카테고리 (supplies 경로)
    # 필요한 경우 더 많은 카테고리 ID와 경로를 여기에 추가할 수 있습니다.
    # 예: "007": {"name": "의류/액세서리", "path_segment": "accessories"},
    # 예: "008": {"name": "건강관리용품", "path_segment": "healthcare"},
}

def crawl_catpre_products(category_info, offset=0, limit=20):
    """
    Catpre 웹사이트의 POST 요청을 통해 특정 카테고리의 상품 정보를 크롤링합니다.
    응답은 HTML이며 BeautifulSoup으로 파싱합니다.
    """
    category_id = category_info["id"]
    category_name = category_info["name"]
    path_segment = category_info["path_segment"]

    post_url = f"{BASE_URL}/search/html_search_list"
    # Referer URL은 해당 카테고리 페이지의 실제 URL이어야 합니다.
    referer_url = f"{BASE_URL}/category/{path_segment}/{category_id}"
    
    payload = {
        'list_type': 'normal',
        'cate_no': category_id,
        'offset': str(offset),
        'limit': str(limit),
        'order': 'sell_cnt', # 판매량순 정렬
        'is_reorder': '',
        'keyword': '',
        'search_type': '',
        'price_min': '',
        'price_max': '',
        'delivery_group_no': '',
        'brand_no': '',
        'color': '',
        'style': '',
        'tag_id': '',
        'delivery_free_search': '',
        'product_option': '',
        'filter_discount_rate_min': '',
    }

    headers = {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        'Referer': referer_url, # 동적으로 생성된 Referer URL 사용
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
    }

    print(f"DEBUG: POST 요청 전송 - URL: {post_url}, Offset: {offset}, Limit: {limit}, Referer: {headers['Referer']}")
    print(f"DEBUG: Payload: {payload}")

    try:
        response = requests.post(post_url, headers=headers, data=payload, timeout=15)
        response.raise_for_status()

    except requests.exceptions.RequestException as e:
        print(f"POST 요청 중 오류가 발생했습니다 (카테고리 {category_name}, ID: {category_id}): {e}")
        return [], 0

    soup = BeautifulSoup(response.text, 'html.parser')

    product_items = soup.find_all('div', class_='item')

    if not product_items:
        return [], 0 # 상품이 없더라도 총 상품 수는 반환 (이전에는 total_count 반환)

    products_data = []
    
    for item in product_items:
        # 상품 이름 추출: <h3 class="style-itemList-title">
        name_tag = item.find('h3', class_='style-itemList-title')
        product_name = name_tag.text.strip() if name_tag else '이름 없음'

        # --- 카테고리 재분류 로직 (키워드 기반) ---
        # **가장 높은 우선순위: '캣닢쿠션'은 무조건 '장난감'으로 분류**
        if "캣닢쿠션" in product_name:
            assigned_category = "장난감"
            # print(f"상품 '{product_name}' - '캣닢쿠션' 키워드 발견, 카테고리를 '{assigned_category}'(으)로 재분류합니다.")
        # 두 번째 우선순위: '캔'이 포함되어 있으면 '사료/간식'으로 변경
        elif "캔" in product_name:
            assigned_category = "사료/간식"
            # print(f"상품 '{product_name}' - '캔' 키워드 발견, 카테고리를 '{assigned_category}'(으)로 재분류합니다.")
        # 세 번째 우선순위: '모래'가 포함되어 있으면 '모래/화장실'으로 변경
        elif "모래" in product_name:
            assigned_category = "모래/화장실"
            # print(f"상품 '{product_name}' - '모래' 키워드 발견, 카테고리를 '{assigned_category}'(으)로 재분류합니다.")
        # 네 번째 우선순위: '영양제'가 포함되어 있으면 '건강/관리'로 변경
        elif "영양제" in product_name:
            assigned_category = "건강/관리"
            # print(f"상품 '{product_name}' - '영양제' 키워드 발견, 카테고리를 '{assigned_category}'(으)로 재분류합니다.")
        # 위의 키워드 조건에 해당하지 않으면 현재 크롤링 중인 카테고리의 이름 사용
        else:
            assigned_category = category_name # 현재 크롤링 중인 카테고리 이름 사용

        # 상품 이미지 URL 추출: <img src="...">
        img_tag = item.find('img')
        image_url = img_tag.get('src') if img_tag else None
        if image_url and image_url.startswith('//'):
            image_url = 'https:' + image_url
        elif image_url and not image_url.startswith('http') and image_url.startswith('/'):
            image_url = BASE_URL + image_url

        # 상품 가격 추출: <strong class="price">
        price_tag = item.find('strong', class_='price')
        price_text = price_tag.text.strip().replace('원', '').replace(',', '') if price_tag else '0'
        try:
            price = int(price_text)
        except ValueError:
            price = 0

        purchase_url = None
        product_id = None # 상품 고유 ID (MongoDB의 _id와 동일하게 사용)
        
        # <a> 태그의 href 속성에서 링크 추출 및 product_id 추출 시도
        link_from_a = item.find('a', href=True)
        if link_from_a and link_from_a.get('href'):
            relative_path = link_from_a.get('href')
            if relative_path.startswith('/product/'):
                purchase_url = BASE_URL + relative_path
                # /product/13432?11... 에서 13432 추출
                id_match = re.search(r'/product/(\d+)', relative_path)
                if id_match:
                    product_id = id_match.group(1) 

        # onclick 속성에서 링크 추출 및 product_id 추출 시도 (A 태그에서 못 찾았거나)
        if not product_id: 
            onclick_div = item.find('div', class_='style-itemList-info')
            if onclick_div and onclick_div.get('onclick'):
                onclick_js = onclick_div.get('onclick')
                match = re.search(r"location\.href='([^']+)'", onclick_js)
                if match:
                    relative_path_from_js = match.group(1)
                    if relative_path_from_js.startswith('/product/'):
                        if not purchase_url: 
                            purchase_url = BASE_URL + relative_path_from_js
                        id_match = re.search(r'/product/(\d+)', relative_path_from_js)
                        if id_match:
                            product_id = id_match.group(1)

        products_data.append({
            '_id': product_id, # _id 필드를 product_id로 사용 (문자열)
            'productName': product_name, # productName 필드 사용
            'category': assigned_category, # 동적으로 할당된 카테고리 이름 사용
            'price': price,
            'imageUrl': image_url, # imageUrl 필드 사용
            'purchase_url': purchase_url,
            'crawled_at': datetime.datetime.now(),
            'stock_quantity': 10 # 재고 수량을 10으로 고정
        })
    
    # 총 상품 개수 추출 (페이지네이션 판단을 위해 필요)
    total_count_element = soup.find('p', class_='total') 
    total_count = 0
    if total_count_element:
        total_text = total_count_element.text
        match = re.search(r'\d+', total_text) 
        if match:
            total_count = int(match.group(0))

    return products_data, total_count

def insert_products_to_mongodb(products_list):
    """
    크롤링한 상품 리스트를 MongoDB에 삽입합니다.
    _id를 기준으로 upsert(업데이트 또는 삽입)를 수행하여 중복을 방지합니다.
    """
    client = None 
    try:
        client = MongoClient("mongodb://forcat-mongo:27017/")
        
        db = client['shop'] 
        collection = db['products'] 

        if products_list:
            operations = []
            for product in products_list:
                if product.get('_id') and isinstance(product['_id'], str): 
                    operations.append(
                        UpdateOne( 
                            {'_id': product['_id']}, 
                            {'$set': { 
                                'productName': product['productName'],
                                'category': product['category'], # 업데이트 시 카테고리도 변경될 수 있도록 포함
                                'price': product['price'],
                                'imageUrl': product['imageUrl'],
                                'purchase_url': product['purchase_url'],
                                'crawled_at': product['crawled_at'],
                                'stock_quantity': product['stock_quantity'] # 재고 수량 필드 포함
                            }},
                            upsert=True 
                        )
                    )
                else:
                    print(f"경고: 유효한 상품 ID를 추출하지 못하여 상품 '{product.get('productName', '이름 없음')}'을(를) 건너뜁니다.")


            if operations:
                try:
                    result = collection.bulk_write(operations)
                    print(f"MongoDB에 상품 데이터 업데이트/삽입 완료: 삽입 {result.upserted_count}개, 수정 {result.modified_count}개.")
                except BulkWriteError as bwe:
                    print(f"MongoDB BulkWrite 오류 발생: {bwe.details}")
                    print(f"일부 작업은 실패했으나, 성공한 작업도 있을 수 있습니다.")
                
            else:
                print("유효한 상품 ID를 가진 상품 데이터가 없어 삽입/업데이트할 내용이 없습니다.")


        else:
            print("삽입할 상품 데이터가 없습니다.")

    except Exception as e:
        print(f"MongoDB 삽입 중 오류가 발생했습니다: {e}")
    finally:
        if client: 
            client.close()

if __name__ == '__main__':
    print("Catpre.com 모든 카테고리 상품 정보 크롤링 시작 (POST 요청 방식)...")
    
    all_products_from_all_categories = []

    for category_id, info in CATEGORY_MAP.items():
        category_name = info["name"]
        print(f"\n--- 카테고리 '{category_name}' (ID: {category_id}) 크롤링 시작 ---")
        
        current_offset = 0
        page_limit = 20 # 한 번에 가져올 상품 수
        total_items_in_category = -1 

        while True:
            print(f"크롤링 중: 카테고리 '{category_name}', 오프셋 {current_offset}부터 {page_limit}개...")
            products_on_page, count_on_page = crawl_catpre_products(
                category_info={"id": category_id, "name": category_name, "path_segment": info["path_segment"]}, 
                offset=current_offset, 
                limit=page_limit
            )
            
            # 첫 페이지에서 총 상품 개수 파악
            if total_items_in_category == -1: # total_items가 아직 초기화되지 않았다면
                total_items_in_category = count_on_page
                print(f"이 카테고리에는 총 {total_items_in_category}개의 상품이 있습니다.")
                if total_items_in_category == 0:
                    print(f"총 상품 수가 0이므로 카테고리 '{category_name}' 크롤링을 중단합니다.")
                    break

            if not products_on_page:
                print(f"카테고리 '{category_name}'에서 더 이상 크롤링할 상품이 없거나 페이지가 비어 있습니다. 다음 카테고리로 이동합니다.")
                break
            
            all_products_from_all_categories.extend(products_on_page)
            current_offset += len(products_on_page)

            if total_items_in_category != -1 and current_offset >= total_items_in_category:
                print(f"카테고리 '{category_name}'의 모든 상품 크롤링 완료.")
                break
            
            # 가져온 상품 수가 요청한 limit보다 적다면, 마지막 페이지일 가능성이 높음 (total_items가 정확하지 않을 때 대비)
            if len(products_on_page) < page_limit:
                print(f"카테고리 '{category_name}'의 현재 페이지가 마지막 페이지인 것 같습니다. 크롤링을 완료합니다.")
                break
            
            time.sleep(3) # 요청 간 지연을 3초로 유지

    if all_products_from_all_categories:
        print(f"\n총 {len(all_products_from_all_categories)}개의 상품 데이터를 크롤링했습니다.")
        print("크롤링된 모든 데이터를 MongoDB에 삽입합니다...")
        insert_products_to_mongodb(all_products_from_all_categories)
    else:
        print("크롤링된 상품 데이터가 없어 MongoDB에 삽입할 내용이 없습니다.")

    print("\n모든 크롤링 작업 완료.")
