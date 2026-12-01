@if(session('success'))
    <div class="flash-area">
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <span class="alert-icon"><x-icon name="check-circle" :size="16" /></span>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif

@if(session('error'))
    <div class="flash-area">
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <span class="alert-icon"><x-icon name="alert-circle" :size="16" /></span>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="flash-area">
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <span class="alert-icon"><x-icon name="alert-triangle" :size="16" /></span>
            <div>
                <strong>Data belum dapat disimpan.</strong> Periksa kembali isian berikut:
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif
