document.addEventListener('DOMContentLoaded', () => {
    const articleDataScript = document.getElementById('article-data');
    if (!articleDataScript) {
        console.error('article-data 스크립트 태그가 없습니다.');
        return;
    }

    let article;
    try {
        article = JSON.parse(articleDataScript.textContent);
    } catch (e) {
        console.error('JSON 파싱 오류:', e);
        return;
    }

    if (!article) {
        document.querySelector('.main').innerHTML = '<h1>존재하지 않는 아티클입니다. 😿</h1>';
        return;
    }

    document.title = `${article.title} - Forcat`;

    document.getElementById('articleCategory').textContent = article.category;
    document.getElementById('articleTitle').textContent = article.title;

    const imagesContainer = document.getElementById('articleImages');
    imagesContainer.innerHTML = '';

    // 이미지 처리
    if (Array.isArray(article.images) && article.images.length > 0) {
        if (article.images.length === 1) {
            // 이미지 1개면 그냥 보여줌
            const img = document.createElement('img');
            img.src = article.images[0];
            img.alt = article.title;
            img.className = 'article-main-image';
            img.loading = 'lazy';
            imagesContainer.appendChild(img);
        } else {
            // 슬라이드 구조 만들기
            imagesContainer.classList.add('article-images-container');

            const wrapper = document.createElement('div');
            wrapper.className = 'article-images-wrapper';

            article.images.forEach((src) => {
                if (typeof src === 'string' && src.trim() !== '') {
                    const img = document.createElement('img');
                    img.src = src;
                    img.alt = article.title;
                    img.className = 'article-main-image';
                    img.loading = 'lazy';
                    wrapper.appendChild(img);
                }
            });

            const prevBtn = document.createElement('button');
            prevBtn.className = 'slide-btn prev';
            prevBtn.textContent = '‹';

            const nextBtn = document.createElement('button');
            nextBtn.className = 'slide-btn next';
            nextBtn.textContent = '›';

            imagesContainer.appendChild(prevBtn);
            imagesContainer.appendChild(nextBtn);
            imagesContainer.appendChild(wrapper);

            let currentIndex = 0;

            function updateSlide() {
                const containerWidth = imagesContainer.clientWidth;
                wrapper.style.transform = `translateX(-${currentIndex * containerWidth}px)`;
                prevBtn.disabled = currentIndex === 0;
                nextBtn.disabled = currentIndex === article.images.length - 1;
            }

            prevBtn.addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    updateSlide();
                }
            });

            nextBtn.addEventListener('click', () => {
                if (currentIndex < article.images.length - 1) {
                    currentIndex++;
                    updateSlide();
                }
            });

            window.addEventListener('resize', updateSlide);

            updateSlide();
        }
    }

    // 텍스트 필드
    const articleTextDiv = document.getElementById('articleText');
    if (article.text) {
        articleTextDiv.textContent = article.text;
        articleTextDiv.style.display = 'block';
    } else {
        articleTextDiv.style.display = 'none';
    }

    // HTML content
    document.getElementById('articleContent').innerHTML = article.content;
});
