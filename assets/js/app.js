/* idzhaar-computer: JavaScript ringan. Semua halaman tetap bisa dipakai jika file ini gagal dimuat. */
(function () {
  'use strict';

  var rupiah = function (n) {
    n = Math.round(Number(n) || 0);
    return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };

  function siap(fn) {
    if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
  }

  siap(function () {
    /* ---- Menu samping di layar kecil ---- */
    var tombolMenu = document.getElementById('menu-tombol');
    var sisi = document.getElementById('menu-samping');
    if (tombolMenu && sisi) {
      tombolMenu.addEventListener('click', function () {
        var buka = !sisi.classList.contains('terbuka');
        sisi.classList.toggle('terbuka', buka);
        tombolMenu.setAttribute('aria-expanded', buka ? 'true' : 'false');
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sisi.classList.contains('terbuka')) {
          sisi.classList.remove('terbuka');
          tombolMenu.setAttribute('aria-expanded', 'false');
          tombolMenu.focus();
        }
      });
    }

    /* ---- Tombol lihat/sembunyikan kata sandi ---- */
    document.querySelectorAll('[data-lihat-sandi]').forEach(function (tombol) {
      tombol.addEventListener('click', function () {
        var input = tombol.parentElement.querySelector('input');
        var tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      });
    });

    /* ---- Cegah kirim ganda ---- */
    document.querySelectorAll('form[data-cegah-ganda]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        // Form yang butuh konfirmasi: tunggu sampai pengguna menekan "Ya" di dialog.
        if (form.hasAttribute('data-konfirmasi') && form.dataset.sudahYakin !== '1') { return; }
        if (form.dataset.terkirim === '1') { e.preventDefault(); return; }
        if (e.defaultPrevented) { return; }
        form.dataset.terkirim = '1';
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
          b.classList.add('memuat');
          b.setAttribute('aria-disabled', 'true');
        });
      });
    });

    /* ---- Dialog konfirmasi untuk tindakan yang tidak bisa dibatalkan ---- */
    var dialog = document.getElementById('dialog-konfirmasi');
    if (dialog && typeof dialog.showModal === 'function') {
      var formMenunggu = null;
      var pemicu = null;
      document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
          if (form.dataset.sudahYakin === '1') { return; }
          e.preventDefault();
          formMenunggu = form;
          pemicu = document.activeElement;
          document.getElementById('dialog-judul').textContent = form.dataset.judulKonfirmasi || 'Yakin?';
          document.getElementById('dialog-isi').textContent = form.dataset.konfirmasi;
          document.getElementById('dialog-ya').textContent = form.dataset.tombolKonfirmasi || 'Ya, lanjutkan';
          dialog.showModal();
        });
      });
      document.getElementById('dialog-batal').addEventListener('click', function () {
        dialog.close();
        if (pemicu && pemicu.focus) { pemicu.focus(); }
      });
      document.getElementById('dialog-ya').addEventListener('click', function () {
        dialog.close();
        if (formMenunggu) {
          formMenunggu.dataset.sudahYakin = '1';
          formMenunggu.requestSubmit ? formMenunggu.requestSubmit() : formMenunggu.submit();
        }
      });
    }

    /* ---- Kirim otomatis saat pilihan saringan berubah ---- */
    document.querySelectorAll('[data-otomatis]').forEach(function (el) {
      el.addEventListener('change', function () { el.form.submit(); });
    });

    /* ---- Nama file yang dipilih ---- */
    document.querySelectorAll('.berkas input[type="file"]').forEach(function (input) {
      input.addEventListener('change', function () {
        var nama = input.parentElement.querySelector('.berkas-nama');
        if (nama) { nama.textContent = input.files.length ? input.files[0].name : 'Belum ada file'; }
      });
    });

    /* ---- Tombol cetak ---- */
    document.querySelectorAll('[data-cetak]').forEach(function (t) {
      t.addEventListener('click', function () { window.print(); });
    });

    /* ---- Fokus ke kolom salah pertama ---- */
    var salah = document.querySelector('.input[aria-invalid="true"]');
    if (salah) { salah.focus(); }

    /* ---- Halaman masuk: tab Admin / Customer ---- */
    var formMasuk = document.querySelector('[data-form-masuk]');
    if (formMasuk) {
      var ubahPeran = function () {
        var terpilih = formMasuk.querySelector('input[name="peran"]:checked');
        var peran = terpilih ? terpilih.value : 'admin';
        var teks = formMasuk.querySelector('[data-teks-masuk]');
        if (teks) { teks.textContent = 'Masuk sebagai ' + (peran === 'admin' ? 'Admin' : 'Customer'); }
        document.querySelectorAll('[data-hanya]').forEach(function (el) {
          el.hidden = el.getAttribute('data-hanya') !== peran;
        });
      };
      formMasuk.querySelectorAll('input[name="peran"]').forEach(function (r) { r.addEventListener('change', ubahPeran); });
      ubahPeran();
    }

    /* ---- Barang masuk / keluar ---- */
    var formMutasi = document.querySelector('[data-form-mutasi]');
    if (formMutasi) {
      var ubahJenis = function () {
        var terpilih = formMutasi.querySelector('input[name="jenis"]:checked');
        var jenis = terpilih ? terpilih.value : 'masuk';
        var label = formMutasi.querySelector('[data-label-ket]');
        var input = formMutasi.querySelector('[data-input-ket]');
        var tombol = formMutasi.querySelector('[data-teks-simpan]');
        if (label) { label.textContent = jenis === 'masuk' ? 'Keterangan' : 'Pelanggan'; }
        if (input) { input.placeholder = jenis === 'masuk' ? 'Contoh: stok tambahan dari distributor' : 'Nama pelanggan'; }
        if (tombol) { tombol.textContent = jenis === 'masuk' ? 'Simpan barang masuk' : 'Simpan barang keluar'; }
      };
      formMutasi.querySelectorAll('input[name="jenis"]').forEach(function (r) { r.addEventListener('change', ubahJenis); });
      ubahJenis();
    }

    /* ---- Pesan laptop (customer): hitung total ---- */
    var formPesan = document.querySelector('[data-form-pesan]');
    if (formPesan) {
      var harga = Number(formPesan.dataset.harga) || 0;
      var qty = formPesan.querySelector('[name="qty"]');
      var total = formPesan.querySelector('[data-total-pesan]');
      var hitung = function () {
        var n = Math.max(1, Math.min(Number(qty.max) || 1, Number(qty.value) || 1));
        total.textContent = rupiah(harga * n);
      };
      qty.addEventListener('input', hitung);
      hitung();
    }

    /* ---- Nota baru (admin): baris dinamis dan ringkasan ---- */
    var nota = document.querySelector('[data-nota]');
    if (nota) {
      var wadah = nota.querySelector('[data-baris-nota]');
      var templat = nota.querySelector('template');
      var diskon = nota.querySelector('[name="diskon"]');
      var bayar = nota.querySelector('[name="dibayar"]');
      var metode = nota.querySelector('[name="metode"]');
      var status = nota.querySelector('[name="status"]');

      var hargaBaris = function (baris) {
        var tipe = baris.querySelector('[data-tipe]').value;
        var qty = Math.max(1, Number(baris.querySelector('[data-qty]').value) || 1);
        var h = 0;
        if (tipe === 'laptop') {
          var opsi = baris.querySelector('[data-laptop]').selectedOptions[0];
          h = opsi ? Number(opsi.dataset.harga) || 0 : 0;
        } else {
          h = Number(String(baris.querySelector('[data-harga]').value).replace(/\D/g, '')) || 0;
        }
        return { h: h, qty: qty };
      };

      var hitungNota = function () {
        var sub = 0;
        wadah.querySelectorAll('[data-baris]').forEach(function (b) {
          var x = hargaBaris(b);
          sub += x.h * x.qty;
          var t = b.querySelector('[data-subtotal]');
          if (t) { t.textContent = rupiah(x.h * x.qty); }
        });
        var d = Math.min(sub, Number(String(diskon.value).replace(/\D/g, '')) || 0);
        var tot = sub - d;
        nota.querySelector('[data-sub]').textContent = rupiah(sub);
        nota.querySelector('[data-tot]').textContent = rupiah(tot);

        var tunai = metode.value === 'tunai' && status.value === 'selesai';
        nota.querySelector('[data-blok-bayar]').hidden = !tunai;
        var uang = Number(String(bayar.value).replace(/\D/g, '')) || 0;
        var kem = nota.querySelector('[data-kembali]');
        if (kem) { kem.textContent = uang >= tot ? rupiah(uang - tot) : 'Uang kurang ' + rupiah(tot - uang); }
      };

      var aturBaris = function (baris) {
        var tipe = baris.querySelector('[data-tipe]');
        var tampil = function () {
          var laptop = tipe.value === 'laptop';
          baris.querySelectorAll('[data-untuk-laptop]').forEach(function (el) { el.hidden = !laptop; });
          baris.querySelectorAll('[data-untuk-layanan]').forEach(function (el) { el.hidden = laptop; });
          hitungNota();
        };
        tipe.addEventListener('change', tampil);
        baris.addEventListener('input', hitungNota);
        baris.addEventListener('change', hitungNota);
        var hapus = baris.querySelector('[data-hapus-baris]');
        if (hapus) {
          hapus.addEventListener('click', function () {
            if (wadah.querySelectorAll('[data-baris]').length > 1) { baris.remove(); renomori(); hitungNota(); }
          });
        }
        tampil();
      };

      var renomori = function () {
        wadah.querySelectorAll('[data-baris]').forEach(function (b, i) {
          b.querySelectorAll('[data-nama]').forEach(function (el) {
            el.name = 'item[' + i + '][' + el.getAttribute('data-nama') + ']';
          });
        });
      };

      var tambahBaris = function () {
        var salinan = templat.content.firstElementChild.cloneNode(true);
        wadah.appendChild(salinan);
        renomori();
        aturBaris(salinan);
      };

      wadah.querySelectorAll('[data-baris]').forEach(aturBaris);
      nota.querySelector('[data-tambah-baris]').addEventListener('click', tambahBaris);
      [diskon, bayar, metode, status].forEach(function (el) { el.addEventListener('input', hitungNota); el.addEventListener('change', hitungNota); });
      hitungNota();
    }
  });
})();
