<?php
include 'config.php';
include 'header.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Tìm kiếm sách</title>

<style>
#suggest-box {
    position:absolute;
    background:white;
    border:1px solid #ccc;
    width:95%;
    max-height:260px;
    overflow-y:auto;
    z-index:9999;
    display:none;
    box-shadow:0 3px 6px rgba(0,0,0,0.15);
}
.suggestion-item:hover {
    background:#f2f2f2;
}
</style>
</head>
<body>

<div class="container mt-4">
    <h2 class="text-center">🔍 Tìm kiếm sách</h2>

    <form method="GET" action="timkiemsach.php" class="mt-3" style="position:relative;">
        <input type="text" name="q" id="search-input" class="form-control" placeholder="Nhập tên sách hoặc mã sách..."
               autocomplete="off" value="<?= isset($_GET['q']) ? $_GET['q'] : '' ?>">
        <div id="suggest-box"></div>
        <button type="submit" class="btn btn-primary mt-3">Tìm kiếm</button>
    </form>
</div>

<?php
if (isset($_GET['q'])) {
    $q = '%' . $_GET['q'] . '%';
    $sql = "SELECT * FROM sach WHERE ten_sach LIKE ? OR ma_sach LIKE ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $q, $q);
    $stmt->execute();
    $result = $stmt->get_result();
?>
<div class="container mt-4">
    <h4>Kết quả cho: <b><?= htmlspecialchars($_GET['q']) ?></b></h4>
    <table class="table table-bordered mt-3">
        <thead>
            <tr>
                <th>Mã sách</th>
                <th>Tên sách</th>
                <th>Tác giả</th>
                <th>NXB</th>
                <th>Số lượng</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): 
                while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['ma_sach'] ?></td>
                    <td><?= $row['ten_sach'] ?></td>
                    <td><?= $row['tac_gia'] ?></td>
                    <td><?= $row['nxb'] ?></td>
                    <td><?= $row['so_luong'] ?></td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="5" class="text-center">❌ Không tìm thấy sách phù hợp!</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php } ?>

<script>
const input = document.getElementById('search-input');
const box = document.getElementById('suggest-box');

input.addEventListener('keyup', () => {
    let q = input.value.trim();
    if (q.length < 2) {
        box.style.display = "none";
        return;
    }

    fetch(`ajax_search.php?q=${encodeURIComponent(q)}`)
    .then(res => res.json())
    .then(data => {
        if (data.length === 0) {
            box.style.display = "none";
            return;
        }

        let html = "";
        data.forEach(item => {
            html += `<div class='p-2 suggestion-item' 
                        style='cursor:pointer; border-bottom:1px solid #eee;'
                        data-value='${item.ten_sach}'>
                        📚 <b>${item.ma_sach}</b> - ${item.ten_sach}
                     </div>`;
        });

        box.innerHTML = html;
        box.style.display = "block";

        document.querySelectorAll('.suggestion-item').forEach(el => {
            el.onclick = () => {
                input.value = el.getAttribute('data-value');
                box.style.display = "none";
                document.querySelector('form').submit();
            };
        });
    });
});

window.onclick = (e) => {
    if (!e.target.closest('#search-input') && !e.target.closest('#suggest-box')) {
        box.style.display = "none";
    }
};
</script>

</body>
</html>
