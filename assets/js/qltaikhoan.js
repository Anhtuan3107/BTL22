document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById("search");
    const tableRows = document.querySelectorAll("#userTable tr");

    searchInput.addEventListener("keyup", function() {
        const searchText = searchInput.value.toLowerCase();

        tableRows.forEach(row => {
            const username = row.cells[0].textContent.toLowerCase();
            const email = row.cells[1].textContent.toLowerCase();

            if (username.includes(searchText) || email.includes(searchText)) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    });
});
