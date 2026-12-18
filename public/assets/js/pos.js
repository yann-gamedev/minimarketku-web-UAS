(function () {
    'use strict';

    var root = document.querySelector('[data-pos]');
    if (!root) {
        return;
    }

    var csrf = root.getAttribute('data-csrf') || '';
    var searchInput = document.getElementById('pos-cari');
    var resultsList = document.getElementById('pos-hasil');
    var statusEl = document.getElementById('pos-status');
    var cartPanel = document.getElementById('pos-keranjang');
    var successPanel = document.getElementById('pos-sukses');
    var customerInput = document.getElementById('pos-pelanggan');
    var banner = document.getElementById('pos-banner');
    var emptyEl = document.getElementById('pos-empty');
    var itemsList = document.getElementById('pos-items');
    var totalItemEl = document.getElementById('pos-total-item');
    var totalHargaEl = document.getElementById('pos-total-harga');
    var saveButton = document.getElementById('pos-simpan');
    var successId = document.getElementById('pos-sukses-id');
    var successItem = document.getElementById('pos-sukses-item');
    var successTotal = document.getElementById('pos-sukses-total');
    var printLink = document.getElementById('pos-cetak');
    var newButton = document.getElementById('pos-baru');

    if (!searchInput || !resultsList || !cartPanel || !successPanel || !saveButton) {
        return;
    }

    var state = {
        items: [],
        results: [],
        activeIndex: -1,
        timer: null,
        requestSeq: 0,
        saving: false,
        errorId: null
    };

    function formatAngka(value) {
        var n = Math.trunc(Math.abs(Number(value) || 0));
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatRupiah(value) {
        var n = Number(value) || 0;
        return (n < 0 ? '-' : '') + 'Rp ' + formatAngka(n);
    }

    function showBanner(message) {
        banner.textContent = message;
        banner.hidden = false;
    }

    function hideBanner() {
        banner.textContent = '';
        banner.hidden = true;
    }

    function findItem(idProduk) {
        for (var i = 0; i < state.items.length; i++) {
            if (state.items[i].id_produk === idProduk) {
                return state.items[i];
            }
        }
        return null;
    }

    function resetSearch() {
        state.requestSeq += 1;
        if (state.timer !== null) {
            window.clearTimeout(state.timer);
            state.timer = null;
        }
        searchInput.value = '';
        state.results = [];
        state.activeIndex = -1;
        statusEl.textContent = '';
        renderResults();
    }

    function renderResults() {
        resultsList.textContent = '';

        if (state.results.length === 0) {
            resultsList.hidden = true;
            return;
        }

        resultsList.hidden = false;

        state.results.forEach(function (product, index) {
            var li = document.createElement('li');
            li.setAttribute('role', 'presentation');

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'pos-result';
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', index === state.activeIndex ? 'true' : 'false');
            if (index === state.activeIndex) {
                button.classList.add('is-active');
            }

            var habis = Number(product.stok) <= 0;
            if (habis) {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
                button.classList.add('is-disabled');
            }

            var main = document.createElement('span');
            main.className = 'pos-result-main';

            var code = document.createElement('span');
            code.className = 'pos-result-code mono';
            code.textContent = product.kode_produk || '';

            var name = document.createElement('span');
            name.className = 'pos-result-name';
            name.textContent = product.nama_produk || '';

            main.appendChild(code);
            main.appendChild(name);

            var side = document.createElement('span');
            side.className = 'pos-result-side';

            var price = document.createElement('span');
            price.className = 'pos-result-price num';
            price.textContent = formatRupiah(product.harga);

            side.appendChild(price);

            if (habis) {
                var badge = document.createElement('span');
                badge.className = 'badge badge-danger';
                badge.textContent = 'Habis';
                side.appendChild(badge);
            } else {
                var stock = document.createElement('span');
                stock.className = 'pos-result-stock';
                stock.textContent = 'Stok ' + formatAngka(product.stok);
                side.appendChild(stock);
            }

            button.appendChild(main);
            button.appendChild(side);

            if (!habis) {
                button.addEventListener('click', function () {
                    addToCart(product);
                });
            }

            li.appendChild(button);
            resultsList.appendChild(li);
        });
    }

    function fetchProducts(query, seq) {
        fetch('/api/produk/cari?q=' + encodeURIComponent(query), {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                if (seq !== state.requestSeq) {
                    return;
                }
                if (!data || !Array.isArray(data.produk)) {
                    throw new Error('Format respons tidak valid');
                }

                state.results = data.produk;
                state.activeIndex = -1;
                for (var i = 0; i < state.results.length; i++) {
                    if (Number(state.results[i].stok) > 0) {
                        state.activeIndex = i;
                        break;
                    }
                }
                statusEl.textContent = state.results.length === 0 ? 'Produk tidak ditemukan.' : '';
                renderResults();
            })
            .catch(function () {
                if (seq !== state.requestSeq) {
                    return;
                }
                state.results = [];
                state.activeIndex = -1;
                statusEl.textContent = 'Gagal memuat produk. Coba lagi.';
                renderResults();
            });
    }

    function moveActive(step) {
        var n = state.results.length;
        if (n === 0) {
            return;
        }

        var start = state.activeIndex;
        for (var i = 1; i <= n; i++) {
            var idx;
            if (start < 0) {
                idx = step > 0 ? i - 1 : n - i;
            } else {
                idx = (((start + (step * i)) % n) + n) % n;
            }
            if (Number(state.results[idx].stok) > 0) {
                state.activeIndex = idx;
                break;
            }
        }

        renderResults();
        var activeButton = resultsList.querySelector('.pos-result.is-active');
        if (activeButton && typeof activeButton.scrollIntoView === 'function') {
            activeButton.scrollIntoView({ block: 'nearest' });
        }
    }

    function addToCart(product) {
        if (state.saving || !product || Number(product.stok) <= 0) {
            return;
        }

        var id = Number(product.id_produk);
        var existing = findItem(id);
        if (existing) {
            existing.stok = Number(product.stok);
            existing.harga = Number(product.harga);
            if (existing.qty >= 999) {
                showBanner('Jumlah tiap produk maksimal 999.');
                return;
            }
            existing.qty += 1;
        } else {
            state.items.push({
                id_produk: id,
                kode_produk: String(product.kode_produk || ''),
                nama_produk: String(product.nama_produk || ''),
                harga: Number(product.harga) || 0,
                stok: Number(product.stok) || 0,
                qty: 1
            });
        }

        state.errorId = null;
        hideBanner();
        resetSearch();
        renderCart();
        searchInput.focus();
    }

    function renderCart() {
        itemsList.textContent = '';

        if (state.items.length === 0) {
            emptyEl.hidden = false;
            itemsList.hidden = true;
        } else {
            emptyEl.hidden = true;
            itemsList.hidden = false;
        }

        var totalQty = 0;
        var totalHarga = 0;

        state.items.forEach(function (item) {
            totalQty += item.qty;
            totalHarga += item.harga * item.qty;

            var li = document.createElement('li');
            li.className = 'pos-item';
            li.setAttribute('data-id', String(item.id_produk));
            if (state.errorId !== null && item.id_produk === state.errorId) {
                li.classList.add('has-error');
            }
            if (item.qty > item.stok) {
                li.classList.add('has-warning');
            }

            var rowTop = document.createElement('div');
            rowTop.className = 'pos-item-row';

            var name = document.createElement('span');
            name.className = 'pos-item-name';
            name.textContent = item.nama_produk;

            var controls = document.createElement('div');
            controls.className = 'pos-item-controls';

            var minus = document.createElement('button');
            minus.type = 'button';
            minus.className = 'qty-btn';
            minus.textContent = '-';
            minus.setAttribute('data-action', 'kurang');
            minus.setAttribute('aria-label', 'Kurangi jumlah ' + item.nama_produk);
            minus.disabled = state.saving || item.qty <= 1;
            minus.addEventListener('click', function () {
                changeQty(item.id_produk, -1, 'kurang');
            });

            var qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.className = 'qty-input';
            qtyInput.min = '1';
            qtyInput.max = '999';
            qtyInput.step = '1';
            qtyInput.setAttribute('inputmode', 'numeric');
            qtyInput.setAttribute('aria-label', 'Jumlah ' + item.nama_produk);
            qtyInput.value = String(item.qty);
            qtyInput.disabled = state.saving;
            qtyInput.addEventListener('change', function () {
                setQty(item.id_produk, qtyInput.value);
            });
            qtyInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    if (event.ctrlKey || event.metaKey) {
                        qtyInput.blur();
                        return;
                    }
                    event.preventDefault();
                    qtyInput.blur();
                }
            });

            var plus = document.createElement('button');
            plus.type = 'button';
            plus.className = 'qty-btn';
            plus.textContent = '+';
            plus.setAttribute('data-action', 'tambah');
            plus.setAttribute('aria-label', 'Tambah jumlah ' + item.nama_produk);
            plus.disabled = state.saving || item.qty >= 999;
            plus.addEventListener('click', function () {
                changeQty(item.id_produk, 1, 'tambah');
            });

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'remove-btn';
            remove.textContent = '\u00d7';
            remove.setAttribute('data-action', 'hapus');
            remove.setAttribute('aria-label', 'Hapus ' + item.nama_produk + ' dari keranjang');
            remove.title = 'Hapus';
            remove.disabled = state.saving;
            remove.addEventListener('click', function () {
                removeItem(item.id_produk);
            });

            controls.appendChild(minus);
            controls.appendChild(qtyInput);
            controls.appendChild(plus);
            controls.appendChild(remove);

            rowTop.appendChild(name);
            rowTop.appendChild(controls);

            var rowBottom = document.createElement('div');
            rowBottom.className = 'pos-item-row';

            var price = document.createElement('span');
            price.className = 'pos-item-price';
            price.textContent = formatRupiah(item.harga) + ' \u00b7 ' + item.kode_produk;

            var subtotal = document.createElement('span');
            subtotal.className = 'pos-item-subtotal num';
            subtotal.textContent = formatRupiah(item.harga * item.qty);

            rowBottom.appendChild(price);
            rowBottom.appendChild(subtotal);

            li.appendChild(rowTop);
            li.appendChild(rowBottom);

            if (item.qty > item.stok) {
                var warning = document.createElement('p');
                warning.className = 'pos-item-warning';
                warning.textContent = 'Stok tersisa ' + formatAngka(item.stok);
                li.appendChild(warning);
            }

            itemsList.appendChild(li);
        });

        totalItemEl.textContent = formatAngka(totalQty) + ' item';
        totalHargaEl.textContent = formatRupiah(totalHarga);
    }

    function focusControl(idProduk, action) {
        var row = itemsList.querySelector('.pos-item[data-id="' + String(idProduk) + '"]');
        if (!row) {
            return;
        }
        var button = row.querySelector('[data-action="' + action + '"]');
        if (button && !button.disabled) {
            button.focus();
        } else {
            var input = row.querySelector('.qty-input');
            if (input && !input.disabled) {
                input.focus();
            }
        }
    }

    function changeQty(idProduk, delta, action) {
        if (state.saving) {
            return;
        }
        var item = findItem(idProduk);
        if (!item) {
            return;
        }

        var next = item.qty + delta;
        if (next < 1) {
            next = 1;
        }
        if (next > 999) {
            next = 999;
        }
        if (next === item.qty) {
            return;
        }

        item.qty = next;
        state.errorId = null;
        hideBanner();
        renderCart();
        focusControl(idProduk, action);
    }

    function setQty(idProduk, rawValue) {
        if (state.saving) {
            return;
        }
        var item = findItem(idProduk);
        if (!item) {
            return;
        }

        var parsed = parseInt(String(rawValue), 10);
        if (!isFinite(parsed) || parsed < 1) {
            parsed = 1;
        }
        if (parsed > 999) {
            parsed = 999;
        }

        if (parsed !== item.qty) {
            item.qty = parsed;
            state.errorId = null;
            hideBanner();
        }
        renderCart();
    }

    function removeItem(idProduk) {
        if (state.saving) {
            return;
        }
        state.items = state.items.filter(function (item) {
            return item.id_produk !== idProduk;
        });
        state.errorId = null;
        hideBanner();
        renderCart();
        searchInput.focus();
    }

    function setLocked(locked) {
        root.classList.toggle('is-saving', locked);
        cartPanel.querySelectorAll('input, button').forEach(function (el) {
            el.disabled = locked;
        });
        searchInput.disabled = locked;
        resultsList.querySelectorAll('button').forEach(function (el) {
            el.disabled = locked || el.classList.contains('is-disabled');
        });
    }

    function showSuccess(data) {
        state.saving = false;
        var id = String(data.id || '');
        successId.textContent = id;
        successItem.textContent = formatAngka(Number(data.total_item) || 0) + ' item';
        successTotal.textContent = formatRupiah(Number(data.total_harga) || 0);
        printLink.setAttribute('href', '/transaksi/' + encodeURIComponent(id) + '/struk');
        cartPanel.hidden = true;
        successPanel.hidden = false;
        newButton.focus();
    }

    function simpan() {
        if (state.saving) {
            return;
        }
        if (!successPanel.hidden) {
            return;
        }
        if (state.items.length === 0) {
            showBanner('Keranjang masih kosong. Tambahkan produk terlebih dahulu.');
            searchInput.focus();
            return;
        }
        if (state.items.length > 50) {
            showBanner('Jumlah item transaksi maksimal 50 baris.');
            return;
        }

        hideBanner();
        state.errorId = null;
        state.saving = true;
        setLocked(true);
        saveButton.disabled = true;
        saveButton.textContent = 'Menyimpan...';
        renderCart();

        var payload = {
            csrf: csrf,
            nama_pelanggan: customerInput.value,
            items: state.items.map(function (item) {
                return { id_produk: item.id_produk, qty: item.qty };
            })
        };

        fetch('/pos/simpan', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var data = null;
                    try {
                        data = JSON.parse(text);
                    } catch (err) {
                        data = null;
                    }
                    return { status: response.status, data: data };
                });
            })
            .then(function (out) {
                if (out.status === 200 && out.data && out.data.ok === true) {
                    showSuccess(out.data);
                    return;
                }

                var data = out.data || {};
                state.saving = false;
                setLocked(false);

                if (out.status === 403 && !out.data) {
                    renderCart();
                    showBanner('Token keamanan tidak valid atau sesi telah berakhir. Muat ulang halaman lalu coba lagi.');
                    saveButton.disabled = false;
                    saveButton.textContent = 'Simpan (Ctrl+Enter)';
                    return;
                }

                if (data.jenis === 'stok' && data.id_produk_gagal !== null && data.id_produk_gagal !== undefined) {
                    state.errorId = Number(data.id_produk_gagal);
                    var item = findItem(state.errorId);
                    if (item && typeof data.stok_tersedia === 'number') {
                        item.stok = data.stok_tersedia;
                    }
                    renderCart();
                    showBanner(data.pesan || 'Stok produk tidak cukup.');
                } else {
                    renderCart();
                    showBanner(data.pesan || 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.');
                }

                saveButton.disabled = false;
                saveButton.textContent = 'Simpan (Ctrl+Enter)';
                searchInput.focus();
            })
            .catch(function () {
                state.saving = false;
                setLocked(false);
                renderCart();
                saveButton.disabled = false;
                saveButton.textContent = 'Simpan (Ctrl+Enter)';
                showBanner('Terjadi kesalahan sistem. Coba lagi atau hubungi admin.');
                searchInput.focus();
            });
    }

    searchInput.addEventListener('input', function () {
        var query = searchInput.value.trim();
        state.requestSeq += 1;
        var seq = state.requestSeq;

        if (state.timer !== null) {
            window.clearTimeout(state.timer);
            state.timer = null;
        }

        if (query === '') {
            state.results = [];
            state.activeIndex = -1;
            statusEl.textContent = '';
            renderResults();
            return;
        }

        statusEl.textContent = 'Memuat...';
        state.timer = window.setTimeout(function () {
            state.timer = null;
            fetchProducts(query, seq);
        }, 200);
    });

    searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (state.results.length === 0) {
                return;
            }
            event.preventDefault();
            moveActive(event.key === 'ArrowDown' ? 1 : -1);
        } else if (event.key === 'Enter') {
            if (state.results.length === 0) {
                return;
            }
            event.preventDefault();
            var active = state.results[state.activeIndex];
            if (active && Number(active.stok) > 0) {
                addToCart(active);
            }
        }
    });

    saveButton.addEventListener('click', simpan);

    newButton.addEventListener('click', function () {
        state.requestSeq += 1;
        if (state.timer !== null) {
            window.clearTimeout(state.timer);
            state.timer = null;
        }
        state.items = [];
        state.errorId = null;
        state.results = [];
        state.activeIndex = -1;
        state.saving = false;
        customerInput.value = '';
        searchInput.value = '';
        statusEl.textContent = '';
        hideBanner();
        successPanel.hidden = true;
        cartPanel.hidden = false;
        setLocked(false);
        renderResults();
        renderCart();
        saveButton.disabled = false;
        saveButton.textContent = 'Simpan (Ctrl+Enter)';
        searchInput.focus();
    });

    document.addEventListener('keydown', function (event) {
        var target = event.target;
        var tagName = target && target.tagName ? target.tagName.toLowerCase() : '';
        var editable = tagName === 'input' || tagName === 'textarea' || tagName === 'select'
            || (target && target.isContentEditable);

        if (event.key === '/' && !editable && !state.saving && !searchInput.disabled) {
            event.preventDefault();
            searchInput.focus();
            searchInput.select();
            return;
        }

        if (event.key === 'Escape' && !state.saving && searchInput.value !== '') {
            event.preventDefault();
            resetSearch();
            searchInput.focus();
            return;
        }

        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            if (!successPanel.hidden) {
                return;
            }
            event.preventDefault();
            simpan();
        }
    });

    renderCart();
})();
