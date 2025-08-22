#!/usr/bin/env python3
import requests
import pymongo
import datetime
from googletrans import Translator  # ← 요거 꼭 필요함

# MongoDB 연결
client = pymongo.MongoClient("mongodb://192.168.0.180:27017/")
db = client["catdb"]
collection = db["catnews_net"]

# Google Translate 객체 생성
translator = Translator()

# The Cat API 설정
headers = {
    "x-api-key": "live_PYf7zTV7Gq50gFXlYuN5ohARlwIQE0y7vESs9ChTUGvsAMUSoi6Ie4M4TS7wPArn"
}
url = "https://api.thecatapi.com/v1/breeds"

response = requests.get(url, headers=headers)
breeds = response.json()

for i, breed in enumerate(breeds):
    title = breed.get("name", "No Title")  # 영어 이름
    original_text = breed.get("description", "No Description")  # 영어 설명

    # Google Translate 사용해 한국어 번역
    try:
        translated_text = translator.translate(original_text, src="en", dest="ko").text
        translated_name = translator.translate(title, src="en", dest="ko").text
    except Exception as e:
        print(f"❗ 번역 실패 - {title}: {e}")
        translated_text = original_text
        translated_name = title

    summary = translated_text[:100]
    images = []

    image_data = breed.get("image", {})
    image_url = image_data.get("url")
    if image_url:
        images.append(image_url)

    data = {
        "wr_id": 1000 + i,
        "title": translated_name,  #  이름
        "text": translated_text,  # 번역된 설명
        "summary": summary,
        "category": "품종",
        "images": images,
        "crawled_at": datetime.datetime.now()
    }

    if not collection.find_one({"wr_id": 1000 + i}):
        collection.insert_one(data)
        print(f"✅ 저장됨: {translated_name} ({title})")
    else:
        print(f"⚠️ 이미 존재함: {translated_name} ({title})")

client.close()
