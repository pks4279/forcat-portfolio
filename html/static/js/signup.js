/* /var/www/backend/app/js/signup.js 
*/
document.getElementById('signupForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = this.querySelector('.submit-btn');
    btn.textContent = 'ForCat 가족 등록 중...';
    btn.disabled = true;
    
    setTimeout(() => {
        alert('환영합니다! ForCat 가족이 되신 것을 축하드려요! 🎉');
        btn.textContent = '💖 ForCat 가족 되기';
        btn.disabled = false;
    }, 2000);
});


/*
회원가입 시
이름, 연락처, 이메일(id), 집주소, 닉네임, 이메일인증하기,  
*/