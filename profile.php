<?php
session_start();

// ถ้ายังไม่ได้ล็อกอินให้กลับไปหน้า login
if (!isset($_SESSION['Username'])) {
    header("Location: login.html");
    exit();
}

// ดึงข้อมูลผู้ใช้จาก session
$user = $_SESSION['Username'];

// ตั้งค่าการเชื่อมต่อ DB
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "ai";

$con = new mysqli($servername, $username, $password, $dbname);
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

$conn = $con; 

// ------------------ ดึงประวัติการรีวิวของผู้ใช้คนนี้ ------------------
$reviews      = [];
$currentUser  = $_SESSION['Username'];

$sql_reviews = "
    SELECT 
        r.rating,
        r.comment,
        r.created_at,
        a.name AS ai_name
    FROM reviews r
    JOIN aitools a ON r.ai_id = a.AI_id
    WHERE r.username = ?
    ORDER BY r.created_at DESC
";

$stmt_reviews = $con->prepare($sql_reviews);
if ($stmt_reviews) {
    $stmt_reviews->bind_param("s", $currentUser);
    $stmt_reviews->execute();
    $result_reviews = $stmt_reviews->get_result();
    while ($row = $result_reviews->fetch_assoc()) {
        $reviews[] = $row;
    }
    $stmt_reviews->close();
}

// ---------- ถ้ามีการกดปุ่มบันทึก (จากปากกา) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['field'], $_POST['value'])) {

    $field = $_POST['field'];           
    $value = trim($_POST['value']);    

    $allowed = ['Name', 'Surname', 'Email', 'Username', 'Date', 'Password'];

    if (in_array($field, $allowed, true)) {

        $sqlUpdate = "UPDATE member SET $field = ? WHERE Username = ?";

        $stmt = $con->prepare($sqlUpdate);
        $stmt->bind_param("ss", $value, $user);
        $stmt->execute();
        $stmt->close();

        if ($field === 'Username') {
            $_SESSION['Username'] = $value;
            $user                 = $value;
        }
    }

    header("Location: profile.php");
    exit();
}

// ----------------- อัปโหลดรูปโปรไฟล์ -----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {

        $fileTmp  = $_FILES['profile_image']['tmp_name'];
        $fileName = $_FILES['profile_image']['name'];

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {

            $newName = $user . '_' . time() . '.' . $ext;

            $uploadDir = 'uploads/';

            $destPath = $uploadDir . $newName;

            if (move_uploaded_file($fileTmp, $destPath)) {

                $sqlImg = "UPDATE member SET profile_image = ? WHERE Username = ?";
                $stmtImg = $con->prepare($sqlImg);
                $stmtImg->bind_param("ss", $destPath, $user);
                $stmtImg->execute();
                $stmtImg->close();
            }
        }
    }

    header("Location: profile.php");
    exit();
}


// ---------- ดึงข้อมูลจาก DB มาแสดง ----------
$sql  = "SELECT * FROM member WHERE Username = ? LIMIT 1";
$stmt = $con->prepare($sql);
$stmt->bind_param("s", $user);
$stmt->execute();
$result = $stmt->get_result();
$data   = $result->fetch_assoc();
$stmt->close();

$cat_sql    = "SELECT id, name FROM categories ORDER BY name";
$cat_result = $con->query($cat_sql);

// ------------------ ดึงรายการโปรดของสมาชิก ------------------
$fav_username = $con->real_escape_string($user);

$fav_sql = "
    SELECT aitools.AI_id, aitools.name, aitools.image
    FROM favorites
    INNER JOIN aitools ON favorites.AI_id = aitools.AI_id
    WHERE favorites.username = '{$fav_username}'
";

$fav_result = $con->query($fav_sql);

?>


<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>โปรไฟล์ของฉัน | The AI Directory</title>
    <link rel="stylesheet" href="profile.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- ---------------- TOP BAR ---------------- -->
<div class="topbar">

    <div class="left-group">
        <div class="title-text">The AI Directory</div>

        <div class="menu dropdown">
            <span class="dropdown-toggle">ประเภทของ AI ▼</span>

            <div class="dropdown-content">
                <a href="index.php" class="dropdown-item">ทั้งหมด</a>

                <?php while ($cat = $cat_result->fetch_assoc()): ?>
                    <a href="index.php?category=<?php echo $cat['id']; ?>"
                       class="dropdown-item">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div class="right-menu">
        <a href="profile.php" class="username-box">
            <?php echo htmlspecialchars($user); ?>
        </a>

        <a href="logout.php" class="logout-btn">ออกจากระบบ</a>
    </div>

</div>

<!-- --------------- PROFILE CONTENT --------------- -->

