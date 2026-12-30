@if (session('status'))
    <div class="alert alert-success alert-dismissible" role="status">
        <x-icon name="circle-check" /><div>{{ session('status') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
    </div>
@endif
@if ($errors->any() && empty($hideErrorSummary))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <x-icon name="alert" />
        <div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
    </div>
@endif
