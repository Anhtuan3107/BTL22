document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input[required]');
    const submitBtn = form.querySelector('.login-btn');

    // Hàm hiển thị/ẩn thông báo lỗi
    const toggleError = (input, message, show = true) => {
        const error = input.nextElementSibling;
        if (error && error.classList.contains('error-message')) {
            error.style.display = show ? 'block' : 'none';
            error.textContent = message;
            input.style.borderColor = show ? '#DC3545' : '#ddd';
        }
    };

    // Validation realtime
    inputs.forEach(input => {
        input.addEventListener('input', () => toggleError(input, '', false));
    });

    // Validation trước khi submit
    form.addEventListener('submit', e => {
        e.preventDefault();
        let isValid = true;

        // Kiểm tra các trường cơ bản
        const checkField = (name, regex = null, minLength = null) => {
            const input = form.querySelector(`input[name="${name}"]`);
            const value = input.value.trim();
            if (!value) {
                toggleError(input, 'Vui lòng điền thông tin!');
                return false;
            }
            if (regex && !regex.test(value)) {
                toggleError(input, `${input.placeholder} không hợp lệ!`);
                return false;
            }
            if (minLength && value.length < minLength) {
                toggleError(input, `${input.placeholder} phải có ít nhất ${minLength} ký tự!`);
                return false;
            }
            return true;
        };

        if (!checkField('username', null, 3)) isValid = false;
        if (!checkField('password', null, 6)) isValid = false;

        if (isValid) form.submit();
    });

    // Hiệu ứng nút đăng nhập
    submitBtn.addEventListener('mouseover', () => submitBtn.style.transform = 'translateY(-2px)');
    submitBtn.addEventListener('mouseout', () => submitBtn.style.transform = 'translateY(0)');
});