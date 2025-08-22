<?php
// 파일 위치 예시: /var/www/html/page/encyclopedia.php
include '../../common/header.php'; // 경로는 header.php 위치에 따라 조정
?>

<link rel="stylesheet" href="/static/css/encyclopedia.css">

<main class="main">
    <div class="page-header">
        <h1>고양이 백과 📚</h1>
        <p>고양이에 대한 모든 것을 알아보세요</p>
    </div>

    <div class="search-filter-section">
        <input type="search" id="searchInput" placeholder="고양이 품종, 건강 정보 등 검색...">
        <div class="filter-buttons" id="filterButtons">
            <button class="filter-btn active" data-category="all">전체</button>
            <button class="filter-btn" data-category="품종">품종</button>
            <button class="filter-btn" data-category="건강">건강</button>
            <button class="filter-btn" data-category="행동">행동</button>
            <button class="filter-btn" data-category="관리">관리</button>
        </div>
    </div>

    <div class="article-grid" id="articleGrid">
        <!-- 아티클 카드가 여기에 동적으로 추가됩니다 -->
    </div>
</main>

<script>
    const articles = [
        {
            title: '코리안 숏헤어',
            category: '품종',
            summary: '한국의 대표적인 고양이로, 튼튼하고 적응력이 뛰어납니다.',
            image: 'https://images.unsplash.com/photo-1518791841217-8f162f1e1131?q=80&w=870&auto=format&fit=crop'
        },
        {
            title: '페르시안',
            category: '품종',
            summary: '우아하고 차분한 성격의 장모종 고양이입니다.',
            image: 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?q=80&w=843&auto=format&fit=crop'
        },
        {
            title: '샴 (Siamese)',
            category: '품종',
            summary: '푸른 눈과 독특한 포인트 컬러가 매력적인 사교적인 고양이입니다.',
            image: 'https://images.unsplash.com/photo-1529778873920-4da4926a72c2?q=80&w=736&auto=format&fit=crop'
        },
        {
            title: '고양이 필수 예방접종',
            category: '건강',
            summary: '고양이의 건강을 지키기 위해 꼭 필요한 예방접종 종류와 시기.',
            image: 'https://images.unsplash.com/photo-1573865526739-10659fec78a5?q=80&w=715&auto=format&fit=crop'
        },
        {
            title: '스크래칭 행동의 이해',
            category: '행동',
            summary: '고양이가 스크래치를 하는 이유와 올바른 스크래쳐 제공 방법.',
            image: 'https://images.unsplash.com/photo-1548802673-380ab8ebc7b7?q=80&w=735&auto=format&fit=crop'
        },
        {
            title: '올바른 사료 선택법',
            category: '관리',
            summary: '연령과 건강 상태에 맞는 최적의 고양이 사료를 고르는 팁.',
            image: 'https://images.unsplash.com/photo-1571091718767-18b5b1457add?q=80&w=872&auto=format&fit=crop'
        },
        {
            title: '고양이 화장실 관리',
            category: '관리',
            summary: '깨끗한 화장실 유지를 위한 팁과 모래 종류별 장단점.',
            image: 'https://images.unsplash.com/photo-1592194991134-939c8a894545?q=80&w=764&auto=format&fit=crop'
        },
        {
            title: '고양이 꾹꾹이의 비밀',
            category: '행동',
            summary: '고양이가 꾹꾹이를 하는 이유와 그 의미에 대해 알아봅니다.',
            image: 'https://images.unsplash.com/photo-1561948955-570b270e7c36?q=80&w=601&auto=format&fit=crop'
        },
        {
            title: '고양이 구토의 원인',
            category: '건강',
            summary: '단순한 헤어볼부터 질병의 신호까지, 구토의 다양한 원인.',
            image: 'https://images.unsplash.com/photo-1533738363-b7f9aef128ce?q=80&w=735&auto=format&fit=crop'
        }
    ];

    const articleGrid = document.getElementById('articleGrid');
    const searchInput = document.getElementById('searchInput');
    const filterButtonsContainer = document.getElementById('filterButtons');

    function renderArticles(articlesToRender) {
        articleGrid.innerHTML = '';
        if (articlesToRender.length === 0) {
            articleGrid.innerHTML = '<p>검색 결과가 없습니다. 😿</p>';
            return;
        }

        articlesToRender.forEach(article => {
            const articleCard = document.createElement('div');
            articleCard.className = 'article-card';
            articleCard.innerHTML = `
                <img src="${article.image}" alt="${article.title}" class="article-img">
                <div class="article-content">
                    <span class="article-category">${article.category}</span>
                    <h3 class="article-title">${article.title}</h3>
                    <p class="article-summary">${article.summary}</p>
                </div>
            `;
            articleCard.addEventListener('click', () => {
                alert(`'${article.title}' 아티클은 준비 중입니다! 🐱`);
            });
            articleGrid.appendChild(articleCard);
        });
    }

    function filterAndSearch() {
        const searchTerm = searchInput.value.toLowerCase();
        const activeCategory = document.querySelector('.filter-btn.active').dataset.category;

        const filteredArticles = articles.filter(article => {
            const matchesCategory = activeCategory === 'all' || article.category === activeCategory;
            const matchesSearch = article.title.toLowerCase().includes(searchTerm) || article.summary.toLowerCase().includes(searchTerm);
            return matchesCategory && matchesSearch;
        });

        renderArticles(filteredArticles);
    }

    searchInput.addEventListener('keyup', filterAndSearch);

    filterButtonsContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('filter-btn')) {
            document.querySelector('.filter-btn.active').classList.remove('active');
            e.target.classList.add('active');
            filterAndSearch();
        }
    });

    window.onload = () => renderArticles(articles);
</script>

<?php
include '../../common/footer.php';
?>
