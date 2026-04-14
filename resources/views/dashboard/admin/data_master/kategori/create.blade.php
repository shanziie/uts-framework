@extends('layouts.admin.admin')

@section('content')

    <div class="page-header">
        <h3 class="page-title">Tambah Data Kategori</h3>
    </div>

    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">

                    <h4 class="card-title">Form Tambah Kategori</h4>
                    <p class="card-description">Isi nama kategori dengan benar.</p>

                    <form id="formKategori" action="{{ route('kategori.store') }}" method="POST">
                        @csrf

                        <div class="form-group">
                            <label for="nama_kategori">Nama Kategori</label>
                            <input type="text"
                                   class="form-control @error('nama_kategori') is-invalid @enderror"
                                   id="nama_kategori"
                                   name="nama_kategori"
                                   placeholder="Misal: Novel, Teknologi, dll"
                                   value="{{ old('nama_kategori') }}"
                                   required>

                            @error('nama_kategori')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                    </form>

                    <div class="mt-3">
                        <button id="btnSubmit" type="button" class="btn btn-gradient-primary me-2">
                            <span id="btnText">Simpan Kategori</span>
                            <span id="btnSpinner" class="spinner-border spinner-border-sm d-none"></span>
                        </button>

                        <a href="{{ route('kategori.index') }}" class="btn btn-light">
                            Batal
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>

@endsection


@section('scripts')

<script>
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("formKategori");
    const btn = document.getElementById("btnSubmit");
    const text = document.getElementById("btnText");
    const spinner = document.getElementById("btnSpinner");

    if (form && btn && text && spinner) {
        btn.addEventListener("click", function () {

            // validasi HTML5
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            // tampilkan spinner
            btn.disabled = true;
            text.classList.add("d-none");
            spinner.classList.remove("d-none");

            // submit form
            form.submit();
        });
    }

});
</script>

@endsection