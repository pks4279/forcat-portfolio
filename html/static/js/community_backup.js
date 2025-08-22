document.addEventListener("DOMContentLoaded", function () {
    const backendUrl = "http://192.168.0.180:5000"; // 실제 백엔드 주소로 변경 필요
    let currentCategory = ''; // 현재 선택된 카테고리 상태

    // URL에서 페이지 번호와 카테고리를 읽어오는 함수
    function getUrlParams() {
        const params = new URLSearchParams(window.location.search);
        return {
            page: parseInt(params.get('page')) || 1, // 'page' 파라미터 없으면 1로 기본값
            category: params.get('category') || '' // 'category' 파라미터 없으면 빈 문자열
        };
    }

    // URL에 페이지 번호와 카테고리를 설정하는 함수
    function setUrlParams(page, category) {
        const params = new URLSearchParams();
        if (page && page !== 1) { // 1페이지는 URL에서 생략 가능
            params.set('page', page);
        }
        if (category) {
            params.set('category', category);
        }
        // URL을 변경하지만 페이지를 다시 로드하지 않음
        window.history.pushState({ page, category }, '', `?${params.toString()}`);
    }

    async function fetchPosts(page = 1, category = '') {
        const tableBody = document.getElementById('postTableBody');
        const paginationContainer = document.getElementById('pagination');
        tableBody.innerHTML = `<tr><td colspan="6" class="text-center no-posts-message">게시물을 불러오는 중...</td></tr>`;
        paginationContainer.innerHTML = ''; // 페이지네이션 초기화

        try {
            let url = `${backendUrl}/api/community?page=${page}`;
            if (category) {
                url += `&category=${encodeURIComponent(category)}`;
            }

            // ✅ JWT 쿠키 전송 포함
            const response = await fetch(url, { credentials: 'include' });
            const data = await response.json();

            if (response.ok) {
                displayPosts(data.posts);
                displayPagination(data.pagination);
                setUrlParams(page, category); // ✅ 게시물 로드 성공 후 URL 업데이트
            } else {
                tableBody.innerHTML = `<tr><td colspan="6" class="text-center error-message">${data.error || '게시물 불러오기 실패'}</td></tr>`;
                console.error('Failed to fetch posts:', data.error);
                // 로그인 필요 오류 처리 (예시)
                if (response.status === 401) { // Unauthorized
                    alert('로그인이 필요합니다.');
                    location.href = '/page/auth/login.php';
                }
            }
        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center error-message">게시물을 불러오는 중 오류 발생: ${error.message} (네트워크 오류 또는 서버 응답 없음)</td></tr>`;
            console.error('Error fetching posts:', error);
            alert('네트워크 연결 또는 서버 문제로 게시물을 불러올 수 없습니다. 다시 시도해주세요.');
        }

        // 활성 필터 버튼 업데이트
        document.querySelectorAll('.filter-btn').forEach(btn => {
            if (btn.dataset.category === category) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }

    function displayPosts(posts) {
        const tableBody = document.getElementById('postTableBody');
        tableBody.innerHTML = ''; // 기존 내용 지우기

        if (posts.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center no-posts-message">아직 게시물이 없습니다.</td></tr>`;
            return;
        }

        posts.forEach(post => {
            const row = `
                <tr>
                    <td class="text-center">${post.view_count}</td>
                    <td>${post.category}</td>
                    <td class="post-title"><a href="/page/community/post-view.php?post_id=${post.id}">${post.title}</a></td>
                    <td>${post.author}</td>
                    <td class="text-center">${new Date(post.created_at).toLocaleDateString()}</td>
                    <td class="text-center">${post.likes}</td>
                </tr>
            `;
            tableBody.insertAdjacentHTML('beforeend', row);
        });
    }

    function displayPagination(pagination) {
        const paginationContainer = document.getElementById('pagination');
        paginationContainer.innerHTML = ''; // 기존 페이지네이션 지우기

        const { current_page, total_pages, has_prev, has_next } = pagination;

        // "처음" 버튼
        if (current_page > 1) {
            paginationContainer.insertAdjacentHTML('beforeend', `<a href="#" class="page-btn first-last-page-btn" data-page="1">처음</a>`);
        } else {
            paginationContainer.insertAdjacentHTML('beforeend', `<span class="page-btn disabled first-last-page-btn">처음</span>`);
        }

        // "이전" 버튼
        if (has_prev) {
            paginationContainer.insertAdjacentHTML('beforeend', `<a href="#" class="page-btn nav-page-btn" data-page="${current_page - 1}">이전</a>`);
        } else {
            paginationContainer.insertAdjacentHTML('beforeend', `<span class="page-btn disabled nav-page-btn">이전</span>`);
        }

        // 페이지 번호 버튼
        // 현재 페이지 주변 5개 페이지 번호 표시 (예: current_page=10 이면 8,9,10,11,12)
        const startPage = Math.max(1, current_page - 2);
        const endPage = Math.min(total_pages, current_page + 2);

        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === current_page ? 'active' : '';
            paginationContainer.insertAdjacentHTML('beforeend', `<a href="#" class="page-btn ${activeClass}" data-page="${i}">${i}</a>`);
        }

        // "다음" 버튼
        if (has_next) {
            paginationContainer.insertAdjacentHTML('beforeend', `<a href="#" class="page-btn nav-page-btn" data-page="${current_page + 1}">다음</a>`);
        } else {
            paginationContainer.insertAdjacentHTML('beforeend', `<span class="page-btn disabled nav-page-btn">다음</span>`);
        }

        // "마지막" 버튼
        if (current_page < total_pages) {
            paginationContainer.insertAdjacentHTML('beforeend', `<a href="#" class="page-btn first-last-page-btn" data-page="${total_pages}">마지막</a>`);
        } else {
            paginationContainer.insertAdjacentHTML('beforeend', `<span class="page-btn disabled first-last-page-btn">마지막</span>`);
        }
    }

    // ✅ 이벤트 위임을 사용하여 페이지네이션 버튼 클릭 처리
    document.getElementById('pagination').addEventListener('click', function (event) {
        const target = event.target;
        if (target.classList.contains('page-btn') && !target.classList.contains('disabled')) {
            event.preventDefault(); // 기본 링크 동작 방지
            const page = parseInt(target.dataset.page);
            if (!isNaN(page)) {
                fetchPosts(page, currentCategory);
            }
        }
    });

    // ✅ 필터 버튼 클릭 처리
    document.getElementById('filterButtons').addEventListener('click', function (event) {
        const target = event.target;
        if (target.classList.contains('filter-btn')) {
            const category = target.dataset.category || ''; // 데이터셋에서 카테고리 가져오기
            currentCategory = category; // 현재 카테고리 상태 업데이트
            fetchPosts(1, currentCategory); // 필터링 시 1페이지부터 다시 시작
        }
    });


    // ✅ 초기 로드 시 URL 파라미터에서 페이지 및 카테고리 상태 읽어와 게시물 로드
    const initialParams = getUrlParams();
    currentCategory = initialParams.category; // 초기 카테고리 설정
    fetchPosts(initialParams.page, initialCategory.category); // 초기 게시물 로드
});