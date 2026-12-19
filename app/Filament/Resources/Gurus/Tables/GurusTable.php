<?php

namespace App\Filament\Resources\Gurus\Tables;

use App\Filament\Exports\GuruWorkbook;
use App\Filament\Imports\GuruImporter;
use App\Filament\Resources\Gurus\Pages\ListGurus;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GurusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')
                    ->label('No')
                    ->rowIndex(),
                ImageColumn::make('foto')
                    ->label('Foto')
                    ->disk('r2')
                    ->circular(),
                TextColumn::make('user.name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('jabatans.nama_jabatan')
                    ->label('Jabatan')
                    ->badge()
                    ->separator(',')
                    ->default('-')
                    ->searchable(),
                TextColumn::make('unit')
                    ->label('Unit Kepala Sekolah')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('jarak_rumah')
                    ->label('Jarak Rumah')
                    ->formatStateUsing(fn ($state) => round($state).' KM')
                    ->sortable(),
                TextColumn::make('agama')
                    ->label('Agama')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('jenis_kelamin')
                    ->label('Jenis Kelamin')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tempat_lahir')
                    ->label('Tempat Lahir')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tanggal_lahir')
                    ->label('Tanggal Lahir')
                    ->date('d-m-Y')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('alamat')
                    ->label('Alamat')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                //
            ])
            ->headerActions([
                Action::make('unduhDataGuru')
                    ->label('Unduh data')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('ViewAny:Guru') ?? false)
                    ->action(function (ListGurus $livewire): StreamedResponse {
                        $query = $livewire->getFilteredTableQuery();
                        $gurus = $query === null
                            ? new Collection
                            : $query->with(['user', 'jabatans', 'kelasWali'])->orderBy('id')->get();

                        return app(GuruWorkbook::class)->download($gurus);
                    }),
                Action::make('unduhTemplateGuru')
                    ->label('Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->tooltip('Unduh berkas contoh berisi judul kolom untuk unggah massal')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('ViewAny:Guru') ?? false)
                    ->action(fn (): StreamedResponse => app(GuruWorkbook::class)->template()),
                Action::make('unggahDataGuru')
                    ->label('Unggah data')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('gray')
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('Create:Guru') ?? false)
                    ->modalHeading('Unggah data guru massal')
                    ->modalDescription('Klik "Template" untuk mengunduh berkas contoh, lalu unggah kembali dalam format XLSX/CSV. Baris dicocokkan berdasarkan email. Email baru akan dibuatkan akun guru, email yang sudah terdaftar diperbarui. Baris yang salah akan dilewati tanpa membatalkan baris lain.')
                    ->modalSubmitActionLabel('Proses berkas')
                    ->schema([
                        FileUpload::make('berkas')
                            ->label('Berkas data guru')
                            ->disk('local')
                            ->directory('import-guru')
                            ->rules(['extensions:xlsx,csv'])
                            ->helperText('Format XLSX atau CSV, maksimal 2 MB.')
                            ->maxSize(2048)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $berkas = (string) $data['berkas'];
                        $hasil = app(GuruImporter::class)->import(Storage::disk('local')->path($berkas));

                        Storage::disk('local')->delete($berkas);

                        $ringkasan = $hasil['dibuat'].' guru baru, '.$hasil['diperbarui'].' guru diperbarui.';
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
