import requests
from bs4 import BeautifulSoup
import pymongo
import re
import time
import datetime

client = pymongo.MongoClient("mongodb://192.168.0.180:27017/")
db = client["catdb"]
collection = db["catnews_net"]

start_id = 1789  
end_id = 1977 

keywords = [
    "바로가기", "구입하러가기", "구독신청 클릭", "정기구독", "사러가기",
    "야옹이 신문", "원아 작가", "지구정복", "지친 내 영혼에 고양이가 찾아 와 위로를 건네주었다."
]

# Only the specific required parameter for "나루 고양이 상식"
REQUIRED_STX_PARAM = '&stx=%EB%82%98%EB%A3%A8+%EA%B3%A0%EC%96%91%EC%9D%B4+%EC%83%81%EC%8B%9D'

for wr_id in range(start_id, end_id + 1):
    # Construct the URL with the exact required sfl and stx parameter from the start
    # This ensures we are always requesting the "나루 고양이 상식" filtered version of the page.
    initial_url = f'https://www.catnews.net/bbs/board.php?bo_table=G103&wr_id={wr_id}&sfl=wr_subject{REQUIRED_STX_PARAM}'

    print(f"\nAttempting to crawl post {wr_id}: {initial_url}")

    try:
        # Request the page, allow redirects, and set a timeout
        # Using stream=True and iter_content to handle large responses more carefully if needed,
        # but primarily focus on initial GET behavior.
        response = requests.get(initial_url, timeout=10, allow_redirects=True)
        response.raise_for_status() # Raise an HTTPError for bad responses (4xx or 5xx)

        # --- CRITICAL FILTERING STEP: Verify the final URL ---
        # If the final URL does NOT contain the exact required parameter, skip this post.
        # This catches cases where the website redirects or ignores the parameter.
        if REQUIRED_STX_PARAM not in response.url:
            print(f"⏩ Post {wr_id}: Skipping because the final URL ({response.url}) does NOT contain the required parameter '{REQUIRED_STX_PARAM}'.")
            continue # Skip to the next wr_id

        # If the status code is 404, the post genuinely doesn't exist.
        if response.status_code == 404:
            print(f"❗ Post {wr_id} does not exist. Skipping.")
            continue

        if response.status_code == 200:
            soup = BeautifulSoup(response.content, 'html.parser')

            title_tag = soup.find('title')
            if title_tag:
                title = title_tag.get_text(strip=True)
            else:
                title = "No Title"

            content = soup.find('div', class_='view-content')

            if content:
                text_content = content.find_all(['p', 'ul', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'])
                clean_text = ""

                for item in text_content:
                    item_text = item.get_text(strip=True)
                    if any(keyword in item_text for keyword in keywords):
                        continue
                    clean_text += item_text + "\n"

                clean_text = re.sub(r'\s*\n\s*', '\n', clean_text)
                clean_text = re.sub(r'[^\S\n]+', ' ', clean_text)
                clean_text = re.sub(r'\.(?=\s*[A-Za-z가-힣0-9])', '.\n', clean_text)
                clean_text = clean_text.strip()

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

                data = {
                    "wr_id": wr_id,
                    "title": title,
                    "text": clean_text,
                    "summary": clean_text[:100],  # text 첫 100자만 요약으로 저장
                    "category": "관리",  # 만약 분류 정보 없으면 기본값으로 넣기
                    "images": image_urls,
                    "crawled_at": datetime.datetime.now()
                }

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
