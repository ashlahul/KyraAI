<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Faq;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Pengaturan';

    protected static string $view = 'filament.pages.settings-page';

    public ?array $data = [];

    public function mount(): void
    {
        $tenant = Filament::getTenant();

        $this->form->fill([
            'operational_hours_text' => $tenant->operational_hours_text,
            'pickup_info' => $tenant->pickup_info,
            'payment_methods' => $tenant->payment_methods,
            'faqs' => Faq::where('tenant_id', $tenant->id)
                ->get()
                ->map(fn (Faq $faq) => [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'is_active' => $faq->is_active,
                ])
                ->toArray(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Knowledge Base AI')
                    ->description('Informasi ini akan digunakan AI untuk menjawab pertanyaan pelanggan via WhatsApp')
                    ->icon('heroicon-o-light-bulb')
                    ->schema([
                        Textarea::make('operational_hours_text')
                            ->label('Jam Operasional')
                            ->placeholder("Contoh:\nSenin - Jumat: 08.00 - 17.00 WIB\nSabtu: 08.00 - 15.00 WIB\nMinggu & Hari Libur: Tutup")
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('pickup_info')
                            ->label('Lokasi & Titik Jemput')
                            ->placeholder("Contoh:\n- Kantor kami: Jl. Raya Malang No. 123, Surabaya\n- Antar-jemput tersedia di area Surabaya (biaya Rp 50.000)\n- Bandara Juanda (biaya Rp 75.000)")
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('payment_methods')
                            ->label('Metode Pembayaran')
                            ->placeholder("Contoh:\n- Transfer Bank: BCA 1234567890 a.n. Rental Jaya\n- E-Wallet: GoPay, OVO, Dana\n- Cash di kantor (DP minimal 50%)")
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(1),

                Section::make('FAQ (Pertanyaan yang Sering Diajukan)')
                    ->description('Tambahkan FAQ agar AI bisa menjawab pertanyaan umum pelanggan')
                    ->icon('heroicon-o-question-mark-circle')
                    ->schema([
                        Repeater::make('faqs')
                            ->label('')
                            ->schema([
                                TextInput::make('question')
                                    ->label('Pertanyaan')
                                    ->required()
                                    ->placeholder('Contoh: Apa syarat rental mobil?')
                                    ->columnSpan(5),
                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true)
                                    ->inline(false)
                                    ->columnSpan(1),
                                Textarea::make('answer')
                                    ->label('Jawaban')
                                    ->required()
                                    ->rows(3)
                                    ->placeholder('Contoh: Syarat rental mobil adalah KTP asli, SIM A aktif, dan deposit Rp 500.000.')
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('+ Tambah FAQ')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $tenant = Filament::getTenant();

        $tenant->update([
            'operational_hours_text' => $data['operational_hours_text'] ?? null,
            'pickup_info' => $data['pickup_info'] ?? null,
            'payment_methods' => $data['payment_methods'] ?? null,
        ]);

        $existingIds = [];
        foreach ($data['faqs'] ?? [] as $faqData) {
            if (! empty($faqData['id'])) {
                Faq::where('id', $faqData['id'])->update([
                    'question' => $faqData['question'],
                    'answer' => $faqData['answer'],
                    'is_active' => $faqData['is_active'] ?? true,
                ]);
                $existingIds[] = $faqData['id'];
            } else {
                $faq = Faq::create([
                    'tenant_id' => $tenant->id,
                    'question' => $faqData['question'],
                    'answer' => $faqData['answer'],
                    'is_active' => $faqData['is_active'] ?? true,
                ]);
                $existingIds[] = $faq->id;
            }
        }

        Faq::where('tenant_id', $tenant->id)
            ->whereNotIn('id', $existingIds)
            ->delete();

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->body('Knowledge Base AI dan FAQ telah diperbarui.')
            ->success()
            ->send();
    }
}
