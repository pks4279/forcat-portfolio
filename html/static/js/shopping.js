document.addEventListener('DOMContentLoaded', () => {
    const productDataScript = document.getElementById('product-data');
    let products = [];

    function displayMessage(message, type = "info") {
        // 메시지 중복 방지
        const existingMsg = document.querySelector('.message-box');
        if (existingMsg) existingMsg.remove();

        const msg = document.createElement('div');
        msg.className = 'message-box';
        msg.style.textAlign = 'center';
        msg.style.padding = '20px';
        msg.style.marginTop = '20px';
        msg.style.borderRadius = '8px';
        msg.style.fontSize = '1.1em';
        msg.style.color = type === 'error' ? '#cc0000' : '#3185a5';
        msg.style.backgroundColor = type === 'error' ? '#ffe0e0' : '#e6f7ff';
        msg.style.border = type === 'error' ? '1px solid #ffb3b3' : '1px solid #99d6f2';
        // productGrid 바로 위에 삽입
        if (productGrid) productGrid.parentNode.insertBefore(msg, productGrid);
        msg.textContent = message;
    }

    if (productDataScript) {
        try {
            const data = JSON.parse(productDataScript.textContent);
            if (data && data.error) {
                console.error("상품 데이터 로드 오류:", data.message);
                displayMessage("상품을 불러오는 데 실패했습니다. 😔", "error");
            } else {
                products = data;
            }
        } catch (e) {
            console.error("JSON 파싱 오류: shopping.js", e);
            displayMessage("상품 데이터를 처리하는 중 오류가 발생했습니다. 😔", "error");
        }
    } else {
        displayMessage("상품 데이터가 없습니다. 😟", "error");
    }

    const productGrid = document.getElementById('productGrid');
    const searchInput = document.getElementById('searchInput');
    const filterButtonsContainer = document.getElementById('filterButtons');
    const paginationControls = document.getElementById('paginationControls');

    let currentPage = 1;
    const itemsPerPage = 12;

    function renderProducts(productsToRender) {
        if (!productGrid) return;
        productGrid.innerHTML = '';

        if (productsToRender.length === 0) {
            productGrid.innerHTML = '<p>찾으시는 상품이 없습니다. 😿</p>';
            paginationControls.innerHTML = '';
            return;
        }

        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const currentItems = productsToRender.slice(startIndex, endIndex);

        currentItems.forEach(product => {
            const card = document.createElement('div');
            card.className = 'product-card';  // 수정: article-card → product-card
            card.innerHTML = `
                <img src="${product.image}" alt="${product.name}" class="product-img"
                    onerror="this.onerror=null;this.src='https://placehold.co/400x400/CCCCCC/333333?text=이미지없음';">
                <div class="product-content">
                    <span class="article-category">${product.category}</span>
                    <h3 class="product-name">${product.name}</h3>
                    <p class="product-price">${product.price.toLocaleString()}원</p>
                    <button class="action-btn btn-buy" data-id="${product.id}">바로 구매</button>
                </div>
            `;
            productGrid.appendChild(card);
        });

        // 이벤트 위임으로 변경 가능 (성능 개선)
        document.querySelectorAll('.btn-buy').forEach(button => {
            button.addEventListener('click', e => {
                const id = e.target.dataset.id;
                window.location.href = `/page/etc/checkout.php?id=${id}`;
            });
        });

        renderPaginationControls(productsToRender.length);
    }

    function renderPaginationControls(totalItems) {
        if (!paginationControls) return;
        paginationControls.innerHTML = '';
        const totalPages = Math.ceil(totalItems / itemsPerPage);

        if (totalPages <= 1) return;

        const createButton = (label, page, disabled = false, active = false, className = '') => {
            const btn = document.createElement('a');
            btn.href = '#';
            btn.className = `page-link ${className}`;
            if (active) btn.classList.add('active');
            if (disabled) btn.classList.add('disabled');
            btn.textContent = label;
            if (!disabled) {
                btn.addEventListener('click', e => {
                    e.preventDefault();
                    currentPage = page;
                    filterAndSearch();
                });
            }
            return btn;
        };

        paginationControls.appendChild(createButton('처음', 1, currentPage === 1, false, 'first-last-page-link'));
        paginationControls.appendChild(createButton('이전', currentPage - 1, currentPage === 1, false, 'nav-page-link'));

        const pageRange = 2;
        const start = Math.max(1, currentPage - pageRange);
        const end = Math.min(totalPages, currentPage + pageRange);

        for (let i = start; i <= end; i++) {
            paginationControls.appendChild(createButton(i, i, false, i === currentPage));
        }

        paginationControls.appendChild(createButton('다음', currentPage + 1, currentPage === totalPages, false, 'nav-page-link'));
        paginationControls.appendChild(createButton('마지막', totalPages, currentPage === totalPages, false, 'first-last-page-link'));
    }

    function filterAndSearch() {
        if (!searchInput) return;
        const searchTerm = searchInput.value.toLowerCase();
        const activeBtn = document.querySelector('.filter-btn.active');
        const category = activeBtn ? activeBtn.dataset.category : 'all';

        const filtered = products.filter(p => {
            const matchCategory = category === 'all' || p.category === category;
            const matchSearch = p.name.toLowerCase().includes(searchTerm);
            return matchCategory && matchSearch;
        });

        renderProducts(filtered);
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            currentPage = 1;
            filterAndSearch();
        });
    }

    if (filterButtonsContainer) {
        filterButtonsContainer.addEventListener('click', e => {
            if (e.target.classList.contains('filter-btn')) {
                document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
                e.target.classList.add('active');
                currentPage = 1;
                filterAndSearch();
            }
        });
    }

    renderProducts(products);
});
