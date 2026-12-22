<?php

namespace App\Filament\Pages;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Exceptions\ActionNotAllowed;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Pengaturan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Admin';

    protected static ?int $navigationSort = 30;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('update', Setting::class);
    }

    public function mount(): void
    {
        $this->form->fill(Setting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Uang')->columns(2)->schema([
                    $this->rupiah('plafon', 'Plafon per kelompok')
                        ->disabled(fn (): bool => UpdateSettings::isPlafonLocked())
                        ->helperText(fn (): ?string => UpdateSettings::isPlafonLocked()
                            ? 'Terkunci karena sudah ada pengajuan yang disetujui atau dibayar.'
                            : null),
                    $this->rupiah('kas_awal', 'Kas awal'),
                    Select::make('metode_bayar')
                        ->label('Metode bayar')
                        ->options(PaymentMethodOption::class)
                        ->required()
                        ->selectablePlaceholder(false),
                ]),
                Section::make('Jadwal')->columns(2)->description('Batas tanggal berlaku sampai akhir hari tersebut.')->schema([
                    DatePicker::make('batas_pengajuan')->label('Batas pengajuan'),
                    DatePicker::make('batas_pengambilan')->label('Batas pengambilan'),
                    DatePicker::make('batas_sanggahan')->label('Batas sanggahan'),
                    TextInput::make('tempat_pengambilan')->label('Tempat pengambilan')->maxLength(255),
                    Textarea::make('jadwal_pengambilan')->label('Jadwal pengambilan')->rows(3)->maxLength(1000),
                    TextInput::make('kontak')->label('Kontak panitia')->maxLength(255),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Simpan')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        try {
            app(UpdateSettings::class)->handle(auth()->user(), $this->form->getState());
        } catch (ActionNotAllowed $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }

    private function rupiah(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('Rp')
            ->numeric()
            ->integer()
            ->minValue(0)
            ->maxValue(1_000_000_000)
            ->required();
    }
}
