/* ==========================================================
   CHAT PESANAN — customer <-> pekerja/admin, satu percakapan per pesanan.
   Tampilan dari frontend (Adjie). Logika tersambung ke backend:
     - muat : ../chat/get_chat.php?struk_id=ID
     - kirim: ../chat/send_chat.php (POST: struk_id, pesan, csrf)
   Aturan status (dari server, lewat data-status): aktif | tutup | selesai.
   ========================================================== */
(function () {
    'use strict';

    var root = document.getElementById('chat');
    if (!root) return;

    var strukId = root.getAttribute('data-struk');
    var peran = root.getAttribute('data-peran') || 'customer';
    var saya = (root.getAttribute('data-saya') || '').toLowerCase();
    var status = root.getAttribute('data-status');
    var log = document.getElementById('chat-log');
    var input = document.getElementById('chat-teks');
    var kirim = document.getElementById('chat-kirim');
    var csrf = document.getElementById('chat-csrf');
    var galat = document.getElementById('chat-error');
    var mengirim = false;

    /* Ubah bentuk data server ke bentuk yang dipakai tampilan */
    function petakan(c) {
        var dari = (c.pengirim || '').toLowerCase() === saya ? peran
                 : (c.role_raw === 'customer' ? 'customer' : 'pekerja');
        return {
            dari: dari,
            teks: c.pesan,
            nama: c.pengirim,
            waktu: Date.parse(String(c.waktu).replace(' ', 'T')) || Date.now()
        };
    }

    var API = {
        muat: function () {
            return fetch('../chat/get_chat.php?struk_id=' + encodeURIComponent(strukId), { credentials: 'same-origin' })
                .then(function (r) {
                    return r.json().then(function (j) {
                        if (!r.ok) throw new Error(j.error || 'Chat gagal dimuat.');
                        return j;
                    });
                })
                .then(function (j) { return (j.chats || []).map(petakan); });
        },
        kirim: function (teks) {
            var fd = new FormData();
            fd.append('struk_id', strukId);
            fd.append('pesan', teks);
            fd.append('csrf', csrf.value);
            return fetch('../chat/send_chat.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (!j.success) throw new Error(j.error || 'Pesan gagal dikirim.');
                });
        }
    };

    /* ---------- Tampilan ---------- */
    function jam(ms) {
        var d = new Date(ms);
        return ('0' + d.getHours()).slice(-2) + '.' + ('0' + d.getMinutes()).slice(-2);
    }

    function tanggalLabel(ms) {
        var d = new Date(ms), h = new Date();
        if (d.toDateString() === h.toDateString()) return 'Hari ini';
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    function buatGelembung(p) {
        var el = document.createElement('div');
        var saya_ = p.dari === peran;
        el.className = 'msg ' + (saya_ ? 'msg-saya' : 'msg-lawan');
        var isi = document.createElement('span');
        isi.className = 'msg-teks';
        isi.textContent = p.teks;                 // textContent: isi pesan tidak pernah dibaca sebagai HTML
        var info = document.createElement('small');
        info.textContent = (saya_ ? '' : (p.dari === 'customer' ? 'Pelanggan · ' : 'Pekerja · ')) + jam(p.waktu);
        el.appendChild(isi);
        el.appendChild(info);
        return el;
    }

    function gambar(data) {
        log.textContent = '';
        var tglTerakhir = '';
        data.forEach(function (p) {
            var t = tanggalLabel(p.waktu);
            if (t !== tglTerakhir) {
                var sep = document.createElement('div');
                sep.className = 'msg-tanggal';
                sep.textContent = t;
                log.appendChild(sep);
                tglTerakhir = t;
            }
            log.appendChild(buatGelembung(p));
        });
        log.scrollTop = log.scrollHeight;
    }

    function tampilGalat(pesan) {
        galat.textContent = pesan || '';
        galat.hidden = !pesan;
    }

    function muatLagi() {
        return API.muat().then(function (data) { tampilGalat(''); gambar(data); })
                         .catch(function (e) { tampilGalat(e.message); });
    }

    /* ---------- Kirim pesan ---------- */
    function kirimPesan() {
        var teks = input.value.replace(/\s+/g, ' ').trim();
        if (!teks || mengirim || status !== 'aktif') return;
        mengirim = true;
        kirim.disabled = true;
        API.kirim(teks)
            .then(function () { input.value = ''; tampilGalat(''); return muatLagi(); })
            .catch(function (e) { tampilGalat(e.message); })
            .then(function () {
                mengirim = false;
                kirim.disabled = false;
                input.focus();
            });
    }

    if (kirim && input) {
        kirim.addEventListener('click', kirimPesan);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); kirimPesan(); }
        });
    }

    muatLagi();
    // Muat ulang berkala supaya balasan admin/pekerja langsung terlihat
    if (status !== 'tutup') {
        window.setInterval(function () { if (!document.hidden) muatLagi(); }, 5000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) muatLagi(); });
    }
    if (status === 'aktif') input.focus();
})();
