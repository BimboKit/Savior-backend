/* ==========================================================
   RATING PEKERJA — interaksi bintang, penghitung karakter, dan
   tombol kirim. Data dikirim lewat form biasa ke dashboard.php
   (aksi=rating); file ini hanya mengatur tampilan formulir.
   ========================================================== */
(function () {
    'use strict';
    var root = document.getElementById('rating');
    if (!root || root.tagName !== 'FORM') return;   // sudah dinilai: tidak ada formulir

    var LABEL = ['', 'Sangat buruk', 'Kurang baik', 'Cukup', 'Baik', 'Sangat baik'];
    var tombol = [].slice.call(root.querySelectorAll('.bintang'));
    var nilaiIn = document.getElementById('rating-nilai');
    var label = document.getElementById('rating-label');
    var teks = document.getElementById('rating-teks');
    var sisa = document.getElementById('rating-sisa');
    var kirim = document.getElementById('rating-kirim');

    function warnai(n) {
        tombol.forEach(function (b, i) {
            b.classList.toggle('on', i < n);
            b.setAttribute('aria-checked', String(i + 1 === n));
        });
    }

    tombol.forEach(function (b) {
        b.addEventListener('click', function () {
            var n = parseInt(b.getAttribute('data-nilai'), 10);
            nilaiIn.value = String(n);
            warnai(n);
            label.textContent = LABEL[n];
            kirim.disabled = false;
        });
    });

    function hitungSisa() { sisa.textContent = String(300 - teks.value.length); }
    teks.addEventListener('input', hitungSisa);
    hitungSisa();

    // Cegah kirim tanpa bintang (cadangan bila tombol dinonaktifkan lewat inspector)
    root.addEventListener('submit', function (e) {
        if (!nilaiIn.value) e.preventDefault();
    });
})();
