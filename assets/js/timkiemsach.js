document.addEventListener("DOMContentLoaded", function () {

    const inputAI = document.getElementById("ten_sach");
    const aiTableBody = document.querySelector("#aiResultTable tbody");

    // Reset form bằng cách reload trang
    const resetBtn = document.querySelector("button[type='reset']");
    resetBtn.addEventListener("click", function () {
        window.location.href = window.location.pathname;
    });

    // -------------------------
    // Gửi yêu cầu AI realtime
    // -------------------------
    let timer = null;
    inputAI.addEventListener("input", function () {

        const keyword = inputAI.value.trim();

        // Nếu ô trống → xóa bảng AI
        if (keyword === "") {
            aiTableBody.innerHTML = "";
            return;
        }

        // Delay 300ms tránh spam server
        clearTimeout(timer);
        timer = setTimeout(() => {
            fetch("http://127.0.0.1:5001/ai_search", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ query: keyword })
            })
            .then(res => res.json())
            .then(data => {
                aiTableBody.innerHTML = "";

                if (!data || !data.results || data.results.length === 0) {
                    aiTableBody.innerHTML = "<tr><td colspan='4' class='text-center text-danger'>AI không tìm thấy kết quả</td></tr>";
                    return;
                }

                data.results.forEach(row => {
                    let tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td>${row.ma_sach}</td>
                        <td>${row.ten_sach}</td>
                        <td>${row.gia}</td>
                        <td>${row.so_luong}</td>
                    `;

                    // Khi click → đổ vào input và submit form
                    tr.addEventListener("click", function () {
                        inputAI.value = row.ten_sach;
                    });

                    aiTableBody.appendChild(tr);
                });
            })
            .catch(err => {
                console.error("Lỗi gọi AI:", err);
            });

        }, 300);

    });
});
