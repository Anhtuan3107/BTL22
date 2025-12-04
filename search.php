<?php
require_once 'config.php';

// Hàm tạo breadcrumb
function generateBreadcrumb($pages = []) {
    $output = '<div class="breadcrumb">';
    $lastIndex = count($pages) - 1;
    foreach ($pages as $index => $page) {
        if ($index === $lastIndex) {
            $output .= '<span>' . htmlspecialchars($page['title']) . '</span>';
        } else {
            $output .= '<a href="' . htmlspecialchars($page['url']) . '">' . htmlspecialchars($page['title']) . '</a>';
            if ($index < $lastIndex - 1) {
                $output .= '<span class="breadcrumb-separator"> > </span>';
            }
        }
    }
    $output .= '</div>';
    return $output;
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$conn = getConnection();
$search_results = [];
$isLoggedIn = isset($_SESSION['username']);

// Hàm trích xuất phần trăm giảm giá
function extractDiscountPercent($noi_dung) {
    if (preg_match('/Giảm\s*[:\s]*(\d+)%/', $noi_dung, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}

// Xử lý tìm kiếm và lọc
$search_query = isset($_GET['query']) ? trim($_GET['query']) : '';
$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$filter_genre = isset($_GET['genre']) ? $_GET['genre'] : '';

try {
    $query = "
        SELECT 
            s.ma_sach, s.ten_sach, s.gia, s.link_sach, s.ma_dms, s.ma_tls,
            km.ten_km, km.noi_dung, km.tu_ngay, km.den_ngay, km.loai_km
        FROM sach s
        LEFT JOIN chi_tiet_khuyen_mai ctkm 
            ON (s.ma_sach = ctkm.ma_sach OR s.ma_dms = ctkm.ma_dms OR s.ma_tls = ctkm.ma_tls)
        LEFT JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km
        WHERE (km.den_ngay >= CURDATE() OR km.den_ngay IS NULL OR km.ma_km IS NULL)
    ";

    $conditions = [];
    if ($search_query) {
        $conditions[] = "s.ten_sach LIKE '%" . $conn->real_escape_string($search_query) . "%'";
    }
    if ($filter_category) {
        $conditions[] = "s.ma_dms = " . $conn->real_escape_string($filter_category);
    }
    if ($filter_genre) {
        $conditions[] = "s.ma_tls = " . $conn->real_escape_string($filter_genre);
    }

    if (!empty($conditions)) {
        $query .= " AND (" . implode(" OR ", $conditions) . ")";
    }

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();

    $book_map = [];
    while ($row = $result->fetch_assoc()) {
        $ma_sach = $row['ma_sach'];

        if (!isset($book_map[$ma_sach])) {
            $book_map[$ma_sach] = [
                'ma_sach' => $row['ma_sach'],
                'ten_sach' => $row['ten_sach'],
                'gia' => $row['gia'],
                'link_sach' => $row['link_sach'],
                'original_price' => $row['gia'],
                'discount_percent' => 0,
                'ma_dms' => $row['ma_dms'],
                'ma_tls' => $row['ma_tls']
            ];
        }

        if ($row['noi_dung']) {
            $discount = extractDiscountPercent($row['noi_dung']);
            if ($discount > $book_map[$ma_sach]['discount_percent']) {
                $book_map[$ma_sach]['discount_percent'] = $discount;
                $book_map[$ma_sach]['gia'] = round($row['gia'] * (1 - $discount / 100));
            }
        }
    }

    $search_results = array_values($book_map);

} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
} finally {
    if (isset($stmt)) $stmt->close();
}

$pages = [
    ['title' => 'Trang Chủ', 'url' => 'index.php']
];

if ($search_query) {
    $pages[] = ['title' => 'Kết Quả Tìm Kiếm: ' . htmlspecialchars($search_query), 'url' => ''];
} else {
    $pages[] = ['title' => 'Tất Cả Sách', 'url' => ''];
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết Quả Tìm Kiếm</title>
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/search.css">
    <link rel="stylesheet" href="assets/styles/common.css">
</head>

<body>

<?php include 'header.php'; ?>

<div class="search-results-container">

    <?php echo generateBreadcrumb($pages); ?>

    <h2 class="search-title">
        <?php 
            echo $search_query ? "Kết Quả Tìm Kiếm: " . htmlspecialchars($search_query) : "Tất Cả Sách"; 
        ?>
    </h2>

    <div class="filter-section">
        <form method="GET" action="">
            <?php if ($search_query): ?>
                <input type="hidden" name="query" value="<?php echo htmlspecialchars($search_query); ?>">
            <?php endif; ?>

            <label for="category">Lọc theo danh mục:</label>
            <select name="category" id="category">
                <option value="">Tất cả</option>
                <?php
                    $category_stmt = $conn->prepare("SELECT ma_dms, ten_dms FROM danhmuc_sach");
                    $category_stmt->execute();
                    $category_result = $category_stmt->get_result();
                    while ($category = $category_result->fetch_assoc()):
                        $selected = ($filter_category == $category['ma_dms']) ? 'selected' : '';
                        echo "<option value='{$category['ma_dms']}' $selected>{$category['ten_dms']}</option>";
                    endwhile;
                    $category_stmt->close();
                ?>
            </select>

            <label for="genre">Lọc theo thể loại:</label>
            <select name="genre" id="genre">
                <option value="">Tất cả</option>
                <?php
                    $genre_stmt = $conn->prepare("SELECT ma_tls, ten_tls FROM the_loai_sach");
                    $genre_stmt->execute();
                    $genre_result = $genre_stmt->get_result();
                    while ($genre = $genre_result->fetch_assoc()):
                        $selected = ($filter_genre == $genre['ma_tls']) ? 'selected' : '';
                        echo "<option value='{$genre['ma_tls']}' $selected>{$genre['ten_tls']}</option>";
                    endwhile;
                    $genre_stmt->close();
                ?>
            </select>

            <button type="submit">Áp dụng</button>
        </form>
    </div>

    <?php if (!empty($search_results)): ?>
        <div class="search-results">
            <?php foreach ($search_results as $book): ?>
                <div class="book-item">
                    <?php if ($book['link_sach']): ?>
                        <img src="<?= htmlspecialchars($book['link_sach']) ?>" alt="<?= htmlspecialchars($book['ten_sach']) ?>">
                    <?php endif; ?>

                    <h3>
                        <a href="detail.php?id=<?= $book['ma_sach'] ?>" class="book-name">
                            <?= htmlspecialchars($book['ten_sach']) ?>
                        </a>
                    </h3>

                    <div class="price">
                        <?php
                            if ($book['discount_percent'] > 0) {
                                echo '<span class="book-price">' . number_format($book['gia'], 0) . '₫</span>';
                                echo '<span class="book-old-price">' . number_format($book['original_price'], 0) . '₫</span>';
                                echo '<span class="discount-badge">-' . $book['discount_percent'] . '%</span>';
                            } else {
                                echo '<span class="book-price">' . number_format($book['gia'], 0) . '₫</span>';
                            }
                        ?>
                    </div>

                    <?php if ($isLoggedIn): ?>
                        <a href="cart.php?add=<?= $book['ma_sach'] ?>" class="buy-button">Mua ngay</a>
                    <?php else: ?>
                        <p class="login-required">Vui lòng <a href="login.php">đăng nhập</a> để mua sách.</p>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="no-results">Không có Sản Phẩm nào phù hợp để hiển thị.</p>
    <?php endif; ?>
</div>

<!-- AI SUGGEST BOX -->
<div id="ai-suggest-box" class="ai-suggest-box"></div>

<?php include 'footer.php'; ?>

<!-- ============================ AI SEARCH REALTIME ============================= -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const aiBox = document.getElementById("ai-suggest-box");
    const searchInput = document.querySelector("#search-input");

    if (!searchInput) return;

    let delayTimer;
    searchInput.addEventListener("keyup", function () {
        const text = this.value.trim();

        if (text.length < 2) {
            aiBox.innerHTML = "";
            aiBox.style.display = "none";
            return;
        }

        clearTimeout(delayTimer);
        delayTimer = setTimeout(() => {
            fetchAI(text);
        }, 250);
    });

    function fetchAI(query) {
        fetch("http://127.0.0.1:5001/ai_search", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({ query })
        })
        .then(res => res.json())
        .then(data => {
            if (!data || data.length === 0) {
                aiBox.style.display = "none";
                return;
            }

            let html = "";
            data.forEach(book => {
                html += `
                <a class="ai-item" href="detail.php?id=${book.ma_sach}">
                    <img src="${book.link_sach}" class="ai-img" />
                    <div class="ai-text">
                        <b>${book.ten_sach}</b><br>
                        <span>${Number(book.gia).toLocaleString()}₫</span>
                    </div>
                </a>`;
            });

            aiBox.innerHTML = html;
            aiBox.style.display = "block";
        })
        .catch(err => {
            console.log("AI Error:", err);
        });
    }

    document.addEventListener("click", function (e) {
        if (!aiBox.contains(e.target) && e.target !== searchInput) {
            aiBox.style.display = "none";
        }
    });
});
</script>

</body>
</html>
