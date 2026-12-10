// ===== Menu samping (mobile) =====
const menuBtn = document.getElementById("menuBtn");
const closeBtn = document.getElementById("closeBtn");
const sideMenu = document.getElementById("sideMenu");
const overlay = document.getElementById("overlay");

function openMenu() {
    if (!sideMenu || !overlay || !menuBtn) return;
    sideMenu.classList.add("active");
    overlay.classList.add("active");
    menuBtn.setAttribute("aria-expanded", "true");
    document.body.style.overflow = "hidden";
}

function closeMenu() {
    if (!sideMenu || !overlay || !menuBtn) return;
    sideMenu.classList.remove("active");
    overlay.classList.remove("active");
    menuBtn.setAttribute("aria-expanded", "false");
    document.body.style.overflow = "";
}

if (menuBtn) menuBtn.addEventListener("click", openMenu);
if (closeBtn) closeBtn.addEventListener("click", closeMenu);
if (overlay) overlay.addEventListener("click", closeMenu);
document.querySelectorAll(".side-menu a").forEach((a) => a.addEventListener("click", closeMenu));
document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeMenu(); });

// Tutup otomatis jika layar dilebarkan ke ukuran desktop
window.matchMedia("(min-width: 900px)").addEventListener("change", (m) => { if (m.matches) closeMenu(); });

// ===== Dropdown Kontak (navbar desktop) =====
const dd = document.getElementById("kontakDD");
if (dd) {
    const btn = dd.querySelector(".dd-btn");
    const setDD = (open) => { dd.classList.toggle("open", open); if (btn) btn.setAttribute("aria-expanded", String(open)); };
    if (btn) btn.addEventListener("click", (e) => { e.stopPropagation(); setDD(!dd.classList.contains("open")); });
    document.addEventListener("click", (e) => { if (!dd.contains(e.target)) setDD(false); });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") setDD(false); });
}

// ===== Animasi saat scroll =====
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add("visible");
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });

document.querySelectorAll(".service-card").forEach((el, i) => el.style.transitionDelay = (i * 120) + "ms,0s,0s,0s,0s");
document.querySelectorAll(".service-card, .about-content").forEach((el) => observer.observe(el));

// Transisi antar-halaman dikerjakan CSS (@view-transition), tanpa JS.

// ===== Tautan ke halaman PHP: pastikan server PHP berjalan =====
// Jika landing dibuka langsung dari file (tanpa XAMPP/Laragon) atau server tidak
// menjalankan PHP, tampilkan alert -- bukan kode PHP mentah.
const notice = document.getElementById("notice");
const noticeClose = document.getElementById("noticeClose");
if (notice && noticeClose) {
    noticeClose.addEventListener("click", () => { notice.hidden = true; });
}

document.querySelectorAll('a[href^="php/"]').forEach((link) => {
    link.addEventListener("click", (e) => {
        e.preventDefault();
        const tujuan = link.getAttribute("href");
        fetch(tujuan, { cache: "no-store" })
            .then((r) => r.text())
            .then((teks) => {
                // Kode PHP mentah (diawali "<?php") berarti PHP tidak dijalankan server
                if (/^\s*<\?php/.test(teks)) throw new Error("php-mentah");
                window.location.href = tujuan;
            })
            .catch(() => { if (notice) notice.hidden = false; });
    });
});
