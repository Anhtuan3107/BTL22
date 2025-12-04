document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registerForm');
    const modal = document.getElementById('modal');
    const modalMessage = document.getElementById('modal-message');
    const modalClose = document.getElementById('modal-close');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new URLSearchParams(formData),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            // Hiển thị modal
            modal.style.display = 'flex';

            if (data.success) {
                // Giải mã chuỗi Unicode trong message
                const successMessage = data.message.replace(/\\u[\dA-F]{4}/gi, (match) => {
                    return String.fromCharCode(parseInt(match.replace(/\\u/g, ''), 16));
                });
                modalMessage.innerHTML = `<p class="modal-success">${successMessage}</p>`;
                // Chuyển hướng đến trang đăng nhập sau 2 giây
                setTimeout(() => {
                    modal.style.display = 'none';
                    window.location.href = 'login.php';
                }, 2000);
            } else {
                modalMessage.innerHTML = `<p class="modal-error">${data.error}</p>`;
                // Tự động đóng modal sau 3 giây nếu là lỗi
                setTimeout(() => {
                    modal.style.display = 'none';
                }, 3000);
            }
        } catch (error) {
            console.error('Lỗi khi gửi form:', error);
            modalMessage.innerHTML = `<p class="modal-error">Đã xảy ra lỗi khi đăng ký. Vui lòng thử lại.</p>`;
            setTimeout(() => {
                modal.style.display = 'none';
            }, 3000);
        }

        // Đóng modal khi nhấp vào nút đóng
        modalClose.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        // Đóng modal khi nhấp ra ngoài
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    });
});