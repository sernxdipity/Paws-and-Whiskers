// ==============================
// DYNAMIC PET SERVICE DIRECTORY
// ==============================
const servicesGrid = document.getElementById("servicesGrid");
const filterButtons = document.querySelectorAll(".filter-btn");

let allServices = [];
let activeCategory = "All";

const style = document.createElement("style");
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .service-badges {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .service-badges .category-tag {
        margin-bottom: 0;
    }
    .tier-tag {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .tier-Bronze { background-color: #f4e6d8; color: #8c5327; }
    .tier-Silver { background-color: #eceff2; color: #4b5563; }
    .tier-Gold { background-color: #fef3c7; color: #92400e; }
    .services-status-msg {
        grid-column: 1 / -1;
        text-align: center;
        padding: 40px 20px;
        background: white;
        border-radius: 20px;
        color: #666;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
    }
`;
document.head.appendChild(style);

function createServiceCard(service, index) {
    const card = document.createElement("div");
    card.classList.add("service-card");
    card.style.animation = `fadeIn 0.4s ease forwards ${index * 0.05}s`;
    card.style.opacity = "0";

    const imgWrap = document.createElement("div");
    imgWrap.classList.add("service-image");
    imgWrap.style.padding = "0";
    imgWrap.style.overflow = "hidden";
    imgWrap.style.background = "#e9e3d8";

    const img = document.createElement("img");
    img.src = service.imgSrc;
    img.alt = service.name;
    img.style.width = "100%";
    img.style.height = "100%";
    img.style.objectFit = "cover";
    img.style.transition = "transform 0.3s ease";
    imgWrap.appendChild(img);

    const content = document.createElement("div");
    content.classList.add("service-content");

    const badges = document.createElement("div");
    badges.classList.add("service-badges");

    const catTag = document.createElement("span");
    catTag.classList.add("category-tag");
    catTag.textContent = service.category;
    badges.appendChild(catTag);

    if (service.tier) {
        const tierTag = document.createElement("span");
        tierTag.classList.add("tier-tag", `tier-${service.tier}`);
        tierTag.textContent = `${service.tier} Tier`;
        badges.appendChild(tierTag);
    }

    const title = document.createElement("h3");
    title.textContent = service.name;

    const desc = document.createElement("p");
    desc.textContent = service.description;

    const bottom = document.createElement("div");
    bottom.classList.add("service-bottom");

    const price = document.createElement("span");
    price.classList.add("service-price");
    price.textContent = `RM ${Number(service.price).toFixed(2)}`;

    const bookLink = document.createElement("a");
    bookLink.href = `booking.php?service_id=${encodeURIComponent(service.id)}`;
    bookLink.textContent = "Book Now →";

    bottom.appendChild(price);
    bottom.appendChild(bookLink);

    content.appendChild(badges);
    content.appendChild(title);
    content.appendChild(desc);
    content.appendChild(bottom);

    card.appendChild(imgWrap);
    card.appendChild(content);

    return card;
}

function showStatusMessage(message) {
    if (!servicesGrid) {
        return;
    }
    servicesGrid.innerHTML = "";
    const msgBox = document.createElement("div");
    msgBox.classList.add("services-status-msg");
    msgBox.textContent = message;
    servicesGrid.appendChild(msgBox);
}

function displayServices(serviceList) {
    if (!servicesGrid) {
        return;
    }

    servicesGrid.style.opacity = "0";

    setTimeout(() => {
        servicesGrid.innerHTML = "";

        if (!serviceList.length) {
            showStatusMessage("No services found for this category.");
        } else {
            serviceList.forEach((service, index) => {
                servicesGrid.appendChild(createServiceCard(service, index));
            });
        }

        servicesGrid.style.opacity = "1";
        servicesGrid.style.transition = "opacity 0.3s ease";
    }, 150);
}

function applyCategoryFilter(category) {
    activeCategory = category;
    if (category === "All") {
        displayServices(allServices);
    } else {
        displayServices(allServices.filter((s) => s.category === category));
    }
}

filterButtons.forEach((button) => {
    button.addEventListener("click", () => {
        filterButtons.forEach((btn) => btn.classList.remove("active"));
        button.classList.add("active");
        applyCategoryFilter(button.dataset.category || "All");
    });
});

async function loadServicesFromDatabase() {
    if (!servicesGrid) {
        return;
    }

    showStatusMessage("Loading grooming services...");

    try {
        const response = await fetch("services_api.php", { cache: "no-store" });
        const payload = await response.json();

        if (!response.ok || !payload.ok || !Array.isArray(payload.services)) {
            throw new Error(payload.error || "Failed to load services.");
        }

        allServices = payload.services;
        applyCategoryFilter(activeCategory);
    } catch (error) {
        console.error("Failed to fetch services:", error);
        showStatusMessage("Unable to load services from the database right now. Please make sure Apache & MySQL are running and paws_whiskers is imported.");
    }
}

loadServicesFromDatabase();
