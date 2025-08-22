// my_cat_encyclopedia/static/js/shopping.js

document.addEventListener('DOMContentLoaded', () => {
    const productDataScript = document.getElementById('product-data');
    let products = []; // 모든 상품 데이터를 저장할 배열

    if (productDataScript) {
        try {
            const data = JSON.parse(productDataScript.textContent);
            if (data && data.error) {
                console.error("상품 데이터 로드 오류:", data.message);
                displayMessage("상품을 불러오는 데 실패했습니다. 잠시 후 다시 시도해주세요. 😔", "error");
            } else {
                products = data;
            }
        } catch (e) {
            console.error("JSON 파싱 오류: shopping.js", e);
            displayMessage("상품 데이터를 처리하는 중 오류가 발생했습니다. 😔", "error");
        }
    } else {
        console.warn("경고: 상품 데이터를 담은 <script id=\"product-data\"> 태그를 찾을 수 없습니다.");
        displayMessage("상품 데이터가 없습니다. 😟", "error");
    }

    const productGrid = document.getElementById('productGrid');
    const searchInput = document.getElementById('searchInput');
    const filterButtonsContainer = document.getElementById('filterButtons');

    // 상품을 화면에 렌더링하는 함수
    function renderProducts(productsToRender) {
        productGrid.innerHTML = ''; // 기존 상품 카드 모두 지우기
        if (productsToRender.length === 0) {
            productGrid.innerHTML = '<p style="text-align: center; color: #777; font-size: 1.2em; padding: 20px;">찾으시는 상품이 없습니다. 😿</p>';
            return;
        }

        productsToRender.forEach(product => {
            const productCard = document.createElement('div');
            productCard.className = 'product-card';
            productCard.innerHTML = `
                <img src="${product.image}" alt="${product.name}" class="product-img" onerror="this.onerror=null;this.src='https://placehold.co/400x400/CCCCCC/333333?text=이미지없음';">
                <div class="product-content">
                    <h3 class="product-name">${product.name}</h3>
                    <p class="product-price">${product.price.toLocaleString()}원</p>
                    <div class="product-actions">
                        <button class="action-btn btn-buy" data-id="${product.id}" data-link="${product.purchase_url}">바로 구매</button>
                    </div>
                </div>
            `;
            productGrid.appendChild(productCard);
        });

        // 장바구니 및 구매 버튼에 이벤트 리스너 연결
        document.querySelectorAll('.btn-cart').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = e.target.dataset.id;
                const product = products.find(p => p.id === productId);
                if (product) {
                    alert(`'${product.name}' 상품을 장바구니에 담았습니다! 🛒`);
                    // 실제 장바구니 로직 (예: 세션 저장, DB 저장 등)은 여기에 추가
                }
            });
        });

        document.querySelectorAll('.btn-buy').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = e.target.dataset.id; // 이제 data-id에서 올바른 상품 ID를 가져옵니다.
                // '바로 구매' 클릭 시 'checkout.php' 페이지로 이동
                // 상품 ID를 URL 파라미터로 전달합니다. (경로는 etc/ 폴더 기준)
                window.location.href = `/page/etc/checkout.php?id=${productId}`; 
            });
        });
    }

    // 검색 및 필터링을 수행하는 함수
    function filterAndSearch() {
        const searchTerm = searchInput.value.toLowerCase();
        const activeCategoryButton = document.querySelector('.filter-btn.active');
        const activeCategory = activeCategoryButton ? activeCategoryButton.dataset.category : 'all';

        const filteredProducts = products.filter(product => {
            const matchesCategory = activeCategory === 'all' || product.category === activeCategory;
            const matchesSearch = product.name.toLowerCase().includes(searchTerm);
            return matchesCategory && matchesSearch;
        });

        renderProducts(filteredProducts);
    }

    // 검색 입력 시 이벤트 리스너
    searchInput.addEventListener('input', filterAndSearch);

    // 필터 버튼 클릭 시 이벤트 리스너
    filterButtonsContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('filter-btn')) {
            const currentActive = document.querySelector('.filter-btn.active');
            if (currentActive) {
                currentActive.classList.remove('active');
            }
            e.target.classList.add('active');
            filterAndSearch(); // 필터 변경 후 다시 검색/필터링
        }
    });

    // 초기 로드 시 모든 상품 렌더링
    if (!productDataScript || (productDataScript && !JSON.parse(productDataScript.textContent).error)) {
        renderProducts(products);
    }

    // 사용자에게 메시지를 표시하는 헬퍼 함수
    function displayMessage(message, type = "info") {
        const messageDiv = document.createElement('div');
        messageDiv.style.textAlign = 'center';
        messageDiv.style.padding = '20px';
        messageDiv.style.marginTop = '20px';
        messageDiv.style.borderRadius = '8px';
        messageDiv.style.fontSize = '1.1em';
        if (type === "error") {
            messageDiv.style.backgroundColor = '#ffe0e0';
            messageDiv.style.color = '#cc0000';
            messageDiv.style.border = '1px solid #ffb3b3';
        } else {
            messageDiv.style.backgroundColor = '#e6f7ff';
            messageDiv.style.color = '#3185a5';
            messageDiv.style.border = '1px solid #99d6f2';
        }
        messageDiv.textContent = message;
        productGrid.before(messageDiv); // 상품 그리드 위에 메시지 표시
    }
});
