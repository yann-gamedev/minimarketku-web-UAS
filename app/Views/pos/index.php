<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;
?>
<section class="pos" aria-labelledby="pos-heading" data-pos data-csrf="<?= e(Csrf::token()) ?>">
    <h2 class="sr-only" id="pos-heading">Kasir (POS)</h2>

    <div class="pos-grid">
        <div class="card pos-search">
            <div class="pos-search-head">
                <label class="pos-label" for="pos-cari">Cari produk <kbd>/</kbd></label>
                <p class="pos-hint">Ketik kode atau nama. Panah atas/bawah memilih hasil, Enter menambah ke keranjang.</p>
            </div>
            <div class="pos-search-field">
                <span class="input-icon" aria-hidden="true"><?= View::icon('search', 16) ?></span>
                <input id="pos-cari" type="search" placeholder="Ketik kode atau nama produk"
                       autocomplete="off" spellcheck="false"
                       aria-controls="pos-hasil" aria-autocomplete="list" autofocus>
            </div>
            <p class="pos-status" id="pos-status" role="status" aria-live="polite"></p>
            <ul class="pos-results" id="pos-hasil" role="listbox" aria-label="Hasil pencarian produk"></ul>
        </div>

        <aside class="pos-cart-wrap" aria-label="Keranjang belanja">
            <div class="card pos-cart" id="pos-keranjang" aria-labelledby="pos-keranjang-judul">
                <h3 class="card-title" id="pos-keranjang-judul">Keranjang</h3>

                <div class="form-group pos-customer">
                    <label for="pos-pelanggan">Pelanggan <span class="field-hint">opsional</span></label>
                    <input id="pos-pelanggan" type="text" maxlength="80" placeholder="Pelanggan Umum" autocomplete="off">
                </div>

                <div class="pos-banner" id="pos-banner" role="alert" hidden></div>

                <p class="pos-empty" id="pos-empty">Keranjang masih kosong.</p>
                <ul class="pos-items" id="pos-items" aria-label="Item keranjang"></ul>

                <div class="pos-summary">
                    <div class="pos-summary-row">
                        <span>Item</span>
                        <span class="num" id="pos-total-item">0 item</span>
                    </div>
                    <div class="pos-summary-row pos-total-row">
                        <span>Total</span>
                        <span class="pos-total" id="pos-total-harga">Rp 0</span>
                    </div>
                    <p class="pos-total-note">perkiraan, total akhir dihitung saat disimpan</p>
                </div>

                <button type="button" class="btn btn-primary btn-block pos-save" id="pos-simpan">Simpan (Ctrl+Enter)</button>
            </div>

            <div class="card pos-success" id="pos-sukses" role="status" hidden>
                <h3 class="card-title">Transaksi berhasil disimpan</h3>
                <dl class="pos-success-meta">
                    <div>
                        <dt>ID transaksi</dt>
                        <dd class="mono" id="pos-sukses-id"></dd>
                    </div>
                    <div>
                        <dt>Total item</dt>
                        <dd id="pos-sukses-item"></dd>
                    </div>
                    <div>
                        <dt>Total</dt>
                        <dd class="pos-total" id="pos-sukses-total"></dd>
                    </div>
                </dl>
                <div class="pos-success-actions">
                    <a class="btn btn-secondary" id="pos-cetak" href="#" target="_blank" rel="noopener">Cetak Struk</a>
                    <button type="button" class="btn btn-primary" id="pos-baru">Transaksi Baru</button>
                </div>
            </div>
        </aside>
    </div>
</section>
