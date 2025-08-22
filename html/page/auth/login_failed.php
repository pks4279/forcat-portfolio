<!-- /var/www/html/page/auth/login_failed.php -->
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <title>로그인 오류</title>
  <style>
    body {
      background-color: #fdf6f6;
      font-family: sans-serif;
      text-align: center;
      padding-top: 100px;
    }
    .card {
      display: inline-block;
      background-color: white;
      padding: 2em;
      border-radius: 16px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    h2 {
      color: #e74c3c;
    }
    p {
      margin-top: 1em;
      font-size: 1.1em;
    }
    a {
      display: inline-block;
      margin-top: 2em;
      text-decoration: none;
      background-color: #3498db;
      color: white;
      padding: 0.5em 1.5em;
      border-radius: 8px;
    }
  </style>
</head>
<body>
  <div class="card">
    <h2>⚠️ 로그인 실패</h2>
    <p>이 이메일은 이미 <strong>{{ provider }}</strong> 로그인으로 가입되어 있습니다.</p>
    <p>해당 로그인 방식으로 다시 시도해주세요.</p>
    <a href="/">메인으로 돌아가기</a>
  </div>
</body>
</html>
