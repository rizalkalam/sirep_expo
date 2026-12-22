<?php

namespace App\Filament\Resources\Groups;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Groups\Pages\ManageGroups;
use App\Models\Group;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class GroupResource extends Resource
{
    protected static ?string $model = Group::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Admin';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'kelompok';

    protected static ?string $modelLabel = 'kelompok';

    protected static ?string $pluralModelLabel = 'kelompok';

    protected static ?string $navigationLabel = 'Kelompok';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        // Setelah mengajukan, perwakilan hanya bisa diganti selama pengajuan perlu revisi.
        $isLocked = fn (?Group $record): bool => $record?->submission !== null
            && $record->submission->status !== SubmissionStatus::PerluRevisi;

        return $schema->components([
            TextInput::make('nama')
                ->label('Nama kelompok')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('perwakilan_nama')
                ->label('Nama perwakilan')
                ->required()
                ->maxLength(255)
                ->disabled($isLocked),
            TextInput::make('perwakilan_nim')
                ->label('NIM perwakilan')
                ->required()
                ->maxLength(30)
                ->disabled($isLocked)
                ->helperText(fn (?Group $record): string => $isLocked($record)
                    ? 'Perwakilan terkunci karena kelompok sudah mengajukan. Minta revisi lebih dulu untuk menggantinya.'
                    : 'Harus sama dengan KTM karena dicocokkan saat pengambilan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->modifyQueryUsing(fn ($query) => $query->with('submission'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('nama')->label('Kelompok')->searchable()->sortable(),
                TextColumn::make('perwakilan_nama')
                    ->label('Perwakilan')
                    ->description(fn (Group $record): ?string => $record->perwakilan_nim)
                    ->searchable()
                    ->placeholder('Belum didaftarkan'),
                TextColumn::make('submission.status')->label('Pengajuan')->badge()->placeholder('Belum mengajukan'),
                TextColumn::make('tautan')
                    ->label('Tautan')
                    ->state('Salin tautan')
                    ->icon(Heroicon::OutlinedClipboard)
                    ->color('primary')
                    ->copyable()
                    ->copyableState(fn (Group $record): string => $record->link())
                    ->copyMessage('Tautan disalin'),
            ])
            ->recordActions([
                Action::make('gantiToken')
                    ->label('Ganti tautan')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Tautan lama langsung tidak bisa dipakai. Kirim tautan baru ke kelompok.')
                    ->authorize(fn (Group $record): bool => Gate::allows('update', $record))
                    ->action(function (Group $record): void {
                        $record->update(['token' => Group::newToken()]);
                        Notification::make()->success()->title('Tautan diganti')->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGroups::route('/'),
        ];
    }
}
