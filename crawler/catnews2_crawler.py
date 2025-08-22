import requests
from bs4 import BeautifulSoup
import pymongo
import re
import time
import datetime

# MongoDB 연결
client = pymongo.MongoClient("mongodb://192.168.0.180:27017/")
db = client["catdb"]
collection = db["catnews_net"]

# 크롤링할 URL
url = "https://www.catnews.net/bbs/board.php?bo_table=G103&wr_id=2127"

# 크롤링할 URL의 wr_id (예시)
wr_id = url.split("wr_id=")[-1]

print(f"\nAttempting to crawl post {wr_id}: {url}")

try:
    # 요청 보내기, 리디렉션 허용 및 타임아웃 설정
    response = requests.get(url, timeout=10, allow_redirects=True)
    response.raise_for_status()  # HTTP 오류 발생 시 예외 처리

    # 404 에러 처리 (해당 페이지가 없을 경우)
    if response.status_code == 404:
        print(f"❗ Post {wr_id} does not exist. Skipping.")
    elif response.status_code == 200:
        # BeautifulSoup을 사용하여 HTML 파싱
        soup = BeautifulSoup(response.content, 'html.parser')

        # 제목 추출
        title_tag = soup.find('title')
        title = title_tag.get_text(strip=True) if title_tag else "No Title"

        # 본문 내용 추출
        content = soup.find('div', class_='view-content')

        if content:
            text_content = content.find_all(['p', 'ul', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'])
            clean_text = ""

            for item in text_content:
                item_text = item.get_text(strip=True)
                if any(keyword in item_text for keyword in ["광고", "이벤트"]):  # 불필요한 텍스트 필터링
                    continue
                clean_text += item_text + "\n"

            clean_text = re.sub(r'\s*\n\s*', '\n', clean_text)
            clean_text = re.sub(r'[^\S\n]+', ' ', clean_text)
            clean_text = re.sub(r'\.(?=\s*[A-Za-z가-힣0-9])', '.\n', clean_text)
            clean_text = clean_text.strip()

            # 이미지 URL 추출
            images = content.find_all('img')
            image_urls = []
            for img in images:
                img_url = img.get('src')
                if img_url:
                    if img_url.startswith('//'):
                        img_src = 'https:' + img_url
                    elif img_url.startswith('/'):
                        parsed_url = requests.utils.urlparse(response.url)
                        base_url = f"{parsed_url.scheme}://{parsed_url.netloc}"
                        img_src = base_url + img_url
                    elif not img_url.startswith('http'):
                        img_src = requests.utils.urljoin(response.url, img_url)
                    else:
                        img_src = img_url
                    image_urls.append(img_src)

            # 데이터 구조 생성
            data = {
                "wr_id": wr_id,
                "title": title,
                "text": clean_text,
                "summary": clean_text[:100],  # 본문 첫 100자 요약
                "category": "관리",  # 카테고리, 필요한 경우 수정
                "images": image_urls,
                "crawled_at": datetime.datetime.now()
            }

            # MongoDB에 해당 게시물 존재 여부 확인 후 삽입
            existing_doc = collection.find_one({"wr_id": wr_id})

            if existing_doc:
                print(f"ℹ️ Post {wr_id} already exists in the database. Skipping.")
            else:
                result = collection.insert_one(data)
                print(f"✅ Post {wr_id} data saved to MongoDB. Data ID: {result.inserted_id}")

        else:
            print(f"Post {wr_id}: Could not find content element ('div.view-content'). Please check the webpage structure.")

    else:
        print(f"Post {wr_id}: Web page request failed! Status code: {response.status_code}")

except requests.exceptions.HTTPError as http_err:
    print(f"❗ Post {wr_id} HTTP error occurred: {http_err} (Status code: {http_err.response.status_code})")
except requests.exceptions.ConnectionError as conn_err:
    print(f"❗ Post {wr_id} connection error occurred: {conn_err}")
except requests.exceptions.Timeout as timeout_err:
    print(f"❗ Post {wr_id} request timed out: {timeout_err}")
except requests.exceptions.RequestException as req_err:
    print(f"❗ Post {wr_id} unknown request error occurred: {req_err}")
except Exception as e:
    print(f"❗ Post {wr_id} unknown error during crawling or processing: {e}")

time.sleep(1)

client.close()
print("\n--- Crawling and database operations complete ---")