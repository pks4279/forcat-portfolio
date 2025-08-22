// /static/js/community.js

document.addEventListener('DOMContentLoaded', () => {
    const postList = document.getElementById('postList');
    const filterButtonsContainer = document.getElementById('filterButtons');
    const paginationControls = document.getElementById('paginationControls');
    const initialDataScript = document.getElementById('initial-post-data'); // PHP에서 초기 데이터를 삽입하는 스크립트 태그

    let currentPage = 1;
    let totalPages = 1;
    let currentCategoryFilter = 'all';

    // --- 🚩 초기 데이터 로드 (페이지 첫 로드 시 PHP에서 전달된 데이터) ---
    // PHP에서 주입한 JSON 데이터를 파싱하여 초기 상태 설정
    if (initialDataScript) {
        try {
            const initialData = JSON.parse(initialDataScript.textContent);
            // console.log("초기 로드 데이터:", initialData); // 초기 데이터 확인용 로그
            
            currentPage = initialData.currentPage;
            totalPages = initialData.totalPages;
            currentCategoryFilter = initialData.initialCategoryFilter || 'all';

            // 초기 필터 버튼 활성화 상태 설정
            filterButtonsContainer.querySelectorAll('.filter-btn').forEach(btn => {
                if (btn.dataset.category === currentCategoryFilter) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            // 초기 게시물 렌더링
            renderPosts(initialData.posts);
            renderPaginationControls();

        } catch (e) {
            console.error("❌ 초기 게시물 데이터 파싱 오류 (initial-post-data 스크립트 태그 확인):", e);
            postList.innerHTML = '<tr><td colspan="6" class="text-center no-posts-message error-message">초기 데이터를 불러오는데 실패했습니다. (JS 파싱 오류)</td></tr>';
        }
    } else {
        console.error("❌ initial-post-data 스크립트 태그를 찾을 수 없습니다. PHP 파일 확인 필요.");
        postList.innerHTML = '<tr><td colspan="6" class="text-center no-posts-message error-message">페이지 초기화 스크립트가 없습니다. (PHP 문제)</td></tr>';
    }


    // --- 게시물을 HTML 테이블에 렌더링하는 함수 ---
    function renderPosts(postsToRender) {
        postList.innerHTML = ''; // 기존 게시물 지우기

        if (!postsToRender || postsToRender.length === 0) {
            postList.innerHTML = '<tr><td colspan="6" class="text-center no-posts-message">게시글이 없습니다. 😿</td></tr>';
            return;
        }

        postsToRender.forEach(post => {
            const row = document.createElement('tr');
            row.dataset.category = post.category || ''; 
            
            // 날짜 포맷팅: 백엔드 API 응답의 created_at 필드명과 일치해야 함
            let formattedDate = '-';
            try {
                if (post.created_at) {
                    // ISO 8601 형식 문자열 (예: "2023-07-24T10:30:00Z")을 Date 객체로 변환
                    const date = new Date(post.created_at);
                    if (!isNaN(date.getTime())) { // 유효한 날짜인지 확인
                        formattedDate = date.getFullYear() + '-' 
                                      + String(date.getMonth() + 1).padStart(2, '0') + '-' 
                                      + String(date.getDate()).padStart(2, '0') + ' ' 
                                      + String(date.getHours()).padStart(2, '0') + ':' 
                                      + String(date.getMinutes()).padStart(2, '0');
                    } else {
                        console.warn("유효하지 않은 created_at 형식:", post.created_at);
                    }
                }
            } catch (e) {
                console.error("날짜 파싱 중 예외 발생:", e);
            }

            // 각 필드명은 백엔드 API의 JSON 응답 키와 정확히 일치해야 함
            row.innerHTML = `
                <td class="text-center">${post.view_count || 0}</td>
                <td class="text-center">[${post.category || '기타'}]</td>
                <td class="post-title">
                    <a href="/page/community/post-view.php?post_id=${encodeURIComponent(post.id || '')}">
                        ${post.title || '제목 없음'}
                        ${post.comment_count > 0 ? `(${post.comment_count})` : ''}
                    </a>
                </td>
                <td class="text-center">${post.author || '익명'}</td>
                <td class="text-center">${formattedDate}</td>
                <td class="text-center">${post.like_count || 0}</td>
            `;
            postList.appendChild(row);
        });
    }

    // --- 페이지네이션 컨트롤을 렌더링하는 함수 ---
    function renderPaginationControls() {
        paginationControls.innerHTML = ''; // 기존 페이지네이션 버튼 지우기

        // '처음' 버튼
        const firstButton = document.createElement('a');
        firstButton.href = '#';
        firstButton.classList.add('page-btn', 'first-last-page-btn');
        firstButton.textContent = '처음';
        if (currentPage <= 1) {
            firstButton.classList.add('disabled');
        }
        firstButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1 && !firstButton.classList.contains('disabled')) {
                goToPage(1);
            }
        });
        paginationControls.appendChild(firstButton);

        // '이전' 버튼
        const prevButton = document.createElement('a');
        prevButton.href = '#';
        prevButton.classList.add('page-btn', 'nav-page-btn'); 
        prevButton.textContent = '이전';
        if (currentPage <= 1) {
            prevButton.classList.add('disabled');
        }
        prevButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1 && !prevButton.classList.contains('disabled')) {
                goToPage(currentPage - 1);
            }
        });
        paginationControls.appendChild(prevButton);

        // 페이지 번호 버튼 (현재 페이지 기준 좌우 2페이지 표시)
        const pageRange = 2; 
        let startPage = Math.max(1, currentPage - pageRange);
        let endPage = Math.min(totalPages, currentPage + pageRange);

        if (totalPages > (pageRange * 2 + 1)) {
            if (currentPage <= pageRange) { 
                endPage = Math.min(totalPages, 1 + (pageRange * 2));
            } else if (currentPage + pageRange >= totalPages) { 
                startPage = Math.max(1, totalPages - (pageRange * 2));
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const pageLink = document.createElement('a');
            pageLink.href = '#';
            pageLink.classList.add('page-btn'); 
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

        // '다음' 버튼
        const nextButton = document.createElement('a');
        nextButton.href = '#';
        nextButton.classList.add('page-btn', 'nav-page-btn'); 
        nextButton.textContent = '다음';
        if (currentPage >= totalPages) {
            nextButton.classList.add('disabled');
        }
        nextButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages && !nextButton.classList.contains('disabled')) {
                goToPage(currentPage + 1);
            }
        });
        paginationControls.appendChild(nextButton);
        
        // '마지막' 버튼
        const lastButton = document.createElement('a');
        lastButton.href = '#';
        lastButton.classList.add('page-btn', 'first-last-page-btn');
        lastButton.textContent = '마지막';
        if (currentPage >= totalPages) {
            lastButton.classList.add('disabled');
        }
        lastButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages && !lastButton.classList.contains('disabled')) {
                goToPage(totalPages);
            }
        });
        paginationControls.appendChild(lastButton);
    }

    // --- 새로운 데이터를 서버로부터 AJAX로 가져오는 함수 ---
    async function fetchData(page, category) {
        const params = new URLSearchParams();
        params.append('page', page);
        if (category && category !== 'all') {
            params.append('category', category);
        }

        try {
            // PHP에서 AJAX 요청임을 감지하도록 'X-Requested-With' 헤더 추가
            const response = await fetch(`/page/community.php?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest' 
                }
            });
            
            if (!response.ok) { // HTTP 상태 코드가 200이 아니면 오류 처리
                throw new Error(`HTTP error! status: ${response.status} - ${response.statusText}`);
            }
            
            const data = await response.json(); // JSON 응답 파싱
            // console.log("AJAX로 받은 데이터:", data); // AJAX 응답 데이터 확인용 로그

            renderPosts(data.posts); 
            currentPage = data.currentPage;
            totalPages = data.totalPages;
            renderPaginationControls(); 

            // 브라우저 URL 업데이트 (뒤로가기/앞으로가기 가능하게)
            const newUrl = new URL(window.location.origin + window.location.pathname);
            newUrl.searchParams.set('page', currentPage);
            if (currentCategoryFilter !== 'all') {
                newUrl.searchParams.set('category', currentCategoryFilter);
            } else {
                newUrl.searchParams.delete('category'); 
            }
            window.history.pushState({ page: currentPage, category: currentCategoryFilter }, '', newUrl.toString());

        } catch (error) {
            console.error('❌ 데이터를 가져오는 중 오류 발생:', error);
            postList.innerHTML = '<tr><td colspan="6" class="text-center no-posts-message error-message">게시물을 불러오는데 실패했습니다. 네트워크 또는 서버 오류.</td></tr>';
            paginationControls.innerHTML = ''; 
        }
    }

    // --- 특정 페이지로 이동하는 함수 ---
    function goToPage(page) {
        currentPage = page; 
        fetchData(currentPage, currentCategoryFilter); 
    }

    // --- 필터 버튼 클릭 시 이벤트 처리 ---
    filterButtonsContainer.addEventListener('click', e => {
        if (e.target.classList.contains('filter-btn')) {
            const clickedCategory = e.target.dataset.category;

            // 이미 활성화된 버튼의 active 클래스 제거
            const currentActive = document.querySelector('.filter-btn.active');
            if (currentActive) currentActive.classList.remove('active');

            // 클릭된 버튼에 active 클래스 추가
            e.target.classList.add('active');

            currentCategoryFilter = clickedCategory; 
            currentPage = 1; // 필터가 바뀌면 항상 1페이지부터 시작
            fetchData(currentPage, currentCategoryFilter);
        }
    });

    // --- 브라우저 뒤로가기/앞으로가기 버튼 처리 (popstate 이벤트) ---
    window.addEventListener('popstate', (event) => {
        const state = event.state;
        if (state) { // history.pushState로 저장된 state가 있을 경우
            currentPage = state.page || 1;
            currentCategoryFilter = state.category || 'all';

            // URL 파라미터를 기반으로 필터 버튼 활성화 상태 업데이트
            filterButtonsContainer.querySelectorAll('.filter-btn').forEach(btn => {
                if (btn.dataset.category === currentCategoryFilter) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            // 데이터 다시 불러오기
            fetchData(currentPage, currentCategoryFilter);
        } else { // 초기 상태로 돌아갈 경우 (예: 페이지 직접 접속)
            // 기본값으로 재설정하고 다시 데이터를 가져옵니다.
            fetchData(1, 'all'); 
            filterButtonsContainer.querySelector('.filter-btn.active')?.classList.remove('active');
            filterButtonsContainer.querySelector('[data-category="all"]')?.classList.add('active');
        }
    });
});