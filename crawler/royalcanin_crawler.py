import requests
from bs4 import BeautifulSoup
import pymongo
import re
import datetime

# MongoDB 클라이언트 연결
client = pymongo.MongoClient("mongodb://192.168.0.180:27017/")
db = client["catdb"]
collection = db["catnews_net"]

# URL 정의
url = "https://www.royalcanin.com/kr/cats/health-and-wellbeing/how-to-help-your-cat-lose-weight"

# 페이지 요청 및 파싱
response = requests.get(url)

# 응답 상태 코드 확인
if response.status_code != 200:
    print(f"페이지 요청 실패! 응답 코드: {response.status_code}")
else:
    soup = BeautifulSoup(response.text, 'html.parser')

    # 제목 추출
    title = soup.find('h1').get_text(strip=True)

    # 여러 텍스트 추출하기 (예: 여러 div, p 태그의 텍스트를 추출)
    texts = []
    content_divs = soup.find_all('div', {'data-qa': 'content-blocks-content'})  # 해당 클래스 이름을 수정해서 여러 텍스트 추출
    for div in content_divs:
        paragraph_tags = div.find_all('p')  # p 태그로 분리된 텍스트 추출
        for p in paragraph_tags:
            texts.append(p.get_text(strip=True))

    # 텍스트가 비어 있지 않도록 필터링
    clean_text = "\n".join([text for text in texts if text.strip() != ""])

    # 이미지 URLs 추출하기 (하나만 가져오기)
    image_urls = []
    img_tags = soup.find_all('img')
    if img_tags:
        first_img_url = img_tags[0].get('src')  # 첫 번째 이미지 URL만 추출
        if first_img_url:
            image_urls.append(first_img_url)

    # 게시물 고유 ID (예시로 URL을 기반으로)
    wr_id = re.search(r"([a-zA-Z0-9_-]+)$", url).group(0)

    # 데이터 삽입용 dictionary 생성
    data = {
        "wr_id": wr_id,
        "title": title,
        "text": clean_text,  # 여러 텍스트를 합친 본문
        "summary": clean_text[:100],  # text 첫 100자만 요약으로 저장
        "category": "건강",  # 만약 분류 정보 없으면 기본값으로 넣기
        "images": image_urls,  # 첫 번째 이미지 URL만 저장
        "crawled_at": datetime.datetime.now()
    }

    # MongoDB에 데이터 삽입
    try:
        collection.insert_one(data)
        print("크롤링한 데이터를 MongoDB에 성공적으로 저장했습니다.")
    except Exception as e:
        print("데이터 삽입 중 에러 발생:", e)
