<?php
session_start();
if (!isset($_SESSION['Username'])) {
    header("Location: login.html");
    exit();
}

$username = $_SESSION['Username'];

$servername  = "localhost";
$db_username = "root";
$db_password = "";
$dbname      = "ai";

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$cat_sql    = "SELECT id, name FROM categories ORDER BY name";
$cat_result = $conn->query($cat_sql);

$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql_base = "
    SELECT 
        a.AI_id,
        a.name,
        a.description,
        a.image,
        c.name AS category_name
    FROM aitools a
    LEFT JOIN categories c ON a.category_id = c.id
";

$result = null;

if ($selected_category > 0 && $keyword !== '') {

    $sql = $sql_base . "
        WHERE a.category_id = ?
          AND (a.name LIKE ? OR a.description LIKE ?)
        ORDER BY a.AI_id ASC
    ";

    $stmt = $conn->prepare($sql);
    $like = "%{$keyword}%";
    $stmt->bind_param("iss", $selected_category, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($selected_category > 0) {

    $sql = $sql_base . "
        WHERE a.category_id = ?
        ORDER BY a.AI_id ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_category);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($keyword !== '') {

    $sql = $sql_base . "
        WHERE a.name LIKE ? OR a.description LIKE ?
        ORDER BY a.AI_id ASC
    ";

    $stmt = $conn->prepare($sql);
    $like = "%{$keyword}%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();

} else {

    $sql = $sql_base . " ORDER BY a.AI_id ASC";
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>หน้าหลัก | The AI Directory</title>
    <link rel="stylesheet" href="index.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
</head>

<body>

<div class="topbar">

    <div class="left-group">
        <div class="title-text">The AI Directory</div>

        <div class="menu dropdown">
            <span class="dropdown-toggle">ประเภทของ AI ▼</span>

        <div class="dropdown-content">
            <a href="index.php" class="dropdown-item">ทั้งหมด</a>

            <?php
                $cat_sql    = "SELECT id, name FROM categories ORDER BY name";
                $cat_result = $conn->query($cat_sql);
                while ($cat = $cat_result->fetch_assoc()):
            ?>
            <a href="index.php?category=<?php echo $cat['id']; ?>" class="dropdown-item">
                <?php echo htmlspecialchars($cat['name']); ?>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</div>


    <div class="right-menu">
        <a href="profile.php" class="username-box">
            <?php echo htmlspecialchars($username); ?>
        </a>

        <a href="logout.php" class="logout-btn">ออกจากระบบ</a>
    </div>


</div>

<form method="get" action="index.php">
    <div class="search-area">
        <input type="hidden" name="category" value="<?php echo (int)$selected_category; ?>">

        <input
            type="text"
            name="q"
            placeholder="ค้นหา"
            value="<?php echo htmlspecialchars($keyword); ?>"
        >
    </div>
</form>

<div class="content">

<?php
if ($result && $result->num_rows > 0):

    $borderClasses = ['purple', 'blue', 'yellow'];
    $buttonClasses = ['purple-btn', 'blue-btn', 'yellow-btn'];
    $i = 0;

    while ($row = $result->fetch_assoc()):
        $borderClass = $borderClasses[$i % 3];
        $buttonClass = $buttonClasses[$i % 3];
        $i++;

        $desc = $row['description'];
        if (mb_strlen($desc, 'UTF-8') > 120) {
            $desc = mb_substr($desc, 0, 120, 'UTF-8') . "...";
        }
?>

    <div class="card <?php echo $borderClass; ?>">

        <?php
        $imgFile = trim($row['image'] ?? '');
        if ($imgFile === '') {
            $imgSrc = 'images/no-image.png';
        } elseif (preg_match('~^https?://~', $imgFile)) {
    
            $imgSrc = $imgFile;
        } else {

            $imgSrc = 'images/' . $imgFile;
        }
        ?>

        <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="icon"
             alt="<?php echo htmlspecialchars($row['name']); ?>">

        <div class="text">
            <h3><?php echo htmlspecialchars($row['name']); ?></h3>

            <?php if (!empty($row['category_name'])): ?>
            <div class="category-label">
                <?php echo htmlspecialchars($row['category_name']); ?>
            </div>
            <?php endif; ?>

            <p><?php echo htmlspecialchars($desc); ?></p>
        </div>

        <a href="detail.php?id=<?php echo $row['AI_id']; ?>" class="button <?php echo $buttonClass; ?>">
            เข้าชม
        </a>

    </div>

<?php endwhile; else: ?>

    <p style="text-align:center;">ไม่พบ AI ที่ตรงกับการค้นหา/หมวดนี้</p>

<?php endif; ?>

</div>

<?php $conn->close(); ?>


<script>
document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.querySelector(".dropdown-toggle");
    const menu   = document.querySelector(".dropdown-content");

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
