<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Filament\Resources\Groups\GroupResource;
use App\Models\Group;
use App\Support\GroupImport;
use App\Support\GroupLinksFile;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManageGroups extends ManageRecords
{
    protected static string $resource = GroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')
                ->label('Unduh daftar tautan')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('viewAny', Group::class))
                ->action(fn (): BinaryFileResponse => response()
                    ->download(GroupLinksFile::create(), 'tautan-kelompok.xlsx')
                    ->deleteFileAfterSend()),
            Action::make('impor')
                ->label('Tempel daftar')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('create', Group::class))
                ->modalHeading('Tambah banyak kelompok')
                ->modalSubmitActionLabel('Buat kelompok')
                ->schema([
                    Textarea::make('daftar')
                        ->label('Satu kelompok per baris: nama kelompok; nama perwakilan; NIM')
                        ->placeholder('Kelompok 1; Budi Santoso; 0123456789')
                        ->helperText('Bisa juga menyalin tiga kolom langsung dari Excel.')
                        ->rows(10)
                        ->required()
                        ->live(debounce: 500),
                    Text::make(fn (Get $get): string => $this->previewText($get('daftar'))),
                ])
                ->action(function (array $data): void {
                    $count = GroupImport::run($data['daftar']);
                    Notification::make()->success()->title("{$count} kelompok dibuat")->send();
                }),
            CreateAction::make()->label('Tambah kelompok'),
        ];
    }

    private function previewText(?string $text): string
    {
        $preview = GroupImport::preview($text);
        $result = 'Pratinjau: '.count($preview['new']).' kelompok akan dibuat';

        if ($preview['new'] !== []) {
            $result .= ' ('.implode(', ', array_map(fn (array $row): string => "{$row['nama']}: {$row['perwakilan_nama']}, {$row['perwakilan_nim']}", $preview['new'])).')';
        }

        if ($preview['skipped'] !== []) {
            $result .= '. Dilewati karena sudah ada atau ganda: '.implode(', ', $preview['skipped']);
        }

        if ($preview['invalid'] !== []) {
            $result .= '. Tidak dibuat karena isinya tidak lengkap: '.implode(' | ', $preview['invalid']);
        }

        return $result.'.';
    }
}
