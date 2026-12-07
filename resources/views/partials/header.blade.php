<header id="header" class="sticky top-0 z-10 bg-transparent transition-shadow no-print">
    <nav class="py-4 px-6 flex justify-between items-center gap-4">
        <div class="flex items-center gap-2">
            <button type="button" data-sidebar-open aria-label="Buka menu"
                class="xl:hidden btn-icon size-10">
                <x-icon name="tabler:menu-2" class="size-6" />
            </button>

            <div class="relative hidden sm:block">
                <label for="search-menu" class="sr-only">Cari menu</label>
                <x-icon name="solar:magnifer-linear" class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                <input id="search-menu" type="search" placeholder="Cari menu..." autocomplete="off"
                    class="form-input w-64 pl-9 rounded-full bg-muted/40 border-transparent">
                <div id="search-result" class="hidden absolute mt-2 w-64 max-h-72 overflow-auto rounded-md bg-popover p-2 shadow-lg z-20"></div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('sales.create') }}" class="btn-primary hidden md:inline-flex gap-2">
                <x-icon name="solar:cart-plus-linear" class="size-4" /> Transaksi Baru
            </a>

            <button type="button" data-theme-toggle aria-label="Ganti tema gelap/terang" class="btn-icon size-10">
                <x-icon name="solar:moon-linear" class="size-5 dark:hidden" />
                <x-icon name="solar:sun-2-linear" class="size-5 hidden dark:block" />
            </button>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false"
                    class="flex items-center gap-2 rounded-full hover:bg-lightprimary p-1 pr-3">
                    <img src="{{ asset('images/user-1.jpg') }}" alt="" width="35" height="35" class="size-9 rounded-full object-cover">
                    <span class="hidden md:block text-sm font-medium text-foreground">{{ auth()->user()->name }}</span>
                </button>
                <div data-dropdown-menu class="hidden absolute right-0 mt-2 w-64 rounded-md bg-popover shadow-lg border border-border p-4 z-20">
                    <div class="flex items-center gap-3 pb-3 border-b border-border">
                        <img src="{{ asset('images/user-1.jpg') }}" alt="" width="45" height="45" class="size-11 rounded-full object-cover">
                        <div class="min-w-0">
                            <p class="font-semibold text-foreground truncate">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-muted-foreground truncate">{{ '@'.auth()->user()->username }}</p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 py-2.5 text-sm hover:text-primary">
                        <x-icon name="solar:lock-password-linear" class="size-4" /> Ubah Password
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-outline w-full mt-2">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
</header>
