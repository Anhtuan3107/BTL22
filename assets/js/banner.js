// assets/js/banner.js
document.addEventListener('DOMContentLoaded', () => {
    let slideIndex = 0;
    const slides = document.getElementById('bannerSlides');
    const dots = document.getElementsByClassName('dot');
    const prevBtn = document.querySelector('.banner-btn.prev');
    const nextBtn = document.querySelector('.banner-btn.next');
    let autoSlide;

    // Hàm hiển thị slide
    function showSlides() {
        if (slideIndex >= dots.length) slideIndex = 0;
        if (slideIndex < 0) slideIndex = dots.length - 1;

        slides.style.transform = `translateX(-${slideIndex * 100}%)`;

        // Cập nhật trạng thái dot
        for (let i = 0; i < dots.length; i++) {
            dots[i].classList.remove('active');
        }
        dots[slideIndex].classList.add('active');
    }

    // Hàm chuyển slide khi nhấn nút prev/next
    function changeSlide(n) {
        slideIndex += n;
        showSlides();
        // Reset lại interval khi người dùng tương tác
        clearInterval(autoSlide);
        autoSlide = setInterval(() => {
            slideIndex++;
            showSlides();
        }, 3000);
    }

    // Hàm chuyển đến slide cụ thể khi nhấn dot
    function currentSlide(n) {
        slideIndex = n;
        showSlides();
        // Reset lại interval khi người dùng tương tác
        clearInterval(autoSlide);
        autoSlide = setInterval(() => {
            slideIndex++;
            showSlides();
        }, 3000);
    }

    // Tự động chuyển slide mỗi 3 giây
    autoSlide = setInterval(() => {
        slideIndex++;
        showSlides();
    }, 3000);

    // Dừng tự động khi hover vào banner
    slides.addEventListener('mouseover', () => {
        clearInterval(autoSlide);
    });

    // Tiếp tục tự động khi rời chuột khỏi banner
    slides.addEventListener('mouseout', () => {
        autoSlide = setInterval(() => {
            slideIndex++;
            showSlides();
        }, 3000);
    });

    // Gán sự kiện cho các dot
    for (let i = 0; i < dots.length; i++) {
        dots[i].addEventListener('click', () => currentSlide(i));
    }

    // Gán sự kiện cho nút prev và next
    prevBtn.addEventListener('click', () => changeSlide(-1));
    nextBtn.addEventListener('click', () => changeSlide(1));

    // Khởi tạo slide đầu tiên
    showSlides();
});