<?php

namespace App\Filament\Resources\Insights;

use App\Enums\ArticleFormat;
use App\Enums\ArticleType;
use App\Enums\InsightStatus;
use App\Filament\Forms\Components\TinyMceEditor;
use App\Filament\Resources\Editorial\EditorialResource;
use App\Filament\Resources\Insights\InsightResource\Pages;
use App\Models\Insight;
use App\Services\InsightEditorialWorkflowService;
use App\Support\WritingGuide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InsightResource extends Resource
{
    /** Panjang ringkasan yang masih nyaman dibaca di bawah judul, terutama di ponsel. */
    public const EXCERPT_IDEAL = WritingGuide::EXCERPT_IDEAL;

    protected static ?string $model = Insight::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Semua Artikel';

    protected static ?string $modelLabel = 'Artikel';

    protected static ?string $pluralModelLabel = 'Semua Artikel';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return static::isSuperAdmin() ? 'Semua Artikel' : 'Tulisan Saya';
    }

    public static function getPluralModelLabel(): string
    {
        return static::isSuperAdmin() ? 'Semua Artikel' : 'Tulisan Saya';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Perlu Revisi')
                ->description('Perbaiki naskah sesuai catatan, lalu kirim ulang ke editor yang sama.')
                ->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn (?Insight $record): bool => $record?->needsRevision() ?? false)
                ->schema([
                    Placeholder::make('revision_note')
                        ->label('Catatan Editor')
                        ->content(fn (?Insight $record): string => $record?->editor_notes ?: 'Lihat catatan editor.'),
                ])
                ->columnSpanFull(),
            Section::make('Panduan Penulis')
                ->description('Panjang naskah, judul, ringkasan, subjudul, dan rujukan.')
                ->icon('heroicon-o-book-open')
                ->schema([View::make('filament.partials.writing-guide-items')])
                ->collapsible()
                ->collapsed()
                ->columnSpanFull(),
            Placeholder::make('submission_checklist')
                ->label('Kelengkapan Naskah')
                ->content(fn ($get): string => static::formCompletenessSummary($get))
                ->columnSpanFull(),
            Grid::make(['default' => 1, 'xl' => 12])
                ->schema([
                    Group::make()->schema([
                        Section::make('Konten')
                            ->description('Tulis dan lengkapi naskah utama.')
                            ->schema([
                                Textarea::make('title')
                                    ->label('Judul Artikel')
                                    ->helperText('Sebut pokok hukumnya dan jangan memakai huruf kapital semua. Contoh: Kapan Merger Wajib Dilaporkan ke KPPU?')
                                    ->hint(WritingGuide::characterCounter('title', WritingGuide::TITLE_IDEAL))
                                    ->rows(3)
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($get, $set, ?string $old, ?string $state, ?Insight $record): void {
                                        if ($record?->published_at || $record?->status?->canonical() === InsightStatus::Published) {
                                            return;
                                        }
                                        $currentSlug = (string) ($get('slug') ?? '');

                                        if (filled($currentSlug) && $currentSlug !== Str::slug((string) $old)) {
                                            return;
                                        }

                                        $set('slug', Str::slug((string) $state));
                                    })
                                    ->columnSpanFull(),
                                Grid::make(['default' => 1, 'md' => 2])->schema([
                                    Select::make('insight_category_id')
                                        ->label('Kategori')
                                        ->relationship('category', 'name')
                                        ->searchable()
                                        ->preload(),
                                    Select::make('authors')
                                        ->label('Penulis')
                                        ->relationship('authors', 'name')
                                        ->multiple()
                                        ->searchable()
                                        ->preload(),
                                    Select::make('legalFields')
                                        ->label('Bidang Hukum')
                                        ->relationship('legalFields', 'name', fn (Builder $query): Builder => $query->orderBy('sort_order'))
                                        ->helperText('Boleh lebih dari satu.')
                                        ->multiple()
                                        ->preload(),
                                    Select::make('article_type')
                                        ->label('Jenis Tulisan')
                                        ->options(ArticleType::options())
                                        ->placeholder('Belum ditentukan')
                                        ->helperText('Pembaruan Regulasi hanya untuk aturan yang sudah ditetapkan. Pembahasan RUU masuk Analisis.'),
                                ])->columnSpanFull(),
                                TinyMceEditor::make('content')
                                    ->label('Isi Artikel')
                                    ->hint(WritingGuide::contentCounter())
                                    ->helperText('Ringkas 500–600 kata, Analisis 800–1.500 kata. Beri subjudul dengan Heading 2, bukan teks tebal, dan tautkan 2–4 artikel Edulaw yang berkaitan.')
                                    ->placeholder('Tulis isi artikel di sini…')
                                    ->height(650)
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('insights/content-images')
                                    ->fileAttachmentsVisibility('public')
                                    ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                    ->fileAttachmentsMaxSize(4096)
                                    ->rule(static function (): \Closure {
                                        return static function (string $attribute, mixed $value, \Closure $fail): void {
                                            if (static::contentContainsH1(is_string($value) ? $value : null)) {
                                                $fail('Isi artikel tidak boleh menggunakan H1. Gunakan H2 untuk bagian utama dan H3 untuk subbagian.');
                                            }

                                            if (static::contentContainsUnsafeHtml(is_string($value) ? $value : null)) {
                                                $fail('Isi artikel mengandung HTML aktif atau URL yang tidak aman. Hapus script, iframe, event handler, dan URL javascript/data.');
                                            }
                                        };
                                    })
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Metadata')
                            ->description('Ringkasan, topik, alamat artikel, dan metadata pencarian.')
                            ->schema([
                                Textarea::make('excerpt')
                                    ->label('Ringkasan')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Satu atau dua kalimat, sebaiknya paling banyak '.self::EXCERPT_IDEAL.' karakter. Tampil besar di bawah judul artikel.')
                                    ->hint(WritingGuide::characterCounter('excerpt', self::EXCERPT_IDEAL))
                                    ->columnSpanFull(),
                                Textarea::make('disclosure')
                                    ->label('Pengungkapan Kepentingan')
                                    ->rows(3)
                                    ->maxLength(600)
                                    ->helperText('Hubungan, jabatan, atau pendanaan penulis yang berkaitan dengan topik. Tampil di akhir artikel; kosongkan bila tidak ada.')
                                    ->columnSpanFull(),
                                Select::make('tags')->label('Tag')->helperText('3–6 tag. Pilih yang sudah ada lebih dulu.')->relationship('tags', 'name')->multiple()->searchable()->preload()->columnSpanFull(),
                                TextInput::make('slug')->label('Slug')->disabled(fn (?Insight $record): bool => (bool) ($record?->published_at || $record?->status?->canonical() === InsightStatus::Published))->required()->unique(ignoreRecord: true)->maxLength(255)->columnSpanFull(),
                                TextInput::make('seo_title')->label('SEO Title')->maxLength(300)->helperText('Judul yang tampil di Google. Isi versi pendeknya bila judul artikel panjang.')->hint(WritingGuide::characterCounter('seo_title', WritingGuide::SEO_TITLE_IDEAL))->columnSpanFull(),
                                Textarea::make('seo_description')->label('Deskripsi SEO')->rows(3)->maxLength(190)->helperText('Satu atau dua kalimat utuh yang menjelaskan isi artikel kepada pencari di Google.')->hint(WritingGuide::characterCounter('seo_description', WritingGuide::SEO_DESCRIPTION_IDEAL))->columnSpanFull(),
                                FileUpload::make('og_image')
                                    ->label('OG Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('seo/og-images')
                                    ->visibility('public')
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(4096)
                                    ->columnSpanFull(),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ])->columnSpan(['xl' => 8]),
                    Group::make()->schema([
                        Section::make('Editorial')
                            ->description('Status naskah dan penugasan editor.')
                            ->schema([
                                Placeholder::make('status_info')
                                    ->label('Status')
                                    ->content(fn (?Insight $record): string => $record?->status->canonical()->label() ?? 'Draf'),
                                Placeholder::make('editor_info')
                                    ->label('Editor')
                                    ->content(fn (?Insight $record): string => $record?->assignedEditor?->name ?? 'Belum ditugaskan'),
                                Placeholder::make('submitted_info')
                                    ->label('Dikirim')
                                    ->content(fn (?Insight $record): string => $record?->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum dikirim'),
                                Placeholder::make('published_info')
                                    ->label('Terbit')
                                    ->content(fn (?Insight $record): string => $record?->published_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum terbit'),
                                Placeholder::make('editor_notes_info')
                                    ->label('Catatan Editor')
                                    ->content(fn (?Insight $record): string => $record?->editor_notes ?: 'Belum ada catatan.')
                                    ->visible(fn (?Insight $record): bool => filled($record?->editor_notes)),
                                Placeholder::make('reading_time_preview')
                                    ->label('Estimasi baca')
                                    ->content(fn ($get): string => static::estimateReadingTime($get('content')).' menit'),
                            ]),
                        Section::make('Format Artikel')
                            ->description('Ditentukan redaksi. Jumlah kata hanya menjadi saran.')
                            ->schema([
                                Placeholder::make('article_format_suggestion')
                                    ->label('Saran')
                                    ->content(fn ($get): string => static::articleFormatSuggestion($get('content'))),
                                Select::make('article_format')
                                    ->label('Format')
                                    ->options(ArticleFormat::options())
                                    ->placeholder('Belum ditentukan')
                                    ->live(),
                                Repeater::make('key_points')
                                    ->label('Pokok Gagasan')
                                    ->helperText('Tulis 3–5 butir. Tampil sebelum isi artikel.')
                                    ->simple(Textarea::make('point')->hiddenLabel()->rows(2)->required()->maxLength(300))
                                    ->defaultItems(0)
                                    ->minItems(fn ($state): int => filled($state) ? 3 : 0)
                                    ->maxItems(5)
                                    ->addActionLabel('Tambah butir')
                                    ->visible(fn ($get): bool => static::isAnalysisFormat($get('article_format'))),
                            ])
                            ->visible(fn (): bool => static::canManageEditorialWorkflow()),
                        Section::make('Gambar Sampul')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                FileUpload::make('cover_image')
                                    ->label('Gambar Sampul')
                                    ->helperText('JPG, PNG, atau WebP. Maksimal 4 MB.')
                                    ->image()
                                    ->disk('public')
                                    ->directory('insights')
                                    ->visibility('public')
                                    ->imageEditor()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(4096)
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Penempatan')
                            ->schema([
                                Toggle::make('featured')->label('Artikel Unggulan')
                                    ->helperText('Menjadi Editorial Utama selama 30 hari sejak terbit, lalu diganti tulisan terbaru.'),
                                Toggle::make('editor_pick')->label('Pilihan Editor'),
                                TextInput::make('sort_order')->label('Urutan')->numeric()->minValue(0)->default(0),
                            ])
                            ->visible(fn (): bool => static::canManageEditorialWorkflow())
                            ->collapsible()
                            ->collapsed(),
                    ])->columnSpan(['xl' => 4]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function isAnalysisFormat(mixed $format): bool
    {
        return ($format instanceof ArticleFormat ? $format : ArticleFormat::tryFrom((string) $format)) === ArticleFormat::Analysis;
    }

    public static function articleFormatSuggestion(?string $html): string
    {
        $words = ArticleFormat::wordCount($html);
        $format = ArticleFormat::suggestFor($words);

        return $format
            ? $format->label().' ('.number_format($words, 0, ',', '.').' kata tanpa catatan kaki)'
            : 'Tersedia setelah isi artikel ditulis.';
    }

    public static function formCompletenessSummary($get): string
    {
        $missing = collect([
            'judul' => blank($get('title')),
            'kategori' => blank($get('insight_category_id')),
            'penulis' => blank($get('authors')),
            'isi artikel' => blank(trim(strip_tags((string) $get('content')))),
            'sampul' => blank($get('cover_image')),
        ])->filter()->keys();

        return $missing->isEmpty()
            ? 'Isian utama lengkap. Kelengkapan akhir diperiksa saat kirim atau terbit.'
            : 'Belum lengkap: '.$missing->join(', ').'. Simpan untuk memperbarui pemeriksaan.';
    }

    public static function prepareFormDataForPersistence(array $data): array
    {
        if (static::contentContainsH1($data['content'] ?? null)) {
            throw ValidationException::withMessages(['content' => 'Isi artikel tidak boleh menggunakan H1.']);
        }

        if (static::contentContainsUnsafeHtml($data['content'] ?? null)) {
            throw ValidationException::withMessages([
                'content' => 'Isi artikel mengandung HTML aktif atau URL yang tidak aman.',
            ]);
        }

        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug((string) $data['slug']) : Str::slug((string) ($data['title'] ?? ''));
        $data['excerpt'] = filled($data['excerpt'] ?? null) ? trim((string) $data['excerpt']) : static::excerptFromContent($data['content'] ?? null);
        $data['seo_title'] = filled($data['seo_title'] ?? null) ? trim((string) $data['seo_title']) : ($data['title'] ?? null);
        $data['seo_description'] = filled($data['seo_description'] ?? null) ? trim((string) $data['seo_description']) : static::excerptFromContent($data['content'] ?? null, 180);
        $data['og_image'] = filled($data['og_image'] ?? null) ? $data['og_image'] : ($data['cover_image'] ?? null);
        $data['reading_time'] = static::estimateReadingTime($data['content'] ?? null);

        if (($data['status'] ?? null) === InsightStatus::Published->value) {
            $errors = collect([
                'cover_image' => blank($data['cover_image'] ?? null) ? 'Sampul wajib diisi sebelum artikel diterbitkan.' : null,
                'excerpt' => blank($data['excerpt'] ?? null) ? 'Ringkasan wajib diisi sebelum artikel diterbitkan.' : null,
            ])->filter()->all();

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $data;
    }

    public static function contentContainsH1(?string $html): bool
    {
        return preg_match('/<h1\b[^>]*>/i', (string) $html) === 1;
    }

    public static function contentContainsUnsafeHtml(?string $html): bool
    {
        $decodedHtml = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/<(?:script|iframe|object|embed|form|input|button|textarea|select|option|meta|link|style)\b/i', $decodedHtml) === 1
            || preg_match('/\son[a-z]+\s*=\s*/i', $decodedHtml) === 1
            || preg_match('/\s(?:href|src|xlink:href)\s*=\s*(["\']?)\s*(?:javascript|vbscript|data)\s*:/i', $decodedHtml) === 1;
    }

    public static function publishReadinessIssues(Insight $insight): array
    {
        return collect([
            blank($insight->cover_image) ? 'cover' : null,
            blank($insight->excerpt) ? 'excerpt' : null,
            ! $insight->authors()->exists() ? 'penulis' : null,
            static::contentContainsH1($insight->content) ? 'hapus H1 dari isi artikel' : null,
        ])->filter()->values()->all();
    }

    public static function isPublishReady(Insight $insight): bool
    {
        return static::publishReadinessIssues($insight) === [];
    }

    public static function excerptFromContent(?string $html, int $limit = 220): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8')) ?? '');

        if ($text === '') {
            return null;
        }

        // Batas sudah termasuk tanda elipsis, agar hasilnya tidak ditolak saat artikel disimpan lagi.
        return mb_strlen($text) <= $limit ? $text : Str::limit($text, $limit - 3, '...');
    }

    public static function estimateReadingTime(?string $html): int
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)) ?? '');
        preg_match_all('/[\p{L}\p{N}]+/u', $text, $matches);

        return max(1, (int) ceil(count($matches[0] ?? []) / 200));
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['authors:id,name', 'category:id,name', 'assignedEditor:id,name']);
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (static::isSuperAdmin()) {
            return $query;
        }

        return $query->where('created_by', $user->id);
    }

    private static function isSuperAdmin(): bool
    {
        return Auth::user()?->hasAnyRole(['super_admin', 'Super Admin', 'SuperAdmin']) ?? false;
    }

    public static function canManageEditorialWorkflow(): bool
    {
        $user = Auth::user();

        return filled($user) && $user->hasAnyRole(['super_admin', 'Super Admin', 'SuperAdmin']);
    }

    public static function statusOptions(): array
    {
        return InsightStatus::options();
    }

    public static function normalizeStatusForDisplay(InsightStatus|string|null $status): string
    {
        $status = $status instanceof InsightStatus ? $status : InsightStatus::tryFrom((string) $status);

        return ($status ?? InsightStatus::Draft)->canonical()->value;
    }

    public static function statusLabel(InsightStatus|string|null $status): string
    {
        $enum = $status instanceof InsightStatus ? $status : InsightStatus::tryFrom((string) $status);

        return ($enum ?? InsightStatus::Draft)->canonical()->label();
    }

    public static function statusColor(InsightStatus|string|null $status): string
    {
        $enum = $status instanceof InsightStatus ? $status : InsightStatus::tryFrom((string) $status);

        return ($enum ?? InsightStatus::Draft)->canonical()->color();
    }

    public static function canSubmitRecord(Insight $record): bool
    {
        return Auth::user()?->can('submit', $record) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'edulaw-insight-table'])
            ->columns([
                ViewColumn::make('article')
                    ->label('Artikel')
                    ->view('filament.tables.columns.insight-article')
                    ->searchable(['title', 'authors.name'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('title', $direction))
                    ->extraHeaderAttributes(['class' => 'edulaw-insight-article-header'])
                    ->extraCellAttributes(['class' => 'edulaw-insight-article-cell'])
                    ->grow(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => static::statusLabel($state))
                    ->color(fn ($state): string => static::statusColor($state))
                    ->extraHeaderAttributes(['class' => 'edulaw-insight-status-header'])
                    ->extraCellAttributes(['class' => 'edulaw-insight-status-cell']),
                TextColumn::make('assignedEditor.name')
                    ->label('Editor')
                    ->placeholder('Belum ditugaskan')
                    ->wrap()
                    ->tooltip(fn (Insight $record): ?string => $record->assignedEditor?->name)
                    ->visible(fn (): bool => static::canManageEditorialWorkflow())
                    ->visibleFrom('md')
                    ->extraHeaderAttributes(['class' => 'edulaw-insight-editor-header'])
                    ->extraCellAttributes(['class' => 'edulaw-insight-editor-cell']),
                TextColumn::make('submitted_at')
                    ->label('Dikirim / diperbarui')
                    ->state(fn (Insight $record) => $record->submitted_at ?: $record->updated_at)
                    ->dateTime('d M Y')
                    ->sortable()
                    ->visibleFrom('lg')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->extraHeaderAttributes(['class' => 'edulaw-insight-submitted-header'])
                    ->extraCellAttributes(['class' => 'edulaw-insight-submitted-cell']),
                TextColumn::make('updated_at')
                    ->label('Terakhir diperbarui')
                    ->since()
                    ->sortable()
                    ->visibleFrom('xl')
                    ->extraHeaderAttributes(['class' => 'edulaw-insight-updated-header'])
                    ->extraCellAttributes(['class' => 'edulaw-insight-updated-cell']),
            ])
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cari judul atau penulis...')
            ->paginationPageOptions([10, 25, 50])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(static::statusOptions()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('Sunting'),
                    EditorialResource::assignmentAction(),
                    EditorialResource::reassignmentAction(),
                    Action::make('workspace')
                        ->label('Buka')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Insight $record): string => EditorialResource::getUrl('workspace', ['record' => $record]))
                        ->visible(fn (Insight $record): bool => Auth::user()?->can('accessEditorialWorkspace', $record) ?? false),
                    Action::make('submit')
                        ->label('Kirim untuk Ditinjau')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->visible(fn (Insight $record): bool => static::canSubmitRecord($record))
                        ->action(function (Insight $record): void {
                            try {
                                app(InsightEditorialWorkflowService::class)->submit($record, Auth::user());
                                Notification::make()->success()->title('Naskah dikirim untuk ditinjau')->send();
                            } catch (ValidationException $exception) {
                                Notification::make()->danger()->title('Naskah belum lengkap')->body(collect($exception->errors())->flatten()->implode(' '))->persistent()->send();
                            }
                        }),
                    EditorialResource::historyAction(),
                    Action::make('view_public')
                        ->label('Lihat di situs')
                        ->icon('heroicon-o-eye')
                        ->url(fn (Insight $record): string => route('insights.show', $record->slug))
                        ->openUrlInNewTab()
                        ->visible(fn (Insight $record): bool => $record->status->canonical() === InsightStatus::Published),
                    ReplicateAction::make()
                        ->label('Duplikasi')
                        ->visible(fn (): bool => static::canCreate())
                        ->mutateRecordDataUsing(fn (array $data, Insight $record): array => [
                            ...$data,
                            'title' => Str::limit($record->title.' (Salinan)', 255, ''),
                            'slug' => static::uniqueDuplicateSlug($record),
                            'status' => InsightStatus::Draft->value,
                            'published_at' => null,
                            'archived_at' => null,
                            'reviewed_by' => null,
                            'reviewed_at' => null,
                            'assigned_editor_id' => null,
                            'assigned_by' => null,
                            'assigned_at' => null,
                            'submitted_at' => null,
                            'editor_notes' => null,
                            'created_by' => Auth::id(),
                            'updated_by' => Auth::id(),
                        ])
                        ->after(function (Insight $record, Insight $replica): void {
                            $record->loadMissing(['authors', 'tags', 'legalFields']);
                            $replica->authors()->sync($record->authors->mapWithKeys(fn ($author): array => [
                                $author->getKey() => ['author_order' => $author->pivot->author_order, 'role' => $author->pivot->role],
                            ])->all());
                            $replica->tags()->sync($record->tags->modelKeys());
                            $replica->legalFields()->sync($record->legalFields->modelKeys());
                        }),
                    Action::make('archive')
                        ->label('Arsipkan')
                        ->icon('heroicon-o-archive-box')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Insight $record): bool => Auth::user()?->can('archive', $record) ?? false)
                        ->action(fn (Insight $record) => app(InsightEditorialWorkflowService::class)->archive($record, Auth::user())),
                    DeleteAction::make()->label('Hapus'),
                ])->label('Aksi')->icon('heroicon-o-ellipsis-vertical'),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function applyPublishReadyFilter(Builder $query): Builder
    {
        return $query
            ->whereNotNull('cover_image')
            ->where('cover_image', '!=', '')
            ->whereNotNull('excerpt')
            ->where('excerpt', '!=', '')
            ->whereHas('authors')
            ->where(fn (Builder $query): Builder => $query->whereNull('content')->orWhere('content', 'not like', '%<h1%'));
    }

    public static function applyNotPublishReadyFilter(Builder $query): Builder
    {
        return $query->where(fn (Builder $query): Builder => $query
            ->whereNull('cover_image')
            ->orWhere('cover_image', '')
            ->orWhereNull('excerpt')
            ->orWhere('excerpt', '')
            ->orWhereDoesntHave('authors')
            ->orWhere('content', 'like', '%<h1%'));
    }

    public static function uniqueDuplicateSlug(Insight $record): string
    {
        $base = Str::limit(Str::slug($record->slug ?: $record->title).'-salinan', 240, '');
        $slug = $base;
        $suffix = 2;

        while (Insight::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 235, '').'-'.$suffix++;
        }

        return $slug;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsights::route('/'),
            'create' => Pages\CreateInsight::route('/create'),
            'edit' => Pages\EditInsight::route('/{record}/edit'),
        ];
    }
}
