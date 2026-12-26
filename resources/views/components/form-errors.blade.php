@if ($errors->any())
    <ul role="alert" class="form-errors list-disc space-y-1 p-3 pl-8">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
