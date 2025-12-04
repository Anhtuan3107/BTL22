document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.remove-button').forEach(button => {
        button.addEventListener('click', () => {
            if (!confirm('Bạn có chắc muốn xóa sản phẩm này không?')) return;

            const maSach = button.getAttribute('data-ma-sach');
            fetch(`cart.php?remove=${maSach}`, {
                method: 'GET',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.closest('.cart-item').remove();
                    document.getElementById('total').textContent = `${data.total}₫`;
                    updateCartCount(data.cartCount);
                    if (data.cartEmpty || !document.querySelector('.cart-item')) {
                        document.querySelector('.cart-container').innerHTML = `
                            <h2>Giỏ Hàng Của Bạn</h2>
                            <div class="empty-cart">
                                <p>Giỏ hàng của bạn đang trống.</p>
                                <a href="index.php" class="continue-shopping">Tiếp tục mua sắm</a>
                            </div>`;
                    }
                } else {
                    alert('Xóa sản phẩm thất bại: ' + (data.error || 'Không xác định'));
                }
            })
            .catch(error => console.error('Lỗi khi xóa sản phẩm:', error));
        });
    });

    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', () => updateQuantity(input));
    });

    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', () => {
            const maSach = button.getAttribute('data-ma-sach');
            const input = document.getElementById(`quantity_${maSach}`);
            let value = parseInt(input.value);

            if (button.classList.contains('increase')) {
                value++;
            } else if (button.classList.contains('decrease') && value > 1) {
                value--;
            }

            input.value = value;
            updateQuantity(input);
        });
    });

    function updateQuantity(input) {
        const maSach = input.getAttribute('data-ma-sach');
        const quantity = parseInt(input.value);
        const price = parseFloat(input.getAttribute('data-price'));

        fetch('updatecart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `ma_sach=${maSach}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const subtotal = price * quantity;
                document.getElementById(`subtotal_${maSach}`).textContent = `${subtotal.toLocaleString()}₫`;
                updateTotal();
                updateCartCount(data.cartCount);
            } else {
                alert(data.error);
                input.value = input.defaultValue;
            }
        })
        .catch(error => {
            console.error('Lỗi khi cập nhật số lượng:', error);
            alert('Lỗi khi cập nhật số lượng');
            input.value = input.defaultValue;
        });
    }

    function updateTotal() {
        let total = 0;
        document.querySelectorAll('.cart-item-subtotal span').forEach(span => {
            total += parseInt(span.textContent.replace(/[^\d]/g, ''));
        });
        document.getElementById('total').textContent = `${total.toLocaleString()}₫`;
    }

    function updateCartCount(cartCount) {
        const cartLink = document.getElementById('cart-link');
        let cartCountSpan = document.getElementById('cart-count');

        if (cartCount > 0) {
            if (!cartCountSpan) {
                cartCountSpan = document.createElement('span');
                cartCountSpan.id = 'cart-count';
                cartCountSpan.className = 'cart-count';
                cartLink.appendChild(cartCountSpan);
            }
            cartCountSpan.textContent = cartCount;
        } else if (cartCountSpan) {
            cartCountSpan.remove();
        }
    }
});