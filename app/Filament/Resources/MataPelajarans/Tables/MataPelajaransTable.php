<?php

namespace App\Filament\Resources\MataPelajarans\Tables;

use App\Filament\Exports\MataPelajaranWorkbook;
use App\Filament\Imports\MataPelajaranImporter;
use App\Filament\Resources\MataPelajarans\Pages\ListMataPelajarans;
use App\Models\ERapor;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MataPelajaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('erapors:id,mata_pelajaran_id,kkm'))
            ->columns([
                TextColumn::make('row_index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('kode_mapel')
                    ->label('Kode')
                    ->searchable(),
                TextColumn::make('nama_mapel')
                    ->label('Nama Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->formatStateUsing(fn (?string $state): string => MataPelajaran::KATEGORI[$state ?? 'reguler'] ?? (string) $state)
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'lisan' ? 'warning' : 'gray'),
                TextColumn::make('kkm_rapor')
                    ->label('KKM')
                    ->tooltip('Diambil dari KKM yang diisi guru pada e-Rapor. Angka bertanda (default) berarti guru belum menyimpan e-Rapor.')
                    ->getStateUsing(function (MataPelajaran $record): string {
                        $kkms = $record->erapors
                            ->pluck('kkm')
                            ->filter(fn (?int $kkm): bool => $kkm !== null)
                            ->unique()
                            ->sort()
                            ->values();

                        return $kkms->isEmpty()
                            ? ERapor::DEFAULT_KKM.' (default)'
                            : $kkms->implode(', ');
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(Kelas::UNITS),
            ])
            ->headerActions([
                Action::make('unduhDataMapel')
                    ->label('Unduh data')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('ViewAny:MataPelajaran') ?? false)
                    ->action(function (ListMataPelajarans $livewire): StreamedResponse {
                        $query = $livewire->getFilteredTableQuery();
                        $mapels = $query === null
                            ? new Collection
                            : $query->orderBy('nama_mapel')->orderBy('id')->get();

                        return app(MataPelajaranWorkbook::class)->download($mapels);
                    }),
                Action::make('unduhTemplateMapel')
                    ->label('Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->tooltip('Unduh berkas contoh berisi judul kolom untuk unggah massal')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('ViewAny:MataPelajaran') ?? false)
                    ->action(fn (): StreamedResponse => app(MataPelajaranWorkbook::class)->template()),
                Action::make('unggahDataMapel')
                    ->label('Unggah data')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('gray')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('Create:MataPelajaran') ?? false)
                    ->modalHeading('Unggah data mata pelajaran massal')
                    ->modalDescription('Klik "Template" untuk mengunduh berkas contoh, lalu unggah kembali dalam format XLSX/CSV. Baris dicocokkan berdasarkan kode, atau nama + unit bila kode kosong. Baris yang salah akan dilewati tanpa membatalkan baris lain.')
                    ->modalSubmitActionLabel('Proses berkas')
                    ->schema([
                        FileUpload::make('berkas')
                            ->label('Berkas data mata pelajaran')
                            ->disk('local')
                            ->directory('import-mata-pelajaran')
                            ->rules(['extensions:xlsx,csv'])
                            ->helperText('Format XLSX atau CSV, maksimal 2 MB.')
                            ->maxSize(2048)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $berkas = (string) $data['berkas'];
                        $hasil = app(MataPelajaranImporter::class)->import(Storage::disk('local')->path($berkas));

                        Storage::disk('local')->delete($berkas);

                        $ringkasan = $hasil['dibuat'].' mata pelajaran baru, '.$hasil['diperbarui'].' mata pelajaran diperbarui.';
                        $ditampilkan = array_slice($hasil['gagal'], 0, 10);
                        $body = e($ringkasan);

                        if ($hasil['jumlah_gagal'] > 0) {
                            $body .= '<br><br>'.e($hasil['jumlah_gagal'].' baris dilewati dan tidak mengubah data. Perbaiki baris berikut lalu unggah ulang:')
                                .'<br>'.implode('<br>', array_map(
                                    fn (string $galat): string => e($galat),
                                    $ditampilkan,
                                ));

                            if ($hasil['jumlah_gagal'] > count($ditampilkan)) {
                                $body .= '<br>'.e('… dan '.($hasil['jumlah_gagal'] - count($ditampilkan)).' baris lainnya.');
                            }
                        }

                        $notification = Notification::make()
                            ->title($hasil['jumlah_gagal'] === 0 ? 'Unggah data selesai' : 'Unggah data selesai dengan catatan')
                            ->body(new HtmlString($body))
                            ->persistent();

                        $hasil['jumlah_gagal'] === 0 ? $notification->success() : $notification->warning();

                        $notification->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([

            ]);
    }
}
