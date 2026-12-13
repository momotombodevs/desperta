const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
).matches;
const menuButton = document.querySelector(".menu-button");
const navigation = document.querySelector("#site-navigation");

const closeNavigation = () => {
    menuButton?.setAttribute("aria-expanded", "false");
    navigation?.classList.remove("is-open");
};

menuButton?.addEventListener("click", () => {
    const isOpen = menuButton.getAttribute("aria-expanded") === "true";
    menuButton.setAttribute("aria-expanded", String(!isOpen));
    navigation?.classList.toggle("is-open", !isOpen);
});

navigation?.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", closeNavigation);
});

document.addEventListener("keydown", (event) => {
    const isNavigationOpen =
        menuButton?.getAttribute("aria-expanded") === "true";

    if (event.key === "Escape" && isNavigationOpen) {
        closeNavigation();
        menuButton?.focus();
    }
});

if (!prefersReducedMotion && "IntersectionObserver" in window) {
    const revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.15 },
    );

    document
        .querySelectorAll(".reveal")
        .forEach((element) => revealObserver.observe(element));
} else {
    document
        .querySelectorAll(".reveal")
        .forEach((element) => element.classList.add("is-visible"));
}

const sections = [...document.querySelectorAll("main section[id]")];
const navLinks = [...document.querySelectorAll("#site-navigation a")];

if (
    sections.length &&
    navLinks.length &&
    "IntersectionObserver" in window
) {
    const sectionObserver = new IntersectionObserver(
        (entries) => {
            const visible = entries.find((entry) => entry.isIntersecting);
            if (!visible) return;
            navLinks.forEach((link) => {
                const active =
                    link.getAttribute("href") === `#${visible.target.id}`;
                if (active) link.setAttribute("aria-current", "location");
                else link.removeAttribute("aria-current");
            });
        },
        { rootMargin: "-35% 0px -55% 0px", threshold: 0.01 },
    );

    sections.forEach((section) => sectionObserver.observe(section));
}


const HOLD_MS = 5000;
const holdButton = document.querySelector("[data-hold-button]");
const holdStatus = document.querySelector("[data-hold-status]");
let holdTimer = 0;

const resetHold = () => {
    holdButton.classList.remove("is-done");
    holdButton.querySelector(".hold-label").textContent = "Mantené 5\u00a0s";
    holdStatus.textContent = "Probala: mantené presionado el círculo.";
};

const completeHold = () => {
    holdTimer = 0;
    holdButton.classList.remove("is-holding");
    holdButton.classList.add("is-done");
    holdButton.querySelector(".hold-label").textContent = "Apagada";
    holdStatus.textContent = "Alarma apagada. Hoy cuenta como no completada.";
    setTimeout(resetHold, 3500);
};

const startHold = () => {
    if (holdTimer || holdButton.classList.contains("is-done")) return;
    holdButton.classList.add("is-holding");
    holdTimer = setTimeout(completeHold, HOLD_MS);
};

const stopHold = () => {
    if (!holdTimer) return;
    clearTimeout(holdTimer);
    holdTimer = 0;
    holdButton.classList.remove("is-holding");
};

if (holdButton && holdStatus) {
    holdButton.addEventListener("pointerdown", (event) => {
        startHold();
        if (holdButton.hasPointerCapture?.(event.pointerId) === false) {
            try {
                holdButton.setPointerCapture(event.pointerId);
            } catch {}
        }
    });
    ["pointerup", "pointercancel", "lostpointercapture"].forEach((type) =>
        holdButton.addEventListener(type, stopHold),
    );
    holdButton.addEventListener("keydown", (event) => {
        if ((event.key === " " || event.key === "Enter") && !event.repeat) {
            event.preventDefault();
            startHold();
        }
    });
    holdButton.addEventListener("keyup", (event) => {
        if (event.key === " " || event.key === "Enter") stopHold();
    });
    holdButton.addEventListener("contextmenu", (event) => event.preventDefault());
}

const autoplayVideos = document.querySelectorAll("video[data-autoplay]");

if (prefersReducedMotion || !("IntersectionObserver" in window)) {
    autoplayVideos.forEach((video) => {
        video.controls = true;
    });
} else {
    const videoObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach(({ target, isIntersecting }) => {
                if (isIntersecting) target.play().catch(() => (target.controls = true));
                else target.pause();
            });
        },
        { threshold: 0.4 },
    );
    autoplayVideos.forEach((video) => videoObserver.observe(video));
}
