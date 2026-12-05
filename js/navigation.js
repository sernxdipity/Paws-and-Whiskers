const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", function () {
        navLinks.classList.toggle("active");
    });
}

(async function updateNavbarSessionLinks() {
    if (!navLinks) {
        return;
    }

    // Avoid duplicating dynamic auth links if initialized more than once.
    navLinks.querySelectorAll("[data-auth-nav]").forEach((el) => el.remove());

    let session = { authenticated: false };
    try {
        const response = await fetch("session_status.php", { cache: "no-store" });
        if (response.ok) {
            session = await response.json();
        }
    } catch (error) {
        // Fallback silently to logged-out links if status check fails.
    }

    const linksToAdd = [];

    if (session && session.authenticated) {
        if (session.role === "Admin") {
            linksToAdd.push({ href: "admin.php", label: "Admin Panel" });
        } else {
            linksToAdd.push({ href: "dashboard.php", label: "Dashboard" });
        }
        linksToAdd.push({ href: "logout.php", label: "Logout" });
    } else {
        linksToAdd.push({ href: "login.php", label: "Login" });
        linksToAdd.push({ href: "register.php", label: "Register" });
    }

    const bookBtn = navLinks.querySelector(".book-btn");

    linksToAdd.forEach((item) => {
        const link = document.createElement("a");
        link.href = item.href;
        link.textContent = item.label;
        link.setAttribute("data-auth-nav", "1");

        if (bookBtn) {
            navLinks.insertBefore(link, bookBtn);
        } else {
            navLinks.appendChild(link);
        }
    });
})();
