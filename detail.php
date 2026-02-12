<?php
session_start();

if (!isset($_SESSION['Username'])) {
    header("Location: login.html");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$ai_id = (int)$_GET['id'];

$servername   = "localhost";
$username_db  = "root";
$password_db  = "";
$dbname       = "ai";

$con = new mysqli($servername, $username_db, $password_db, $dbname);
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
$con->set_charset("utf8mb4");

// ---------- ดึงข้อมูล AI ----------
$sql = "
    SELECT a.*, c.name AS category_name
    FROM aitools a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.AI_id = $ai_id
    LIMIT 1
";
$result = $con->query($sql);

if ($result->num_rows === 0) {
    echo "ไม่พบข้อมูล AI ที่ต้องการ";
    exit;
}

$tool     = $result->fetch_assoc();
$username = $_SESSION['Username'];
$review_msg = "";

// ---------- ดึงหมวดหมู่สำหรับ dropdown ----------
$cat_sql    = "SELECT id, name FROM categories ORDER BY name";
$cat_result = $con->query($cat_sql);

// --------------------- จัดการ POST: Favorite + ลบรีวิว + เพิ่มรีวิว ---------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) กดเพิ่ม/ลบรายการโปรด
    if (isset($_POST['favorite_action'])) {

        if ($_POST['favorite_action'] === 'add') {

            $fav_stmt = $con->prepare("
                INSERT IGNORE INTO favorites (username, ai_id)
                VALUES (?, ?)
            ");
            $fav_stmt->bind_param("si", $username, $ai_id);
            $fav_stmt->execute();
            $fav_stmt->close();

            header("Location: favorite_added.php?id={$ai_id}");
            exit;

        } elseif ($_POST['favorite_action'] === 'remove') {

            $fav_stmt = $con->prepare("
                DELETE FROM favorites 
                WHERE username = ? AND ai_id = ?
            ");
            $fav_stmt->bind_param("si", $username, $ai_id);
            $fav_stmt->execute();
            $fav_stmt->close();

            header("Location: favorite_removed.php?id={$ai_id}");
            exit;
        }

    // 2) กดลบรีวิว
    } elseif (isset($_POST['delete_review_id'])) {

        $review_id = (int)$_POST['delete_review_id'];

        $del_stmt = $con->prepare("
            DELETE FROM reviews
            WHERE id = ? AND username = ? AND ai_id = ?
        ");
        $del_stmt->bind_param("isi", $review_id, $username, $ai_id);
        $del_stmt->execute();
        $del_stmt->close();

        header("Location: review_removed.php?id={$ai_id}");
        exit;

    // 3) กดเพิ่มรีวิว
    } elseif (isset($_POST['review_comment'])) {

        $rating  = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
        if ($rating < 1 || $rating > 5) {
            $rating = 5;
        }

        $comment = trim($_POST['review_comment']);

        if ($comment !== "") {
            $stmt = $con->prepare("
                INSERT INTO reviews (ai_id, username, rating, comment)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("isis", $ai_id, $username, $rating, $comment);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: review_added.php?id={$ai_id}");
                exit;
            } else {
                $review_msg = "มีปัญหาในการบันทึกรีวิว: " . $con->error;
                $stmt->close();
            }
        } else {
            $review_msg = "กรุณาพิมพ์ข้อความรีวิวก่อนค่ะ";
        }
    }
}

// --------------------- เช็กสถานะ favorite ปัจจุบัน ---------------------
$fav_check = $con->prepare("
    SELECT id FROM favorites
    WHERE username = ? AND ai_id = ?
    LIMIT 1
");
$fav_check->bind_param("si", $username, $ai_id);
$fav_check->execute();
$is_favorite = $fav_check->get_result()->num_rows > 0;
$fav_check->close();

// --------------------- ดึงรีวิวทั้งหมดของ AI ตัวนี้ ---------------------
$reviews   = [];
$rev_sql   = "
    SELECT id, username, rating, comment, created_at
    FROM reviews
    WHERE ai_id = ?
    ORDER BY created_at DESC
";
$rev_stmt = $con->prepare($rev_sql);
$rev_stmt->bind_param("i", $ai_id);
$rev_stmt->execute();
$rev_result = $rev_stmt->get_result();
while ($row = $rev_result->fetch_assoc()) {
    $reviews[] = $row;
}
$rev_stmt->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($tool['name']); ?> | The AI Directory</title>
    <link rel="stylesheet" href="detail.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="topbar">
    <div class="left-group">
        <div class="title-text">The AI Directory</div>

        <div class="menu dropdown">
            <span class="dropdown-toggle">ประเภทของ AI ▼</span>

            <div class="dropdown-content">
                <a href="index.php" class="dropdown-item">ทั้งหมด</a>

                <?php while ($cat = $cat_result->fetch_assoc()): ?>
                    <a href="index.php?category=<?php echo $cat['id']; ?>" class="dropdown-item">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div class="right-menu">
        <a href="profile.php" class="username-box">
            <?php echo htmlspecialchars($_SESSION['Username'] ?? 'Guest'); ?>
        </a>
        <a href="logout.php" class="logout-btn">ออกจากระบบ</a>
    </div>
</div>

<div class="detail-wrapper">
    <div class="detail-card">
        
        <!-- รูป + ชื่อ -->
        <?php if (!empty($tool['image_url'])): ?>
            <div class="ai-image-box">
                <img src="<?php echo htmlspecialchars($tool['image_url']); ?>"
                     alt="<?php echo htmlspecialchars($tool['name']); ?>">
            </div>
        <?php endif; ?>

        <h1 class="ai-name">
            <?php echo htmlspecialchars($tool['name']); ?>
        </h1>

        <?php if (!empty($tool['category_name'])): ?>
            <div class="ai-category">
                หมวดหมู่: <?php echo htmlspecialchars($tool['category_name']); ?>
            </div>
        <?php endif; ?>

        <!-- รายละเอียด -->
        <div class="section">
            <h2>รายละเอียด</h2>
            <p><?php echo nl2br(htmlspecialchars($tool['description'])); ?></p>
        </div>

        <!-- ประวัติ -->
        <div class="section">
            <h2>ประวัติ / ความเป็นมา</h2>
            <p><?php echo nl2br(htmlspecialchars($tool['history'])); ?></p>
        </div>

        <!-- ราคา -->
        <div class="section info-row">
            <span class="label">ราคา / แพ็กเกจ</span>
            <span class="value">
                <?php echo htmlspecialchars($tool['price']); ?>
            </span>
        </div>

        <!-- ลิงก์เว็บ -->
        <?php if (!empty($tool['link'])): ?>
            <div class="section">
                <h2>เว็บไซต์</h2>
                <p><a href="<?php echo htmlspecialchars($tool['link']); ?>" target="_blank">
                    <?php echo htmlspecialchars($tool['link']); ?>
                </a></p>
            </div>
        <?php endif; ?>

        <!-- ปุ่มกลับ + ปุ่มรายการโปรด -->
        <div class="btn-area">
            <a href="index.php" class="back-btn">← กลับหน้ารวม AI</a>
        </div>

        <form method="post" style="margin-top: 10px;">
            <?php if ($is_favorite): ?>
                <button type="submit" name="favorite_action" value="remove" class="fav-btn remove">
                    ❌ ลบออกจากรายการโปรด
                </button>
            <?php else: ?>
                <button type="submit" name="favorite_action" value="add" class="fav-btn add">
                    ❤️ เพิ่มลงรายการโปรด
                </button>
            <?php endif; ?>
        </form>

        <!-- ---------------- รีวิวผู้ใช้งาน ---------------- -->
        <div class="review-section">

            <h2>รีวิวผู้ใช้งาน</h2>

            <?php if ($review_msg): ?>
                <div class="review-message">
                    <?php echo htmlspecialchars($review_msg); ?>
                </div>
            <?php endif; ?>

            <!-- ฟอร์มรีวิว -->
            <form method="post" class="review-form">
                <label>ให้คะแนน:</label>
                <select name="rating">
                    <option value="5">⭐⭐⭐⭐⭐ (5)</option>
                    <option value="4">⭐⭐⭐⭐ (4)</option>
                    <option value="3">⭐⭐⭐ (3)</option>
                    <option value="2">⭐⭐ (2)</option>
                    <option value="1">⭐ (1)</option>
                </select>

                <label>เขียนรีวิวของคุณ:</label>
                <textarea name="review_comment" rows="4" placeholder="รู้สึกอย่างไรกับ AI ตัวนี้บ้าง..."></textarea>

                <button type="submit" class="review-submit-btn">ส่งรีวิว</button>
            </form>

            <!-- แสดงรีวิวทั้งหมด -->
            <?php if (count($reviews) > 0): ?>
                <div class="review-list">
                    <?php foreach ($reviews as $r): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <span class="review-user">
                                    <?php echo htmlspecialchars($r['username']); ?>
                                </span>
                                <span class="review-rating">
                                    <?php echo str_repeat("⭐", (int)$r['rating']); ?>
                                </span>
                            </div>
                            <div class="review-date">
                                <?php echo htmlspecialchars($r['created_at']); ?>
                            </div>
                            <div class="review-comment">
                                <?php echo nl2br(htmlspecialchars($r['comment'])); ?>
                            </div>

                            <?php if ($r['username'] === $username): ?>
                                <form method="post" style="margin-top:6px;">
                                    <input type="hidden" name="delete_review_id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" class="delete-review-btn">
                                        ลบรีวิวนี้
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="no-review-text">ยังไม่มีรีวิวสำหรับ AI ตัวนี้ เป็นคนแรกที่รีวิวเลย!</p>
            <?php endif; ?>

        </div>
        <!-- ----------- จบส่วนรีวิว ----------- -->

    </div>
</div>

<style>
.fav-btn {
    padding: 10px 20px;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    font-family: "Sarabun", sans-serif;
    font-size: 15px;
    margin-top: 5px;
}
.fav-btn.add {
    background: #B6FFCE;
    color: #000;
}
.fav-btn.remove {
    background: #FFA8A8;
    color: #000000ff;
}
.delete-review-btn {
    padding: 4px 10px;
    border-radius: 8px;
    border: none;
    background: #fecaca;
    color: #7f1d1d;
    cursor: pointer;
    font-size: 13px;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.querySelector(".dropdown-toggle");
    const menu   = document.querySelector(".dropdown-content");

    if (!toggle || !menu) return;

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
});
</script>

</body>
</html>
