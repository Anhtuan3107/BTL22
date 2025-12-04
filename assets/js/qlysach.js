// Kiểm tra form thêm sách
document.getElementById('addBookForm')?.addEventListener('submit', function(e) {
    const gia = document.getElementById('gia').value;
    const soLuong = document.getElementById('so_luong').value;

    if (gia <= 0) {
        alert('Giá phải lớn hơn 0!');
        e.preventDefault();
    }

    if (soLuong < 0) {
        alert('Số lượng không được âm!');
        e.preventDefault();
    }
});

// Xác nhận xóa sách
function confirmDelete(ma_sach) {
    return confirm(`Bạn có chắc muốn xóa sách với mã ${ma_sach} không?`);
}

document.getElementById('editBookForm')?.addEventListener('submit', function(e) {
    const gia = document.getElementById('gia').value;
    const soLuong = document.getElementById('so_luong').value;

    if (gia <= 0) {
        alert('Giá phải lớn hơn 0!');
        e.preventDefault();
    }

    if (soLuong < 0) {
        alert('Số lượng không được âm!');
        e.preventDefault();
    }
});

// Xác nhận xóa sách
function confirmDelete(ma_sach) {
    return confirm(`Bạn có chắc muốn xóa sách với mã ${ma_sach} không?`);
}

// Hàm load preview ảnh khi nhập URL
document.addEventListener('DOMContentLoaded', function() {
    const linkSachInput = document.getElementById('link_sach');
    const previewImage = document.getElementById('previewImage');

    if (linkSachInput) {
        linkSachInput.addEventListener('input', function() {
            const url = this.value;
            if (url) {
                previewImage.src = url;
                previewImage.style.display = 'block';
            } else {
                previewImage.style.display = 'none';
            }
        });
    }
});