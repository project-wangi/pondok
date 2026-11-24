<x-filament-panels::page>
    <div class="presensi-page pengaturan-gaji-page">
        @if ($errors->any())
            <div class="presensi-errors" role="alert">
                <p class="presensi-label">Tarif gaji belum dapat disimpan. Periksa isian berikut.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form wire:submit="simpan" class="pengaturan-gaji-form" x-data="{}">
            <x-filament::section
                heading="Tarif komponen gaji"
                description="Tarif ini dipakai halaman Gaji Guru, slip gaji, dan rekap Excel. Perubahan langsung berlaku untuk perhitungan bulan yang dipilih."
            >
                <div class="pengaturan-gaji-grid">
                    <div class="pengaturan-gaji-field">
                        <label for="gaji-honor-per-jp">Honor per JP</label>
                        <input
                            id="gaji-honor-per-jp"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="honorPerJp"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                        >
                        <p class="pengaturan-gaji-help">Rupiah untuk setiap jam pelajaran.</p>
                    </div>

                    <div class="pengaturan-gaji-field">
                        <label for="gaji-menit-per-jp">Menit per JP</label>
                        <input
                            id="gaji-menit-per-jp"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="menitPerJp"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '')"
                        >
                        <p class="pengaturan-gaji-help">Durasi satu JP dalam menit.</p>
                    </div>

                    <div class="pengaturan-gaji-field">
                        <label for="gaji-transport-per-km">Transport per km</label>
                        <input
                            id="gaji-transport-per-km"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="transportPerKm"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                        >
                        <p class="pengaturan-gaji-help">Rupiah per km dikali jumlah hari hadir.</p>
                    </div>

                    <div class="pengaturan-gaji-field">
                        <label for="gaji-honor-rapat">Honor rapat</label>
                        <input
                            id="gaji-honor-rapat"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="honorRapat"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                        >
                        <p class="pengaturan-gaji-help">Rupiah untuk setiap rapat yang dihadiri.</p>
                    </div>

                    <div class="pengaturan-gaji-field">
                        <label for="gaji-honor-piket">Honor piket</label>
                        <input
                            id="gaji-honor-piket"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="honorPiket"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                        >
                        <p class="pengaturan-gaji-help">Rupiah untuk setiap hari piket.</p>
                    </div>

                    <div class="pengaturan-gaji-field">
                        <label for="gaji-potongan-donasi">Potongan donasi per anak</label>
                        <input
                            id="gaji-potongan-donasi"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="pengaturan-gaji-input"
                            wire:model="potonganDonasi"
                            x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                        >
                        <p class="pengaturan-gaji-help">Rupiah potongan untuk setiap anak pada donasi bulan berjalan.</p>
                    </div>
                </div>
            </x-filament::section>

            <div class="pengaturan-gaji-actions">
                <p class="presensi-help">
                    Tunjangan jabatan dan nominal peminatan tetap diatur pada menu Jabatan dan Jenis Peminatan.
                </p>
                <x-filament::button type="submit">
                    Simpan tarif
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
