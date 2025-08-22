<!-- common/header.php -->
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>ForCat</title>
    <link rel="stylesheet" href="/static/css/common.css">
    <link rel="stylesheet" href="/static/css/index.css">
    <link rel="stylesheet" href="/static/css/chatbot.css">
</head>
<body>
    <header class="header">
        <nav class="nav">
            <a href="/index.php" class="logo">
                <img src="/static/img/forcatlogo.png" alt="Forcat 로고"
                     style="width: 50px; height: auto; border-radius: 50%; object-fit: cover; margin-bottom: 5px;">
                ForCat
            </a>

            <ul class="nav-menu">
                <li><a href="/index.php">Home</a></li>
                <li><a href="/page/cats/manage-cats.php">My Cat</a></li>
                <li><a href="/page/community/community.php">Community</a></li>
                <li><a href="/page/main/calendar.php">Schedule</a></li>
            </ul>

            <!-- ✅ 로그인 상태에 따라 동적으로 채워질 영역 -->
            <div class="user-menu" id="userMenu">
                <span id="nickname">로그인 확인 중...</span>
                <button class="logout-btn" onclick="location.href='/page/auth/login.php'">로그인</button>
            </div>
        </nav>
    </header>

    <!-- ✅ 로그인 상태 확인용 JS -->
    <script src="/static/js/header.js?v=3"></script>
    <main class="main">
