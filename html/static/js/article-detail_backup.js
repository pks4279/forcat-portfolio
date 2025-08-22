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
    document.getElementById('articleMeta').textContent = `작성자: ${article.author} | 작성일: ${article.date}`;

    const imagesContainer = document.getElementById('articleImages');
    imagesContainer.innerHTML = '';
    if (Array.isArray(article.images) && article.images.length > 0) {
        article.images.forEach(src => {
            if (src && typeof src === 'string') {
                const img = document.createElement('img');
                img.src = src;
                img.alt = article.title;
                img.className = 'article-main-image';
                img.loading = 'lazy';
                imagesContainer.appendChild(img);
            }
        });
    }

    // text 필드 출력 (일반 텍스트, 줄바꿈 유지)
    const articleTextDiv = document.getElementById('articleText');
    if (article.text) {
        articleTextDiv.textContent = article.text;
        articleTextDiv.style.display = 'block';
    } else {
        articleTextDiv.style.display = 'none';
    }

    // content (HTML)
    document.getElementById('articleContent').innerHTML = article.content;
});