<div class="profile-container">
    
    <div class="profile-card">
        <div class="title">ข้อมูลส่วนตัวของคุณ</div>

            <form method="post" enctype="multipart/form-data" class="avatar-wrapper">
                <?php
                    $avatarPath = !empty($data['profile_image'])
                        ? $data['profile_image']
                        : 'images/default_avatar.jpg';  
                ?>

                <img src="<?php echo htmlspecialchars($avatarPath); ?>" class="avatar">

                <input
                    type="file"
                    name="profile_image"
                    id="profile_image_input"
                    accept="image/*"
                    style="display:none"
                >

                <button
                    type="button"
                    class="avatar-edit"
                    onclick="document.getElementById('profile_image_input').click();"
                >
                    📷
                </button>

        <input type="hidden" name="update_avatar" value="1">
    </form>

        <div class="info-section">

            <!-- ชื่อ -->
            <form method="post" class="info-row">
                <label>ชื่อ</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Name']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Name']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Name">
            </form>

            <!-- นามสกุล -->
            <form method="post" class="info-row">
                <label>นามสกุล</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Surname']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Surname']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Surname">
            </form>

            <!-- อีเมล -->
            <form method="post" class="info-row">
                <label>อีเมล</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Email']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Email']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Email">
            </form>

            <!-- ชื่อผู้ใช้ -->
            <form method="post" class="info-row">
                <label>ชื่อผู้ใช้</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Username']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Username']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Username">
            </form>

            <!-- วัน/เดือน/ปีเกิด -->
            <form method="post" class="info-row">
                <label>วัน/เดือน/ปีเกิด</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Date']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Date']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Date">
            </form>

            <!-- รหัสผ่าน -->
            <form method="post" class="info-row">
                <label>รหัสผ่าน</label>
                <div class="value">
                    <span class="display-text">
                        <?= htmlspecialchars($data['Password']); ?>
                    </span>
                    <input type="text" name="value" class="edit-input"
                           value="<?= htmlspecialchars($data['Password']); ?>">
                </div>
                <button type="button" class="edit-btn" onclick="toggleEdit(this)">✎</button>
                <input type="hidden" name="field" value="Password">
            </form>

        </div>
    </div>

    <!-- ฝั่งขวา : ประวัติการรีวิว -->
    <div class="review-section">
        <h2 class="review-title">ประวัติการรีวิวของคุณ</h2>

        <?php if (!empty($reviews)): ?>
            <?php 
            $i = 0;
            foreach ($reviews as $rev): 
                $i++;
                // สลับสีฟ้า/ม่วงให้ดูน่ารัก ๆ
                $cardClass = ($i % 2 === 1) ? 'review-card blue' : 'review-card purple';
            ?>
                <div class="<?php echo $cardClass; ?>">
                    <div class="review-date">
                        วันที่ <?php echo date('j F Y', strtotime($rev['created_at'])); ?>
                    </div>

                    <div class="review-ai">
                        คุณได้รีวิว <span><?php echo htmlspecialchars($rev['ai_name']); ?></span>
                    </div>

                    <div class="review-rating">
                        คุณให้คะแนน :
                        <span class="stars">
                            <?php
                            // แปลง rating เป็นดาว ★
                            $r = (int)$rev['rating'];
                            echo str_repeat('⭐', $r) . str_repeat('☆', 5 - $r);
                            ?>
                        </span>
                    </div>

                    <div class="review-comment-label">ข้อความรีวิวของคุณ :</div>
                    <div class="review-comment">
                        <?php echo nl2br(htmlspecialchars($rev['comment'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-review">ยังไม่มีประวัติการรีวิว</p>
        <?php endif; ?>
    </div>

    <!-- ฝั่งขวาสุด : รายการโปรด -->
    <div class="favorite-section">
        <div class="favorite-header">รายการโปรดของคุณ</div>

        <?php if ($fav_result && $fav_result->num_rows > 0): ?>
            <?php while ($fav = $fav_result->fetch_assoc()): ?>
                <div class="favorite-item">
                    <div class="favorite-left">
                        <img src="images/<?php echo htmlspecialchars($fav['image']); ?>"
                             class="favorite-image">
                        <span class="favorite-name">
                            <?php echo htmlspecialchars($fav['name']); ?>
                        </span>
                    </div>

                    <a href="detail.php?id=<?php echo $fav['AI_id']; ?>" class="fav-detail-btn">
                        ดูรายละเอียด
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-fav">ยังไม่มีรายการโปรด</p>
        <?php endif; ?>
    </div>

</div>

<!-- JS สำหรับปากกาแก้ไขโปรไฟล์ -->
<script>
function toggleEdit(button) {
    const row = button.closest('.info-row');
    if (!row) return;

    const input = row.querySelector('.edit-input');
    const span  = row.querySelector('.display-text');

    if (!row.classList.contains('editing')) {
        row.classList.add('editing');
        if (input) {
            input.focus();
            const val = input.value;
            input.value = "";
            input.value = val;
        }
    } else {
        row.submit();
    }
}
</script>

<!-- JS เมนู dropdown ด้านบน -->
<script>
document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.querySelector(".dropdown-toggle");
    const menu   = document.querySelector(".dropdown-content");

    if (toggle && menu) {
        toggle.addEventListener("click", (e) => {
            e.stopPropagation();
            menu.classList.toggle("show");
        });

        document.addEventListener("click", () => {
            menu.classList.remove("show");
        });

        menu.addEventListener("click", (e) => {
            e.stopPropagation();
        });
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('profile_image_input');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                this.closest('form').submit();
            }
        });
    }
});
</script>

</body>
</html>
