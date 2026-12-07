{{-- Modal konfirmasi bersama untuk semua <form data-confirm="..."> --}}
<dialog id="confirm-modal" class="modal" aria-labelledby="confirm-title">
    <div class="flex items-start gap-4">
        <span class="stat-icon bg-lightwarning text-warning size-11">
            <x-icon name="solar:danger-triangle-linear" class="size-6" />
        </span>
        <div class="flex-1">
            <h2 id="confirm-title" class="text-lg font-semibold" data-cm-title>Konfirmasi</h2>
            <p class="mt-2 text-sm text-bodytext dark:text-muted-foreground" data-cm-message></p>
        </div>
    </div>
    <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="btn-ghost" data-modal-close>Batal</button>
        <button type="button" class="btn-primary" data-cm-ok>Ya, lanjutkan</button>
    </div>
</dialog>
