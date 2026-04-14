@extends('layouts.admin.admin')

@section('content')

<style>
  nav.sidebar, #sidebar { display: none !important; }
  .main-panel { width: 100% !important; margin-left: 0 !important; }

  .menu-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    cursor: pointer;
  }
  .menu-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.1) !important;
  }
  .badge-stok {
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 20px;
  }
  .cart-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f1f1f1;
    font-size: 13px;
  }
  .cart-item:last-child { border-bottom: none; }
  .qty-btn {
    width: 24px; height: 24px;
    border-radius: 50%;
    border: 1px solid #dee2e6;
    background: white;
    font-size: 14px;
    line-height: 1;
    display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer;
    transition: background 0.1s;
  }
  .qty-btn:hover { background: #f8f9fa; }
  #empty-cart { padding: 24px 0; }
  .vendor-badge {
    font-size: 11px;
    background: #f0f0f0;
    color: #666;
    padding: 2px 8px;
    border-radius: 10px;
    display: inline-block;
    margin-bottom: 6px;
  }
</style>

<div class="page-header">
  <h3 class="page-title">
    <span class="page-title-icon bg-gradient-primary text-white me-2">
      <i class="mdi mdi-food"></i>
    </span> Kantin Digital
  </h3>
  <nav aria-label="breadcrumb">
    <span class="text-muted mt-2">Pesan makanan tanpa ribet! <i class="mdi mdi-check-decagram text-primary"></i></span>
  </nav>
</div>

<div class="row">

  {{-- ===== KIRI: MENU ===== --}}
  <div class="col-lg-8 grid-margin">
    <div class="card shadow-sm">
      <div class="card-body p-4">

        {{-- Header + Dropdown Filter --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="card-title mb-0">Menu Tersedia</h4>
          <select class="form-control form-control-sm w-auto" id="filterVendor" onchange="filterMenu(this.value)">
            <option value="">Semua Vendor</option>
            @foreach($vendors ?? [] as $vendor)
              <option value="{{ $vendor->id }}">{{ $vendor->nama_vendor }}</option>
            @endforeach
          </select>
        </div>

        {{-- Loading indicator --}}
        <div id="loading-menu" class="text-center py-4" style="display:none;">
          <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
          <span class="ms-2 text-muted">Memuat menu...</span>
        </div>

        {{-- Menu Grid --}}
        <div class="row" id="menu-container">
          @forelse($makanan as $item)
            <div class="col-md-6 col-lg-4 mb-4">
              <div class="card border border-light shadow-sm h-100 menu-card"
                   onclick="tambahKeranjang({{ $item->id }}, '{{ addslashes($item->nama_barang ?? $item->nama) }}', {{ $item->harga }}, {{ $item->stok }})">
                <div class="card-body p-3 text-center d-flex flex-column justify-content-between">
                  <div>
                    <span class="vendor-badge">{{ $item->nama_vendor ?? '-' }}</span>
                    <h5 class="card-title mb-1" style="font-size: 1rem;">{{ $item->nama_barang ?? $item->nama }}</h5>
                    <h6 class="text-success font-weight-bold mb-2">
                      Rp {{ number_format($item->harga, 0, ',', '.') }}
                    </h6>
                    @if($item->stok > 0)
                      <span class="badge-stok" style="background:#e8f5e9; color:#2e7d32;">Stok: {{ $item->stok }}</span>
                    @else
                      <span class="badge-stok" style="background:#fce4ec; color:#c62828;">Habis</span>
                    @endif
                  </div>
                  <button class="btn btn-sm btn-gradient-primary w-100 mt-3"
                    onclick="event.stopPropagation(); tambahKeranjang({{ $item->id }}, '{{ addslashes($item->nama_barang ?? $item->nama) }}', {{ $item->harga }}, {{ $item->stok }})"
                    {{ $item->stok <= 0 ? 'disabled' : '' }}>
                    <i class="mdi mdi-cart-plus"></i> Tambah
                  </button>
                </div>
              </div>
            </div>
          @empty
            <div class="col-12 text-center mt-4">
              <p class="text-muted">Maaf, saat ini belum ada menu yang tersedia.</p>
            </div>
          @endforelse
        </div>

      </div>
    </div>
  </div>

  {{-- ===== KANAN: KERANJANG ===== --}}
  <div class="col-lg-4 grid-margin">
    <div class="card shadow-sm sticky-top" style="top: 20px;">
      <div class="card-body p-4">
        <h4 class="card-title mb-3"><i class="mdi mdi-cart-outline"></i> Pesanan Saya</h4>

        <div class="form-group mb-3">
          <label class="text-muted" style="font-size:12px;">Nama Pemesan / No. Meja</label>
          <input type="text" id="namaPemesan" class="form-control form-control-sm" placeholder="Contoh: Budi - Meja 5">
        </div>

        <hr class="my-2">

        {{-- Daftar item keranjang --}}
        <div id="empty-cart" class="text-center text-muted">
          <i class="mdi mdi-cart-off" style="font-size:28px; opacity:0.4;"></i>
          <p class="text-small mb-0 mt-1" style="font-size:13px;">Belum ada makanan terpilih</p>
        </div>
        <div id="cart-items" style="display:none; max-height:260px; overflow-y:auto;"></div>

        <hr class="my-2">

        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="font-weight-bold mb-0">Total</h6>
          <h5 class="text-primary font-weight-bold mb-0" id="total-harga">Rp 0</h5>
        </div>

        <button id="btn-bayar" class="btn btn-gradient-danger w-100" onclick="bayarSekarang()" disabled>
          <i class="mdi mdi-credit-card"></i> Bayar Sekarang
        </button>

      </div>
    </div>
  </div>

</div>

{{-- Modal Sukses --}}
<div class="modal fade" id="modalSukses" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
      <i class="mdi mdi-check-circle text-success" style="font-size:48px;"></i>
      <h5 class="mt-3">Pesanan Berhasil!</h5>
      <p class="text-muted" id="modal-detail-text"></p>
      <button class="btn btn-gradient-primary mt-2" data-bs-dismiss="modal" onclick="resetKeranjang()">Pesan Lagi</button>
    </div>
  </div>
</div>

{{-- SCRIPT MIDTRANS SNAP --}}
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.clientKey', 'SB-Mid-client-KunciKamu') }}"></script>

<script>
let keranjang = {};

function formatRupiah(angka) {
  return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function tambahKeranjang(id, nama, harga, stok) {
  if (stok <= 0) return;

  if (keranjang[id]) {
    if (keranjang[id].jumlah >= stok) {
      alert('Stok tidak mencukupi!');
      return;
    }
    keranjang[id].jumlah++;
  } else {
    keranjang[id] = { nama, harga, jumlah: 1, stok };
  }
  renderKeranjang();
}

function kurangiItem(id) {
  if (!keranjang[id]) return;
  keranjang[id].jumlah--;
  if (keranjang[id].jumlah <= 0) delete keranjang[id];
  renderKeranjang();
}

function hapusItem(id) {
  delete keranjang[id];
  renderKeranjang();
}

function renderKeranjang() {
  const items = Object.entries(keranjang);
  const emptyEl = document.getElementById('empty-cart');
  const cartEl  = document.getElementById('cart-items');
  const btnBayar = document.getElementById('btn-bayar');
  let total = 0;

  if (items.length === 0) {
    emptyEl.style.display = 'block';
    cartEl.style.display  = 'none';
    btnBayar.disabled = true;
  } else {
    emptyEl.style.display = 'none';
    cartEl.style.display  = 'block';
    btnBayar.disabled = false;

    let html = '';
    items.forEach(([id, item]) => {
      const sub = item.harga * item.jumlah;
      total += sub;
      html += `
        <div class="cart-item">
          <div style="flex:1; padding-right:8px;">
            <div style="font-weight:500; font-size:13px;">${item.nama}</div>
            <div style="color:#888; font-size:12px;">${formatRupiah(item.harga)} × ${item.jumlah}</div>
          </div>
          <div style="display:flex; align-items:center; gap:6px;">
            <button class="qty-btn" onclick="kurangiItem(${id})">−</button>
            <span style="font-size:13px; min-width:16px; text-align:center;">${item.jumlah}</span>
            <button class="qty-btn" onclick="tambahKeranjang(${id}, '${item.nama.replace(/'/g,"\\'")}', ${item.harga}, ${item.stok})">+</button>
            <button class="qty-btn" style="color:#e74c3c; border-color:#e74c3c;" onclick="hapusItem(${id})">×</button>
          </div>
        </div>`;
    });
    cartEl.innerHTML = html;
  }

  document.getElementById('total-harga').textContent = formatRupiah(total);
}

function filterMenu(vendorId) {
  const container = document.getElementById('menu-container');
  const loading   = document.getElementById('loading-menu');

  container.style.opacity = '0.4';
  loading.style.display   = 'block';

  fetch(`{{ route('visitor.filter-menu') ?? '/visitor/filter-menu' }}?vendor_id=${vendorId}`, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.json())
  .then(data => {
    loading.style.display   = 'none';
    container.style.opacity = '1';

    if (data.length === 0) {
      container.innerHTML = `
        <div class="col-12 text-center mt-4">
          <p class="text-muted">Tidak ada menu untuk vendor ini.</p>
        </div>`;
      return;
    }

    let html = '';
    data.forEach(item => {
      const stokBadge = item.stok > 0
        ? `<span class="badge-stok" style="background:#e8f5e9;color:#2e7d32;">Stok: ${item.stok}</span>`
        : `<span class="badge-stok" style="background:#fce4ec;color:#c62828;">Habis</span>`;
      const disabledBtn = item.stok <= 0 ? 'disabled' : '';
      const namaDisplay = item.nama_barang || item.nama;

      html += `
        <div class="col-md-6 col-lg-4 mb-4">
          <div class="card border border-light shadow-sm h-100 menu-card"
               onclick="tambahKeranjang(${item.id}, '${namaDisplay.replace(/'/g,"\\'")}', ${item.harga}, ${item.stok})">
            <div class="card-body p-3 text-center d-flex flex-column justify-content-between">
              <div>
                <span class="vendor-badge">${item.nama_vendor}</span>
                <h5 class="card-title mb-1" style="font-size:1rem;">${namaDisplay}</h5>
                <h6 class="text-success font-weight-bold mb-2">Rp ${item.harga.toString().replace(/\B(?=(\d{3})+(?!\d))/g,'.')}</h6>
                ${stokBadge}
              </div>
              <button class="btn btn-sm btn-gradient-primary w-100 mt-3" ${disabledBtn}
                onclick="event.stopPropagation(); tambahKeranjang(${item.id}, '${namaDisplay.replace(/'/g,"\\'")}', ${item.harga}, ${item.stok})">
                <i class="mdi mdi-cart-plus"></i> Tambah
              </button>
            </div>
          </div>
        </div>`;
    });
    container.innerHTML = html;
  })
  .catch(() => {
    loading.style.display   = 'none';
    container.style.opacity = '1';
    container.innerHTML = `<div class="col-12 text-center text-danger mt-4"><p>Gagal memuat menu. Coba lagi.</p></div>`;
  });
}

function bayarSekarang() {
  const nama = document.getElementById('namaPemesan').value.trim();
  if (!nama) {
    alert('Masukkan nama pemesan / nomor meja dulu ya!');
    document.getElementById('namaPemesan').focus();
    return;
  }

  const items = Object.entries(keranjang).map(([id, item]) => ({
    makanan_id: id,
    jumlah: item.jumlah,
    subtotal: item.harga * item.jumlah
  }));

  const total = items.reduce((sum, i) => sum + i.subtotal, 0);
  
  // Ubah state tombol
  const btnBayar = document.getElementById('btn-bayar');
  btnBayar.disabled = true;
  btnBayar.innerHTML = 'Memproses...';

  // 1. Kirim data ke DB
  // PASTIKAN route ini benar, jika tidak pakai '/visitor/checkout'
  fetch('{{ route('visitor.checkout') ?? '/visitor/checkout' }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: JSON.stringify({ nama_pembeli: nama, items, total })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      // 2. Minta Token Midtrans
      // PASTIKAN URL ini sesuai dengan route web.php kamu!
      return fetch(`/visitor/pay-midtrans/${data.order_id}`);    } else {
      throw new Error('Gagal menyimpan pesanan: ' + (data.message || 'Error'));
    }
  })
  .then(res => res.json())
  .then(midtrans => {
    if(midtrans.token) {
      // 3. Panggil Snap Pop-up
      window.snap.pay(midtrans.token, {
        onSuccess: function(result){
          document.getElementById('modal-detail-text').textContent = `Pembayaran lunas! Pesanan atas nama ${nama} sedang diproses.`;
          new bootstrap.Modal(document.getElementById('modalSukses')).show();
        },
        onPending: function(result){
          document.getElementById('modal-detail-text').textContent = `Menunggu pembayaran. Silakan selesaikan pembayaran Anda.`;
          new bootstrap.Modal(document.getElementById('modalSukses')).show();
        },
        onError: function(result){
          alert('Pembayaran gagal atau kedaluwarsa!');
          btnBayar.disabled = false;
          btnBayar.innerHTML = '<i class="mdi mdi-credit-card"></i> Bayar Sekarang';
        },
        onClose: function(){
          alert('Anda menutup popup sebelum menyelesaikan pembayaran.');
          btnBayar.disabled = false;
          btnBayar.innerHTML = '<i class="mdi mdi-credit-card"></i> Bayar Sekarang';
        }
      });
    } else {
      throw new Error('Gagal mendapatkan token Midtrans');
    }
  })
  .catch((err) => {
    alert(err.message || 'Terjadi kesalahan saat memproses pembayaran.');
    btnBayar.disabled = false;
    btnBayar.innerHTML = '<i class="mdi mdi-credit-card"></i> Bayar Sekarang';
  });
}

function resetKeranjang() {
  keranjang = {};
  document.getElementById('namaPemesan').value = '';
  renderKeranjang();
}
</script>

@endsection