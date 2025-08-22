<?php
function decode_jwt_unsafe($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}

$jwt = $_COOKIE['access_token'] ?? '';
$data = decode_jwt_unsafe($jwt);
$email = $data['sub'] ?? null;

$cats = [];
$logged_in = false;

if ($email) {
    $logged_in = true;
    $env = parse_ini_file('/var/www/backend/.env');
    $host = $env['POSTGRES_HOST'];
    $port = $env['POSTGRES_PORT'];
    $db   = $env['POSTGRES_DB'];
    $user = $env['POSTGRES_USER'];
    $pass = $env['POSTGRES_PASSWORD'];
    $dsn  = "pgsql:host=$host;port=$port;dbname=$db";

    try {
        $pdo = new PDO($dsn, $user, $pass);  
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT id FROM \"users\" WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($userRow) {
            $userId = $userRow['id'];
            $stmt = $pdo->prepare("SELECT * FROM cats WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $userId]);
            $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        echo "<p><strong>DB ERROR:</strong> " . $e->getMessage() . "</p>";
        echo "<p><strong>DSN:</strong> $dsn</p>";
        echo "<p><strong>User:</strong> $user</p>";
    }
}
?>

<?php include '../../common/header.php'; ?>

<?php ob_start(); ?>
<link rel="stylesheet" href="/static/css/manage-cats.css">
<?php $styles = ob_get_clean(); ?>

<?php ob_start(); ?>
<main class="main">
    <section class="page-header">
        <h1>내 고양이 관리</h1>
        <button class="add-cat-btn" onclick="openModal()">+ 새 고양이 추가</button>
    </section>

    <section class="cat-list">
        <?php if (!empty($cats)): ?>
            <?php foreach ($cats as $cat): ?>
            <div class="cat-card">
            <?php
                $img_url = $cat['profile_image']
                    ? "http://192.168.0.180:5000/" . ltrim($cat['profile_image'], '/')
                    : "/static/img/default-cat.png";
                ?>
                <img src="<?= htmlspecialchars($img_url) ?>"
                    alt="<?= htmlspecialchars($cat['name'] ?? '이름 없음') ?>" class="cat-card-img">

                <div class="cat-card-content">
                    <h3><?= htmlspecialchars($cat['name'] ?? '이름 없음') ?></h3>
                    <ul class="cat-info">
                        <li><strong>품종:</strong> <?= htmlspecialchars($cat['breed'] ?? '정보 없음') ?></li>
                        <li><strong>생일:</strong> <?= isset($cat['birth_date']) ? htmlspecialchars(date('Y-m-d', strtotime($cat['birth_date']))) : '정보 없음' ?></li>
                        <li><strong>성별:</strong> <?= htmlspecialchars($cat['gender'] ?? '정보 없음') ?></li>
                        <li><strong>몸무게:</strong> <?= isset($cat['weight']) ? htmlspecialchars($cat['weight']) . 'kg' : '정보 없음' ?></li>
                    </ul>
                    <button type="button" class="edit-btn"
    onclick='editCat(<?= $cat['id'] ?>, <?= json_encode($cat['name'] ?? '') ?>, <?= json_encode($cat['breed'] ?? '') ?>, <?= json_encode($cat['birth_date'] ?? '') ?>, <?= json_encode($cat['gender'] ?? '') ?>, <?= json_encode($cat['weight'] ?? '') ?>, <?= json_encode($cat['profile_image'] ?? '') ?>)'>수정</button>

                    <form action="/page/cats/del_cat.php" method="POST" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                        <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                        <button type="submit" class="delete-btn">삭제</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>등록된 고양이가 없습니다.</p>
        <?php endif; ?>
    </section>

    <!-- 고양이 추가/수정 모달 -->
    <div class="modal-overlay" id="catModal">
        <div class="modal-content">
            <?php if ($logged_in): ?>
            <div class="modal-header">
                <h2 id="modalTitle">새 고양이 추가</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>

            <form id="catForm" enctype="multipart/form-data">
                <input type="hidden" name="cat_id" id="catId">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="catName">이름</label>
                        <input type="text" id="catName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="catBreed">품종</label>
                        <input type="text" id="catBreed" name="breed">
                    </div>
                    <div class="form-group">
                        <label for="catBirthday">생일</label>
                        <input type="date" id="catBirthday" name="birth_date">
                    </div>
                    <div class="form-group">
                        <label for="catGender">성별</label>
                        <select id="catGender" name="gender" required>
                            <option value="암컷">암컷</option>
                            <option value="수컷">수컷</option>
                            <option value="암컷 (중성화)">암컷 (중성화)</option>
                            <option value="수컷 (중성화)">수컷 (중성화)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="catWeight">몸무게 (kg)</label>
                        <input type="number" id="catWeight" name="weight" step="0.1">
                    </div>
                    <div class="form-group full-width">
                        <label for="catPhoto">사진 업로드</label>
                        <input type="file" id="catPhoto" name="profile_image_file" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="submit-btn">저장하기</button>
                </div>
            </form>
            <?php else: ?>
            <div class="modal-header">
                <h2>로그인 후 이용 가능합니다</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php $content = ob_get_clean(); ?>

<?php ob_start(); ?>
<script>
    function openModal() {
        const modal = document.getElementById('catModal');
        const form = document.getElementById('catForm');
        if (form) {
            form.reset();
            form.setAttribute("data-mode", "add");  // ✅ 추가 모드 설정
            document.getElementById('catId').value = '';
            document.getElementById('modalTitle').textContent = '새 고양이 추가';
        }
        modal.style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('catModal').style.display = 'none';
    }

    function editCat(id, name, breed, birth_date, gender, weight, profile_image) {
        const modal = document.getElementById('catModal');
        const form = document.getElementById('catForm');

        form.setAttribute("data-mode", "edit");  // ✅ 수정 모드 설정
        document.getElementById('modalTitle').textContent = '고양이 수정';
        document.getElementById('catId').value = id;
        document.getElementById('catName').value = name;
        document.getElementById('catBreed').value = breed;
        document.getElementById('catBirthday').value = birth_date;
        document.getElementById('catGender').value = gender;
        document.getElementById('catWeight').value = weight;

        modal.style.display = 'flex';
    }

    document.getElementById("catForm").addEventListener("submit", async function (e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const mode = form.getAttribute("data-mode");

        const apiUrl = mode === "edit"
            ? "http://192.168.0.180:5000/api/edit-cat"
            : "http://192.168.0.180:5000/api/add-cat";

        try {
            const res = await fetch(apiUrl, {
                method: "POST",
                credentials: "include",
                body: formData
            });

            const result = await res.json();
            if (res.ok) {
                alert(mode === "edit" ? "수정되었습니다!" : "고양이가 등록되었습니다!");
                location.href = "/page/cats/manage-cats.php";
            } else {
                alert(result.error || "요청 실패");
            }
        } catch (err) {
            console.error("요청 중 오류 발생:", err);
            alert("서버 오류가 발생했습니다.");
        }
    });
</script>
<?php $scripts = ob_get_clean(); ?>

<?php include '../../common/footer.php'; ?>
