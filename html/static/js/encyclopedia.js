// /static/js/encyclopedia.js

document.addEventListener('DOMContentLoaded', () => {
    const articleGrid = document.getElementById('articleGrid');
    const searchInput = document.getElementById('searchInput');
    const filterButtonsContainer = document.getElementById('filterButtons');
    const paginationControls = document.getElementById('paginationControls');
    const initialDataScript = document.getElementById('initial-article-data');

    let currentArticles = [];
    let currentPage = 1;
    let totalPages = 1;
    let currentSearchQuery = '';
    let currentCategoryFilter = 'all';

    if (initialDataScript) {
        try {
            const initialData = JSON.parse(initialDataScript.textContent);
            currentArticles = initialData.articles;
            currentPage = initialData.currentPage;
            totalPages = initialData.totalPages;
            currentSearchQuery = initialData.initialSearchQuery || '';
            currentCategoryFilter = initialData.initialCategoryFilter || 'all';

            searchInput.value = currentSearchQuery;
            filterButtonsContainer.querySelectorAll('.filter-btn').forEach(btn => {
                if (btn.dataset.category === currentCategoryFilter) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

        } catch (e) {
            console.error("초기 아티클 데이터 파싱 오류:", e);
        }
    }

    function renderArticles(articlesToRender) {
        articleGrid.innerHTML = '';
        if (articlesToRender.length === 0) {
            articleGrid.innerHTML = '<p style="text-align: center; color: #555; font-size: 1.2em; padding: 20px;">검색 결과가 없습니다. 😿</p>';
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
                window.location.href = `article_detail.php?id=${encodeURIComponent(article.id)}`;
            });
            articleGrid.appendChild(articleCard);
        });
    }

    function renderPaginationControls() {
        paginationControls.innerHTML = '';

        // '처음' 버튼
        const firstButton = document.createElement('a');
        firstButton.href = '#';
        firstButton.classList.add('page-link', 'first-last-page-link');
        firstButton.textContent = '처음';
        if (currentPage <= 1) {
            firstButton.classList.add('disabled');
        }
        firstButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1) {
                goToPage(1);
            }
        });
        paginationControls.appendChild(firstButton);

        // '이전' 버튼 (새로운 클래스 'nav-page-link' 추가)
        const prevButton = document.createElement('a');
        prevButton.href = '#';
        prevButton.classList.add('page-link', 'nav-page-link'); // <-- 여기 추가
        prevButton.textContent = '이전';
        if (currentPage <= 1) {
            prevButton.classList.add('disabled');
        }
        prevButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1) {
                goToPage(currentPage - 1);
            }
        });
        paginationControls.appendChild(prevButton);

        // 페이지 번호 버튼 (기존과 동일)
        const pageRange = 2;
        let startPage = Math.max(1, currentPage - pageRange);
        let endPage = Math.min(totalPages, currentPage + pageRange);

        if (totalPages > 5) {
            if (currentPage <= pageRange) {
                endPage = Math.min(totalPages, 1 + (pageRange * 2));
            } else if (currentPage + pageRange >= totalPages) {
                startPage = Math.max(1, totalPages - (pageRange * 2));
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const pageLink = document.createElement('a');
            pageLink.href = '#';
            pageLink.classList.add('page-link');
            pageLink.textContent = i;
            if (i === currentPage) {
                pageLink.classList.add('active');
            }
            pageLink.addEventListener('click', (e) => {
                e.preventDefault();
                goToPage(i);
            });
            paginationControls.appendChild(pageLink);
        }

        // '다음' 버튼 (새로운 클래스 'nav-page-link' 추가)
        const nextButton = document.createElement('a');
        nextButton.href = '#';
        nextButton.classList.add('page-link', 'nav-page-link'); // <-- 여기 추가
        nextButton.textContent = '다음';
        if (currentPage >= totalPages) {
            nextButton.classList.add('disabled');
        }
        nextButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages) {
                goToPage(currentPage + 1);
            }
        });
        paginationControls.appendChild(nextButton);

        // '마지막' 버튼
        const lastButton = document.createElement('a');
        lastButton.href = '#';
        lastButton.classList.add('page-link', 'first-last-page-link');
        lastButton.textContent = '마지막';
        if (currentPage >= totalPages) {
            lastButton.classList.add('disabled');
        }
        lastButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages) {
                goToPage(totalPages);
            }
        });
        paginationControls.appendChild(lastButton);
    }

    // 새로운 데이터를 서버로부터 가져오는 함수 (변화 없음)
    async function fetchData(page, category, search) {
        const params = new URLSearchParams();
        params.append('page', page);
        if (category && category !== 'all') {
            params.append('category', category);
        }
        if (search) {
            params.append('search', search);
        }

        try {
            const response = await fetch(`encyclopedia.php?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();

            currentArticles = data.articles;
            currentPage = data.currentPage;
            totalPages = data.totalPages;

            renderArticles(currentArticles);
            renderPaginationControls();

            const newUrl = new URL(window.location.origin + window.location.pathname);
            newUrl.searchParams.set('page', currentPage);
            if (currentCategoryFilter !== 'all') {
                newUrl.searchParams.set('category', currentCategoryFilter);
            } else {
                newUrl.searchParams.delete('category');
            }
            if (currentSearchQuery) {
                newUrl.searchParams.set('search', currentSearchQuery);
            } else {
                 newUrl.searchParams.delete('search');
            }
            window.history.pushState({ page: currentPage, category: currentCategoryFilter, search: currentSearchQuery }, '', newUrl.toString());


        } catch (error) {
            console.error('데이터를 가져오는 중 오류 발생:', error);
            articleGrid.innerHTML = '<p style="text-align: center; color: #ef4444; font-size: 1.2em; padding: 20px;">데이터를 불러오는데 실패했습니다. 😿</p>';
            paginationControls.innerHTML = '';
        }
    }

    function goToPage(page) {
        currentPage = page;
        fetchData(currentPage, currentCategoryFilter, currentSearchQuery);
    }

    searchInput.addEventListener('input', () => {
        currentSearchQuery = searchInput.value.toLowerCase();
        currentPage = 1;
        fetchData(currentPage, currentCategoryFilter, currentSearchQuery);
    });

    filterButtonsContainer.addEventListener('click', e => {
        if (e.target.classList.contains('filter-btn')) {
            const clickedCategory = e.target.dataset.category;

            const currentActive = document.querySelector('.filter-btn.active');
            if (currentActive) currentActive.classList.remove('active');

            e.target.classList.add('active');

            currentCategoryFilter = clickedCategory;
            currentPage = 1;
            fetchData(currentPage, currentCategoryFilter, currentSearchQuery);
        }
    });

    window.addEventListener('popstate', (event) => {
        const state = event.state;
        if (state) {
            currentPage = state.page || 1;
            currentCategoryFilter = state.category || 'all';
            currentSearchQuery = state.search || '';

            searchInput.value = currentSearchQuery;
            filterButtonsContainer.querySelectorAll('.filter-btn').forEach(btn => {
                if (btn.dataset.category === currentCategoryFilter) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            fetchData(currentPage, currentCategoryFilter, currentSearchQuery);
        }
    });

    renderArticles(currentArticles);
    renderPaginationControls();
});