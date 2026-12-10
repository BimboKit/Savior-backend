/* Peningkatan kecil (opsional). Semua halaman tetap berfungsi tanpa file ini. */
(function () {
    // Tampilkan / sembunyikan password
    document.querySelectorAll('.eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('show', show);
        });
    });

    // Kotak OTP: pindah otomatis, backspace, tempel
    var otp = document.querySelector('.otp');
    if (otp) {
        var boxes = Array.prototype.slice.call(otp.querySelectorAll('input'));
        boxes.forEach(function (b, i) {
            b.addEventListener('input', function () {
                b.value = b.value.replace(/\D/g, '').slice(-1);
                if (b.value && boxes[i + 1]) boxes[i + 1].focus();
            });
            b.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus();
            });
            b.addEventListener('paste', function (e) {
                var t = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                if (!t) return;
                e.preventDefault();
                boxes.forEach(function (x, k) { x.value = t[k] || ''; });
                (boxes[Math.min(t.length, boxes.length - 1)]).focus();
            });
        });
        if (!otp.classList.contains('invalid')) boxes[0].focus();
    }

    // Isian jumlah (Jastip): subtotal menu
    function rp(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }

    var qty = document.querySelector('[data-qty]');
    if (qty) {
        var qi = qty.querySelector('input');
        var harga = parseInt(qty.getAttribute('data-harga'), 10);
        var upd = function () {
            var q = Math.max(1, parseInt(qi.value, 10) || 1);
            qi.value = q;
            var sub = harga * q;
            document.getElementById('sub-pesanan').textContent = q + 'x ' + rp(harga);
        };
        qi.addEventListener('input', upd);
        qi.addEventListener('change', upd);
    }

    // Link lokasi: wajib tautan Google Maps (cek sebelum formulir terkirim, sama dengan aturan di server)
    function linkMapsValid(v) {
        var u;
        try { u = new URL(v.trim()); } catch (e) { return false; }
        if (u.protocol !== 'https:') return false;
        var h = u.hostname.toLowerCase(), p = u.pathname;
        if (h === 'maps.app.goo.gl') return p.replace(/\//g, '').length > 0;
        if (h === 'goo.gl') return p.indexOf('/maps') === 0;
        if (/^(www\.)?google\.[a-z]{2,3}(\.[a-z]{2})?$/.test(h)) return p.indexOf('/maps') === 0;
        if (/^maps\.google\.[a-z]{2,3}(\.[a-z]{2})?$/.test(h)) return true;
        return false;
    }
    document.querySelectorAll('input[data-link-maps]').forEach(function (inp) {
        var cek = function () {
            inp.setCustomValidity(inp.value === '' || linkMapsValid(inp.value) ? '' :
                'Tempel link Google Maps yang valid, misalnya https://maps.app.goo.gl/xxxx');
        };
        inp.addEventListener('input', cek);
        inp.addEventListener('blur', function () { cek(); if (inp.value !== '') inp.reportValidity(); });
        cek();
    });

    // Popup: peringatan sebelum menutup bila formulir sudah diisi + cegah kirim ganda
    var sheet = document.querySelector('.sheet');
    var form = sheet && sheet.querySelector('form');
    if (form) {
        var layer = sheet.parentNode;
        var kf = layer.querySelector('.konfirmasi');
        var sending = false;

        // Formulir dianggap "terisi" bila ada isian yang berbeda dari nilai awalnya
        var terisi = function () {
            return Array.prototype.some.call(form.elements, function (el) {
                if (!el.name || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return false;
                if (el.type === 'radio' || el.type === 'checkbox') return el.checked !== el.defaultChecked;
                return el.value !== el.defaultValue;
            });
        };

        // Area gelap di sekitar popup, tombol X, dan tombol kembali
        layer.querySelectorAll('.scrim, .sheet-head a').forEach(function (a) {
            a.addEventListener('click', function (e) {
                if (sending || !kf || !terisi()) return;   // kosong / sudah dikirim: tutup biasa
                e.preventDefault();
                kf.querySelector('[data-kf="tutup"]').setAttribute('href', a.getAttribute('href'));
                kf.hidden = false;
                kf.querySelector('[data-kf="tetap"]').focus();
            });
        });
        if (kf) {
            kf.querySelector('[data-kf="tetap"]').addEventListener('click', function () { kf.hidden = true; });
            kf.addEventListener('click', function (e) { if (e.target === kf) kf.hidden = true; });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') kf.hidden = true; });
        }

        // Tombol kirim dikunci setelah ditekan agar pesanan tidak masuk berkali-kali
        form.addEventListener('submit', function () {
            if (sending) return;
            sending = true;
            var btn = form.querySelector('[type="submit"]');
            if (btn) { btn.setAttribute('data-t', btn.textContent); btn.disabled = true; btn.textContent = 'Memproses...'; }
        });
        // Kembali dengan tombol back browser: buka kunci tombol kirim
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            sending = false;
            var btn = form.querySelector('[type="submit"]');
            if (btn) { btn.disabled = false; btn.textContent = btn.getAttribute('data-t') || 'Pesan Sekarang'; }
        });
    }

    // Kartu estimasi biaya: tarif dasar tetap + berat (Kg), format "Rp. 5.000"
    function rp2(n) { return 'Rp. ' + Math.round(n).toLocaleString('id-ID'); }
    var est = document.querySelector('[data-estimasi]');
    if (est) {
        var berat = document.querySelector('input[name="berat"]');
        var set = function (id, t) { var n = document.getElementById(id); if (n) n.textContent = t; };
        var calc = function () {
            var kg = berat ? (parseFloat((berat.value || '0').replace(',', '.')) || 0) : 0;
            var dasar = parseInt(est.getAttribute('data-dasar'), 10) || 0;
            var perkg = parseInt(est.getAttribute('data-perkg'), 10) || 0;
            var tBerat = Math.ceil(kg) * perkg;
            set('est-total', rp2(dasar + tBerat));
            set('est-berat', rp2(tBerat));
            set('est-kg', '(' + kg + ' Kg)');
        };
        if (berat) berat.addEventListener('input', calc);
        calc();
    }

    // Helper toast dinamis untuk aksi AJAX & tombol salin
    function tampilkanToast(pesan) {
        if (!pesan) return;
        var t = document.querySelector('.toast');
        if (!t) {
            t = document.createElement('div');
            t.className = 'toast';
            t.setAttribute('role', 'status');
            document.body.appendChild(t);
        }
        t.textContent = pesan;
        t.style.animation = 'none';
        void t.offsetWidth;
        t.style.animation = '';
    }

    // Muat ulang bagian halaman tertentu tanpa full-page reload
    function segarkanBagian(selector, url) {
        return fetch(url || window.location.href, { headers: { 'Cache-Control': 'no-cache' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var baru = doc.querySelector(selector);
                var lama = document.querySelector(selector);
                if (baru && lama) {
                    lama.replaceWith(baru);
                    pasangCustomSelect(baru);
                    terapkanSemuaFilter();
                }
                // Sinkronkan juga poll signature & badge notifikasi jika ada
                var appBaru = doc.querySelector('[data-poll-sig]');
                var appLama = document.querySelector('[data-poll-sig]');
                if (appBaru && appLama) {
                    appLama.setAttribute('data-poll-sig', appBaru.getAttribute('data-poll-sig'));
                }
            })
            .catch(function () {});
    }

    // Kirim form via AJAX (fetch) tanpa reload halaman
    function kirimAjaxForm(f) {
        var btn = f.querySelector('[type="submit"]');
        var teksAsli = btn ? btn.textContent : '';
        if (btn) { btn.disabled = true; btn.textContent = 'Memproses...'; }

        return fetch(f.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(f),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            tampilkanToast(res.pesan || (res.ok ? 'Berhasil.' : 'Gagal memproses.'));
            if (!res.ok) return;

            var mode = f.getAttribute('data-ajax');
            if (mode === 'profil') {
                var aksi = (f.querySelector('input[name="aksi"]') || {}).value;
                if (aksi === 'ubahnama' && res.nama) {
                    var pin = f.querySelector('input[name="nama_baru"]');
                    var act = f.querySelector('.edit-aksi');
                    var pen = f.querySelector('.edit-btn');
                    if (pin) { pin.value = res.nama; pin.readOnly = true; }
                    if (act) act.hidden = true;
                    if (pen) pen.hidden = false;
                    var greet = document.querySelector('.banner-text h2');
                    if (greet) greet.textContent = 'Hi, ' + res.nama + '!';
                } else if (aksi === 'ubahsandi') {
                    f.reset();
                    var det = f.closest('details');
                    if (det) det.open = false;
                }
            } else if (mode === 'dashboard') {
                segarkanBagian('.orders-wrap');
            } else if (mode === 'pekerja') {
                segarkanBagian('.pekerja-grid');
            } else if (mode === 'admin') {
                // Tampilkan kotak kredensial bila ada
                if (res.kredensial) {
                    var box = document.getElementById('kredensial-box');
                    if (box) {
                        box.querySelector('[data-cred-label]').textContent = 'Info Login ' + (res.kredensial.label || 'Akun') + ':';
                        box.querySelector('[data-cred-email]').textContent = res.kredensial.email || '';
                        box.querySelector('[data-cred-pass]').textContent = res.kredensial.password || '';
                        var btnSalin = box.querySelector('[data-salin]');
                        if (btnSalin) {
                            btnSalin.setAttribute('data-salin', 'Email: ' + res.kredensial.email + '\nKata Sandi: ' + res.kredensial.password);
                        }
                        box.hidden = false;
                    }
                }
                var aksiAdm = (f.querySelector('input[name="aksi"]') || {}).value;
                if (aksiAdm === 'tambahpekerja' || aksiAdm === 'tambahcustomer') {
                    f.reset();
                }
                segarkanBagian('.admin-grid', f.getAttribute('action') || window.location.href);
            }
        })
        .catch(function () {
            tampilkanToast('Koneksi bermasalah. Silakan coba lagi.');
        })
        .finally(function () {
            if (btn) { btn.disabled = false; btn.textContent = teksAsli; }
        });
    }

    // Kotak konfirmasi umum (delegasi event agar tetap jalan setelah DOM diganti AJAX)
    var kdlg = null;
    function dialogKonfirmasi() {
        if (kdlg) return kdlg;
        kdlg = document.createElement('div');
        kdlg.className = 'konfirmasi kdlg';
        kdlg.hidden = true;
        kdlg.setAttribute('role', 'alertdialog');
        kdlg.setAttribute('aria-modal', 'true');
        kdlg.innerHTML = '<div class="konfirmasi-box"><h3></h3><p></p><div class="konfirmasi-aksi">' +
            '<button class="btn btn-primary" type="button" data-k="ya">Ya</button>' +
            '<button class="btn btn-outline" type="button" data-k="tidak">Batal</button></div></div>';
        document.body.appendChild(kdlg);
        kdlg.addEventListener('click', function (e) { if (e.target === kdlg) kdlg.hidden = true; });
        kdlg.querySelector('[data-k="tidak"]').addEventListener('click', function () { kdlg.hidden = true; });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') kdlg.hidden = true; });
        return kdlg;
    }

    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || f.tagName !== 'FORM') return;

        if (f.hasAttribute('data-konfirmasi')) {
            e.preventDefault();
            var d = dialogKonfirmasi();
            d.querySelector('h3').textContent = f.getAttribute('data-konfirmasi');
            d.querySelector('p').textContent = f.getAttribute('data-detail') || '';
            var ya = d.querySelector('[data-k="ya"]');
            var baru = ya.cloneNode(true);
            baru.textContent = f.getAttribute('data-ya') || 'Ya';
            ya.parentNode.replaceChild(baru, ya);
            baru.addEventListener('click', function () {
                baru.disabled = true;
                d.hidden = true;
                if (f.hasAttribute('data-ajax')) {
                    kirimAjaxForm(f);
                } else {
                    f.submit();
                }
            });
            d.hidden = false;
            baru.focus();
            return;
        }

        if (f.hasAttribute('data-ajax')) {
            e.preventDefault();
            kirimAjaxForm(f);
        }
    });

    // Tombol salin kredensial / email ke clipboard
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-salin]');
        if (!btn) return;
        var teks = btn.getAttribute('data-salin') || '';
        if (!teks) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(teks).then(function () {
                tampilkanToast('Berhasil disalin ke clipboard!');
            }).catch(function () {
                tampilkanToast('Gagal menyalin otomatis. Salin manual dari layar.');
            });
        } else {
            tampilkanToast('Salin manual: ' + teks);
        }
    });

    // Pencarian, filter & sorting real-time di Admin Panel
    function statusCocok(statusItem, filterVal) {
        if (!filterVal) return true;
        if (filterVal === 'BELUM_SELESAI') {
            return statusItem === 'PENDING' || statusItem === 'ACCEPTED' || statusItem === 'ON_PROGRESS';
        }
        return statusItem === filterVal;
    }
    function bobotSelesai(statusItem) {
        // 0 = belum selesai (aktif), 1 = sudah selesai, 2 = dibatalkan
        if (statusItem === 'PENDING' || statusItem === 'ACCEPTED' || statusItem === 'ON_PROGRESS') return 0;
        if (statusItem === 'COMPLETED') return 1;
        return 2;
    }
    function terapkanFilter(box) {
        var inp = box.querySelector('[data-filter-input]');
        var sel = box.querySelector('[data-filter-status]');
        var srt = box.querySelector('[data-filter-sort]');
        var q = inp ? inp.value.trim().toLowerCase() : '';
        var st = sel ? sel.value : '';
        var sortMode = srt ? srt.value : '';
        var items = Array.prototype.slice.call(box.querySelectorAll('[data-cari]'));

        if (sortMode && items.length > 1) {
            var parent = items[0].parentNode;
            items.sort(function (a, b) {
                var wa = parseInt(a.getAttribute('data-waktu') || '0', 10);
                var wb = parseInt(b.getAttribute('data-waktu') || '0', 10);
                var sa = bobotSelesai(a.getAttribute('data-status') || '');
                var sb = bobotSelesai(b.getAttribute('data-status') || '');
                if (sortMode === 'terlama') return wa - wb;
                if (sortMode === 'belum_dulu') return (sa !== sb) ? (sa - sb) : (wb - wa);
                if (sortMode === 'selesai_dulu') return (sa !== sb) ? ((sa === 1 ? -1 : sa + 1) - (sb === 1 ? -1 : sb + 1)) : (wb - wa);
                return wb - wa; // terbaru
            });
            items.forEach(function (el) { parent.appendChild(el); });
        }

        var tampil = 0;
        items.forEach(function (el) {
            var teks = el.getAttribute('data-cari') || '';
            var status = el.getAttribute('data-status') || '';
            var cocok = (!q || teks.indexOf(q) !== -1) && statusCocok(status, st);
            el.hidden = !cocok;
            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        var empty = box.querySelector('[data-filter-empty]');
        if (empty) {
            var hideEmpty = items.length === 0 || tampil > 0;
            empty.hidden = hideEmpty;
            empty.style.display = hideEmpty ? 'none' : '';
        }
    }
    function terapkanSemuaFilter() {
        document.querySelectorAll('[data-filter-box]').forEach(terapkanFilter);
    }

    // Custom Dropdown (menggantikan <select> native di filter-bar agar opsi drop tampil modern)
    function pasangCustomSelect(root) {
        (root || document).querySelectorAll('.filter-bar select').forEach(function (sel) {
            if (sel.dataset.cselectReady) return;
            sel.dataset.cselectReady = '1';
            sel.classList.add('sr');
            sel.tabIndex = -1;

            var wrap = document.createElement('div');
            wrap.className = 'cselect';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cselect-btn';
            btn.setAttribute('aria-haspopup', 'listbox');
            btn.setAttribute('aria-expanded', 'false');
            var labelSpan = document.createElement('span');
            labelSpan.textContent = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent : '';
            btn.appendChild(labelSpan);
            btn.insertAdjacentHTML('beforeend', '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>');

            var menu = document.createElement('div');
            menu.className = 'cselect-menu';
            menu.setAttribute('role', 'listbox');
            menu.hidden = true;

            Array.prototype.forEach.call(sel.options, function (opt, idx) {
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'cselect-opt' + (idx === sel.selectedIndex ? ' on' : '');
                item.setAttribute('role', 'option');
                item.setAttribute('data-val', opt.value);
                item.textContent = opt.textContent;
                item.addEventListener('click', function () {
                    sel.value = opt.value;
                    labelSpan.textContent = opt.textContent;
                    menu.querySelectorAll('.cselect-opt').forEach(function (o) { o.classList.remove('on'); });
                    item.classList.add('on');
                    menu.hidden = true;
                    wrap.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                });
                menu.appendChild(item);
            });

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var akanBuka = menu.hidden;
                document.querySelectorAll('.cselect.open').forEach(function (c) {
                    c.classList.remove('open');
                    var m = c.querySelector('.cselect-menu');
                    var b = c.querySelector('.cselect-btn');
                    if (m) m.hidden = true;
                    if (b) b.setAttribute('aria-expanded', 'false');
                });
                if (akanBuka) {
                    menu.hidden = false;
                    wrap.classList.add('open');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });

            wrap.appendChild(btn);
            wrap.appendChild(menu);
            sel.parentNode.insertBefore(wrap, sel.nextSibling);
        });
    }
    pasangCustomSelect(document);
    document.addEventListener('click', function () {
        document.querySelectorAll('.cselect.open').forEach(function (c) {
            c.classList.remove('open');
            var m = c.querySelector('.cselect-menu');
            var b = c.querySelector('.cselect-btn');
            if (m) m.hidden = true;
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    });
    document.addEventListener('input', function (e) {
        var box = e.target.closest('[data-filter-box]');
        if (box && e.target.matches('[data-filter-input]')) terapkanFilter(box);
    });
    document.addEventListener('change', function (e) {
        var box = e.target.closest('[data-filter-box]');
        if (box && e.target.matches('[data-filter-status], [data-filter-sort]')) terapkanFilter(box);
    });

    // Polling AJAX berkala (setiap 15 detik, hanya saat tab aktif) untuk Dashboard Customer & Portal Pekerja
    var pollRoot = document.querySelector('[data-poll-url]');
    if (pollRoot) {
        setInterval(function () {
            // Jangan ganggu saat tab tidak aktif atau user sedang membuka popup/sheet/dialog
            if (document.hidden || document.querySelector('.sheet-layer') || (kdlg && !kdlg.hidden)) return;
            var url = pollRoot.getAttribute('data-poll-url');
            var sigLama = pollRoot.getAttribute('data-poll-sig');
            var target = pollRoot.getAttribute('data-poll-target');

            fetch(url, { headers: { 'Cache-Control': 'no-cache' } })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.ok) return;
                    // Update titik merah notifikasi (khusus customer)
                    if (typeof res.notifBaru === 'number') {
                        var notifBtn = document.querySelector('[data-notif-btn]');
                        if (notifBtn) {
                            var dot = notifBtn.querySelector('.badge-dot');
                            if (res.notifBaru > 0 && !dot) {
                                dot = document.createElement('i');
                                dot.className = 'badge-dot';
                                notifBtn.appendChild(dot);
                            } else if (res.notifBaru === 0 && dot) {
                                dot.remove();
                            }
                        }
                    }
                    if (res.sig && res.sig !== sigLama && target) {
                        pollRoot.setAttribute('data-poll-sig', res.sig);
                        segarkanBagian(target);
                    }
                })
                .catch(function () {});
        }, 15000);
    }

    // Kartu "Layanan Sedang Aktif": panah membuka/menutup daftar pekerja
    document.querySelectorAll('[data-buka]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = document.getElementById(btn.getAttribute('data-buka'));
            var buka = btn.getAttribute('aria-expanded') !== 'true';
            btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
            if (box) box.hidden = !buka;
        });
    });

    // Edit nama di Profil: tombol pensil membuka kolom untuk diedit
    var pf = document.querySelector('[data-edit-nama]');
    if (pf) {
        var pin = pf.querySelector('input[name="nama_baru"]');
        var aksi = pf.querySelector('.edit-aksi');
        var pen = pf.querySelector('.edit-btn');
        var awal = pin.value;
        var tutup = function () { pin.value = awal; pin.readOnly = true; aksi.hidden = true; pen.hidden = false; };
        pen.addEventListener('click', function () {
            pin.readOnly = false; aksi.hidden = false; pen.hidden = true;
            pin.focus(); pin.setSelectionRange(pin.value.length, pin.value.length);
        });
        pf.querySelector('[data-batal]').addEventListener('click', tutup);
    }
})();
