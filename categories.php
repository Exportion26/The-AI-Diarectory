<?php

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ai"; 

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่ได้: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$cats = [];
$resCat = $conn->query("SELECT id, name FROM categories ORDER BY id");
while ($row = $resCat->fetch_assoc()) {
    $cats[] = $row;
}


if (!$cats) {
    die("ยังไม่มีหมวดหมู่ในตาราง categories");
}

$selectedCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : (int)$cats[0]['id'];

$stmt = $conn->prepare("
    SELECT AI_id, name, description, price, link
    FROM aitools
    WHERE category_id = ?
    ORDER BY AI_id
");
$stmt->bind_param("i", $selectedCatId);
$stmt->execute();
$resultAi = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>AI ตามหมวดหมู่</title>
    <style>
        body {
            font-family: sans-serif;
            background: #f3f5ff;
            margin: 0;
            padding: 20px;
        }

        .page-title {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .category-tabs {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 8px 0;
            margin-bottom: 20px;
        }

        .category-tab {
            padding: 8px 16px;
            border-radius: 999px;
            background: #e0e7ff;
            color: #333;
            text-decoration: none;
            white-space: nowrap;
            border: 2px solid transparent;
            font-size: 14px;
            font-weight: 600;
        }

        .category-tab:hover {
            opacity: 0.8;
        }

        .category-tab.active {
            background: #4f46e5;
            color: #fff;
            border-color: #4338ca;
        }

        .ai-list {
            margin-top: 10px;
        }

        .ai-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
        }

        .ai-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .ai-desc {
            font-size: 14px;
            color: #4b5563;
            margin-bottom: 6px;
        }

        .ai-price {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .ai-link a {
            font-size: 14px;
            color: #2563eb;
            text-decoration: none;
        }

        .ai-link a:hover {
            text-decoration: underline;
        }

        .empty-text {
            color: #6b7280;
        }
    </style>
</head>
<body>

    <div class="page-title">เลือกหมวดหมู่ AI</div>

    <div class="category-tabs">
        <?php foreach ($cats as $c): ?>
            <a 
                class="category-tab <?php echo ($c['id'] == $selectedCatId ? 'active' : ''); ?>" 
                href="?cat=<?php echo $c['id']; ?>">
                <?php echo htmlspecialchars($c['name']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="ai-list">
        <?php if ($resultAi->num_rows == 0): ?>
            <p class="empty-text">ยังไม่มี AI ในหมวดนี้</p>
        <?php else: ?>
            <?php while ($ai = $resultAi->fetch_assoc()): ?>
                <div class="ai-card">
                    <div class="ai-title">
                        <?php echo htmlspecialchars($ai['name']); ?>
                    </div>

                    <div class="ai-desc">
                        <?php echo nl2br(htmlspecialchars($ai['description'])); ?>
                    </div>

                    <div class="ai-price">
                        ราคา: <?php echo htmlspecialchars($ai['price']); ?>
                    </div>

                    <div class="ai-link">
                        <a href="<?php echo htmlspecialchars($ai['link']); ?>" target="_blank">
                            ไปยังเว็บไซต์ AI
                        </a>

                        <!-- <a href="detail.php?id=<?php echo $ai['AI_id']; ?>">ดูรายละเอียด</a> -->
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
