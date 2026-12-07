@if (session('success'))
    <div class="alert-success mb-6" role="status" data-alert>
        <x-icon name="solar:check-circle-linear" class="size-5 mt-0.5" />
        <p class="flex-1">{{ session('success') }}</p>
        <button type="button" data-dismiss aria-label="Tutup"><x-icon name="tabler:x" class="size-4" /></button>
    </div>
@endif

@if ($errors->has('general'))
    <div class="alert-error mb-6" role="alert" data-alert>
        <x-icon name="solar:danger-triangle-linear" class="size-5 mt-0.5" />
        <p class="flex-1">{{ $errors->first('general') }}</p>
        <button type="button" data-dismiss aria-label="Tutup"><x-icon name="tabler:x" class="size-4" /></button>
    </div>
@elseif ($errors->any())
    <div class="alert-error mb-6" role="alert" data-alert>
        <x-icon name="solar:danger-triangle-linear" class="size-5 mt-0.5" />
        <div class="flex-1">
            <p class="font-medium">Data belum bisa disimpan. Periksa kembali isian berikut:</p>
            <ul class="list-disc ms-5 mt-1">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" data-dismiss aria-label="Tutup"><x-icon name="tabler:x" class="size-4" /></button>
    </div>
@endif
