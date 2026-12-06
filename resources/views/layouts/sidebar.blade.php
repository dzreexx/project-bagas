<!-- Backdrop untuk Mobile -->
<div id="sidebarBackdrop" class="fixed inset-0 z-20 bg-slate-900/50 backdrop-blur-xs hidden lg:hidden transition-opacity"></div>

<!-- Sidebar Utama -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-300 flex flex-col transition-transform duration-300 -translate-x-full lg:translate-x-0 lg:static lg:inset-0">
    <!-- Brand / Logo Gudang -->
    <div class="flex items-center justify-between h-16 px-6 bg-slate-950/50 border-b border-slate-800">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 text-white font-bold text-lg tracking-wide">
            <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center shadow-md shadow-indigo-600/30">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <span>LOGISTICS<span class="text-indigo-400">HUB</span></span>
        </a>
        <!-- Tombol Close di Mobile -->
        <button id="closeSidebar" class="lg:hidden text-slate-400 hover:text-white">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    @php
        // Ambil daftar Brand langsung dari tabel database `brands`
        $availableBrands = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('brands')) {
            $availableBrands = \App\Models\Brand::query()
                ->where('status', 'Aktif')
                ->orderBy('name')
                ->pluck('name')
                ->toArray();
        }

        $activeBrand = session('active_brand');

        // Jika brand yang ada di session sudah dihapus dari tabel brands, reset pilihan kecuali 'ALL'
        if ($activeBrand && $activeBrand !== 'ALL' && !empty($availableBrands) && !in_array($activeBrand, $availableBrands)) {
            $activeBrand = null;
        }
    @endphp

    <!-- Pemilih Brand (Terhubung ke Tabel Database `brands`) -->
    <div class="px-4 pt-4 pb-3 border-b border-slate-800 bg-slate-950/30">
        <form action="{{ route('brand.switch') }}" method="POST" id="brandSwitchForm">
            @csrf
            <div class="flex items-center justify-between mb-1.5 px-1">
                <label for="sidebar_brand_select" class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Pilih Brand Aktif
                </label>
                @if($activeBrand)
                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-400">
                        Wajib Pilih
                    </span>
                @endif
            </div>

            <div class="relative">
                <select id="sidebar_brand_select"
                        name="brand"
                        onchange="document.getElementById('brandSwitchForm').submit()"
                        class="w-full appearance-none pl-3 pr-8 py-2.5 rounded-xl text-xs font-semibold border transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $activeBrand ? 'bg-slate-800/90 border-indigo-500/40 text-white' : 'bg-amber-500/10 border-amber-500/40 text-amber-300' }}">
                    <option value="" disabled {{ !$activeBrand ? 'selected' : '' }} class="bg-slate-900 text-slate-400">
                        -- Pilih Brand Dahulu --
                    </option>
                    <option value="ALL" {{ $activeBrand === 'ALL' ? 'selected' : '' }} class="bg-slate-900 text-white">
                        🌐 Semua Brand (Global)
                    </option>
                    @foreach($availableBrands as $brandItem)
                        <option value="{{ $brandItem }}" {{ $activeBrand === $brandItem ? 'selected' : '' }} class="bg-slate-900 text-white">
                            🏷️ {{ $brandItem }}
                        </option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                    </svg>
                </div>
            </div>

            @if(empty($availableBrands))
                <p class="text-[11px] text-indigo-300 mt-2 px-1 leading-relaxed">
                    Belum ada data di tabel Brand. Tambahkan melalui menu <a href="{{ route('brands.index') }}" class="underline font-semibold text-white">Administrator Access &rarr; Brand</a>.
                </p>
            @elseif(!$activeBrand)
                <p class="text-[11px] text-amber-400/90 mt-2 px-1 leading-relaxed">
                    Pilih brand terlebih dahulu untuk menampilkan data SKU sesuai brand.
                </p>
            @endif
        </form>
    </div>

    <!-- Menu Navigasi -->
    <nav class="relative flex-1 px-4 py-5 space-y-1.5 overflow-y-auto">
        <div class="flex items-center justify-between px-3 mb-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menu Utama</p>
            @if($activeBrand && $activeBrand !== 'ALL')
                <span class="px-2 py-0.5 rounded-md bg-indigo-500/15 text-indigo-300 text-[10px] font-semibold truncate max-w-[110px]">
                    {{ $activeBrand }}
                </span>
            @endif
        </div>

        <div class="{{ (!$activeBrand && !empty($availableBrands)) ? 'opacity-50 pointer-events-none select-none space-y-1.5' : 'space-y-1.5' }}">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}"
               @class([
                   'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('dashboard'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('dashboard'),
               ])>
                <span @class([
                    'w-1 rounded-full bg-indigo-200 transition-all duration-300 ease-out',
                    'h-5 opacity-100' => request()->routeIs('dashboard'),
                    'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50 group-hover:bg-slate-400' => !request()->routeIs('dashboard'),
                ])></span>
                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span class="transition-transform duration-200 group-hover:translate-x-0.5">Dashboard</span>
            </a>

            <!-- Data Barang / Stok -->
            <a href="{{ route('stok') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('stok*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('stok*'),
   ])>

    <div class="flex items-center gap-3">
        <span @class([
            'w-1 rounded-full bg-indigo-200 transition-all duration-300',
            'h-5 opacity-100' => request()->routeIs('stok*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('stok*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
        </svg>

        <span>Stok &amp; Inventaris</span>
    </div>

    <span data-sidebar-badge="inventory"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['inventory'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('stok*'),
              'bg-white/20 text-white' => request()->routeIs('stok*'),
          ])>
        {{ ($sidebarBadges['inventory'] ?? 0) > 99 ? '99+' : ($sidebarBadges['inventory'] ?? 0) }}
    </span>

</a>

            <!-- Barang Masuk (Inbound) -->
            <a href="{{ route('barang-masuk') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('barang-masuk*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('barang-masuk*'),
   ])>

    <div class="flex items-center gap-3">

        <span @class([
            'w-1 rounded-full transition-all duration-300',
            'h-5 opacity-100 bg-indigo-200' => request()->routeIs('barang-masuk*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('barang-masuk*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
        </svg>

        <span>Barang Masuk</span>

    </div>

    <span data-sidebar-badge="inbound"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['inbound'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('barang-masuk*'),
              'bg-white/20 text-white' => request()->routeIs('barang-masuk*'),
          ])>
        {{ ($sidebarBadges['inbound'] ?? 0) > 99 ? '99+' : ($sidebarBadges['inbound'] ?? 0) }}
    </span>

</a>

            <!-- Barang Keluar (Outbound) -->
            <a href="{{ route('barang-keluar') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('barang-keluar*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('barang-keluar*'),
   ])>

    <div class="flex items-center gap-3">

        <span @class([
            'w-1 rounded-full bg-indigo-200',
            'h-5 opacity-100' => request()->routeIs('barang-keluar*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('barang-keluar*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M5 10l7-7m0 0l7 7m-7-7v18"/>
        </svg>

        <span>Barang Keluar</span>

    </div>

    <span data-sidebar-badge="outbound"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['outbound'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('barang-keluar*'),
              'bg-white/20 text-white' => request()->routeIs('barang-keluar*'),
          ])>
        {{ ($sidebarBadges['outbound'] ?? 0) > 99 ? '99+' : ($sidebarBadges['outbound'] ?? 0) }}
    </span>

</a>

            <!-- Pengiriman / Armada -->
            <a href="{{ route('pengiriman') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('pengiriman*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('pengiriman*'),
   ])>

    <div class="flex items-center gap-3">

        <span @class([
            'w-1 rounded-full bg-indigo-200',
            'h-5 opacity-100' => request()->routeIs('pengiriman*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('pengiriman*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
        </svg>

        <span>Pengiriman &amp; Armada</span>

    </div>

    <span data-sidebar-badge="shipments"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['shipments'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('pengiriman*'),
              'bg-white/20 text-white' => request()->routeIs('pengiriman*'),
          ])>
        {{ ($sidebarBadges['shipments'] ?? 0) > 99 ? '99+' : ($sidebarBadges['shipments'] ?? 0) }}
    </span>

</a>
        </div>

        <!-- INVENTORY TRANSACTIONS -->

<!-- <a href="{{ route('assembly.index') }}"
   @class([
       'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all',
       'bg-indigo-600 text-white' => request()->routeIs('assembly.*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70'
           => !request()->routeIs('assembly.*')
   ])>

    <span>Assembly Log</span>
</a> -->

<a href="{{ route('scrap.index') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('scrap.*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('scrap.*'),
   ])>

    <div class="flex items-center gap-3">

        <span @class([
            'w-1 rounded-full bg-indigo-200',
            'h-5 opacity-100' => request()->routeIs('scrap.*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('scrap.*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
        </svg>

        <span>Scrap Management</span>

    </div>

    <span data-sidebar-badge="scrap"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['scrap'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('scrap.*'),
              'bg-white/20 text-white' => request()->routeIs('scrap.*'),
          ])>
        {{ ($sidebarBadges['scrap'] ?? 0) > 99 ? '99+' : ($sidebarBadges['scrap'] ?? 0) }}
    </span>

</a>

<a href="{{ route('returns.index') }}"
   @class([
       'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('returns.*'),
       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('returns.*'),
   ])>

    <div class="flex items-center gap-3">

        <span @class([
            'w-1 rounded-full bg-indigo-200',
            'h-5 opacity-100' => request()->routeIs('returns.*'),
            'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('returns.*'),
        ])></span>

        <svg class="w-5 h-5 shrink-0" fill="none"
             stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M4 7v5h5M20 17v-5h-5M5.6 16A7 7 0 0018 18M18.4 8A7 7 0 006 6"/>
        </svg>

        <span>Return Management</span>

    </div>

    <span data-sidebar-badge="returns"
          @class([
              'min-w-5 h-5 px-1.5 rounded-full text-[10px] font-bold flex items-center justify-center',
              'hidden' => ($sidebarBadges['returns'] ?? 0) <= 0,
              'bg-rose-500 text-white' => !request()->routeIs('returns.*'),
              'bg-white/20 text-white' => request()->routeIs('returns.*'),
          ])>
        {{ ($sidebarBadges['returns'] ?? 0) > 99 ? '99+' : ($sidebarBadges['returns'] ?? 0) }}
    </span>

</a>

        <!-- Kategori ADMINISTRATOR ACCESS (Tetap bisa diklik kapan saja untuk tambah Brand) -->
        <div class="pt-4 mt-4 border-t border-slate-800">
            <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Administrator Access</p>
            <!-- Menu Brand -->
            <a href="{{ route('brands.index') }}"
               @class([
                   'group relative flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('brands*'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('brands*'),
               ])>
                <div class="flex items-center gap-3">
                    <span @class([
                        'w-1 rounded-full bg-indigo-200 transition-all duration-300 ease-out',
                        'h-5 opacity-100' => request()->routeIs('brands*'),
                        'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50 group-hover:bg-slate-400' => !request()->routeIs('brands*'),
                    ])></span>
                    <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                    <span class="transition-transform duration-200 group-hover:translate-x-0.5">Brand</span>
                </div>
                <span @class([
                    'px-2 py-0.5 text-[10px] font-semibold rounded-full transition',
                    'bg-white/20 text-white' => request()->routeIs('brands*'),
                    'bg-indigo-500/15 text-indigo-300' => !request()->routeIs('brands*'),
                ])>{{ count($availableBrands) }}</span>
            </a>
            <a href="{{ route('warehouses.index') }}"
               @class([
                   'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('warehouses.*'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('warehouses.*'),
               ])>

                <span @class([
                    'w-1 rounded-full bg-indigo-200 transition-all duration-300',
                    'h-5 opacity-100' => request()->routeIs('warehouses.*'),
                    'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('warehouses.*'),
                ])></span>

                <!-- Warehouse Icon -->
                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     viewBox="0 0 24 24">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/>
                </svg>

                <span class="transition-transform duration-200 group-hover:translate-x-0.5">
                    Warehouse
                </span>

            </a>
        </div>

        <!-- Kategori IT ACCESS -->
        <div class="pt-4 mt-4 border-t border-slate-800">
            <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">IT Access</p>

            <!-- ADMIN SETTINGS -->
            @if(auth()->user()?->role === 'IT Administrator')
                <a href="{{ route('admin-settings.index') }}"
                   @class([
                       'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out mt-1',
                       'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('admin-settings.*'),
                       'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('admin-settings.*'),
                   ])>

                    <span @class([
                        'w-1 rounded-full bg-indigo-200 transition-all duration-300',
                        'h-5 opacity-100' => request()->routeIs('admin-settings.*'),
                        'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50' => !request()->routeIs('admin-settings.*'),
                    ])></span>

                    <svg class="w-5 h-5 shrink-0"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         viewBox="0 0 24 24">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06-1.7 1.7-.06-.06a1.7 1.7 0 00-1.88-.34 1.7 1.7 0 00-1.03 1.56V20h-2.4v-.2a1.7 1.7 0 00-1.03-1.56 1.7 1.7 0 00-1.88.34l-.06.06-1.7-1.7.06-.06A1.7 1.7 0 008.46 15a1.7 1.7 0 00-1.56-1.03H6v-2.4h.9a1.7 1.7 0 001.56-1.03 1.7 1.7 0 00-.34-1.88l-.06-.06 1.7-1.7.06.06a1.7 1.7 0 001.88.34A1.7 1.7 0 0012.73 5.7V5h2.4v.7a1.7 1.7 0 001.03 1.56 1.7 1.7 0 001.88-.34l.06-.06 1.7 1.7-.06.06A1.7 1.7 0 0019.4 10.5c.27.63.9 1.03 1.56 1.03h.04v2.4h-.04A1.7 1.7 0 0019.4 15z"/>
                    </svg>

                    <span class="transition-transform duration-200 group-hover:translate-x-0.5">
                        Admin Settings
                    </span>
                </a>
            @endif

            <a href="{{ route('user-administration') }}"
               @class([
                   'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('user-administration*'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('user-administration*'),
               ])>
                <span @class([
                    'w-1 rounded-full bg-indigo-200 transition-all duration-300 ease-out',
                    'h-5 opacity-100' => request()->routeIs('user-administration*'),
                    'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50 group-hover:bg-slate-400' => !request()->routeIs('user-administration*'),
                ])></span>
                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="transition-transform duration-200 group-hover:translate-x-0.5">User Administration</span>
            </a>
        </div>

        <div class="pt-4 mt-4 border-t border-slate-800">
            <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Administrasi</p>
            <a href="{{ route('laporan') }}"
               @class([
                   'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('laporan*'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('laporan*'),
               ])>
                <span @class([
                    'w-1 rounded-full bg-indigo-200 transition-all duration-300 ease-out',
                    'h-5 opacity-100' => request()->routeIs('laporan*'),
                    'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50 group-hover:bg-slate-400' => !request()->routeIs('laporan*'),
                ])></span>
                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="transition-transform duration-200 group-hover:translate-x-0.5">Laporan Gudang</span>
            </a>

            <a href="{{ route('pengaturan') }}"
               @class([
                   'group relative flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all duration-200 ease-out',
                   'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' => request()->routeIs('pengaturan*'),
                   'text-slate-400 hover:text-white hover:bg-slate-800/70' => !request()->routeIs('pengaturan*'),
               ])>
                <span @class([
                    'w-1 rounded-full bg-indigo-200 transition-all duration-300 ease-out',
                    'h-5 opacity-100' => request()->routeIs('pengaturan*'),
                    'h-0 opacity-0 group-hover:h-3 group-hover:opacity-50 group-hover:bg-slate-400' => !request()->routeIs('pengaturan*'),
                ])></span>
                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span class="transition-transform duration-200 group-hover:translate-x-0.5">Pengaturan</span>
            </a>
        </div>
    </nav>

    <!-- Profil User di Bagian Bawah Sidebar -->
    @php
        $authUser = auth()->user();
        $userName = $authUser?->name ?? 'Tamu';
        $userRole = $authUser?->role ?? 'Pengguna';
        $userInitials = collect(explode(' ', trim($userName)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('') ?: 'U';
    @endphp
    <div class="p-4 border-t border-slate-800 bg-slate-950/30">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('pengaturan') }}" title="Pengaturan Profil" class="flex items-center gap-3 flex-1 min-w-0 rounded-xl p-1 -m-1 hover:bg-slate-800/60 transition">
                <div class="w-9 h-9 rounded-full bg-indigo-500/20 border border-indigo-500/40 flex items-center justify-center text-indigo-400 font-bold text-sm shrink-0">
                    {{ $userInitials }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ $userName }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $userRole }}</p>
                </div>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" title="Keluar" class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const badgeUrl = @json(route('sidebar.badges'));

    async function refreshSidebarBadges() {
        if (document.hidden) return;

        try {
            const response = await fetch(badgeUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) return;

            const counts = await response.json();

            document.querySelectorAll('[data-sidebar-badge]').forEach(element => {

                const key = element.dataset.sidebarBadge;
                const count = Number(counts[key] || 0);

                element.textContent = count > 99
                    ? '99+'
                    : count;

                element.classList.toggle('hidden', count <= 0);

            });

        } catch (error) {
            // Pertahankan angka terakhir jika koneksi gagal.
        }
    }

    // Update pertama saat halaman dibuka.
    refreshSidebarBadges();

    // Update otomatis setiap 30 detik.
    setInterval(refreshSidebarBadges, 30000);

    // Update kembali saat pengguna membuka tab.
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refreshSidebarBadges();
        }
    });

});
</script>
