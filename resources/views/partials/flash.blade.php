@if (session('status'))
    <div class="alert alert-success" role="status">
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger" role="alert">
        <span>{{ session('error') }}</span>
    </div>
@endif
