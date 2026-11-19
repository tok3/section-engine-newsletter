<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages;

use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Filament\Resources\NewsletterListResource;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Services\ExecuteUnsubscribeSync;
use Tok3\SectionEngineAudience\Services\ParseUnsubscribeInput;
use Tok3\SectionEngineAudience\Services\PreviewUnsubscribeSync;

/** @property-read Schema $form */
class ReconcileUnsubscribes extends Page
{
    use InteractsWithRecord;

    protected static string $resource = NewsletterListResource::class;

    protected string $view = 'section-engine-audience::filament.pages.reconcile-unsubscribes';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, bool|int|string>|null */
    public ?array $preview = null;

    /** @var array<string, int>|null */
    public ?array $result = null;

    public ?string $previewToken = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        static::getResource()::authorizeView($this->getRecord());
        $this->form->fill([
            'mode' => UnsubscribeSyncMode::UnsubscribeSupplied->value,
            'pasted_addresses' => null,
            'csv_file' => null,
            'email_column' => null,
            'cutoff' => null,
            'source_note' => null,
            'confirmed' => false,
            'high_impact_confirmed' => false,
        ]);
    }

    public function getTitle(): string
    {
        return __('section-engine-audience::sync.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->key('sync-form-layout', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Radio::make('mode')
                            ->label(__('section-engine-audience::sync.mode'))
                            ->options([
                                UnsubscribeSyncMode::UnsubscribeSupplied->value => __('section-engine-audience::sync.modes.unsubscribe_supplied'),
                                UnsubscribeSyncMode::KeepSupplied->value => __('section-engine-audience::sync.modes.keep_supplied'),
                            ])->required()->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                        Textarea::make('pasted_addresses')
                            ->label(__('section-engine-audience::sync.pasted_addresses'))
                            ->helperText(__('section-engine-audience::sync.source_choice_help'))
                            ->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                        FileUpload::make('csv_file')
                            ->label(__('section-engine-audience::sync.csv_file'))
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                            ->storeFiles(false)
                            ->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                        Select::make('email_column')
                            ->label(__('section-engine-audience::sync.email_column'))
                            ->options(fn (Get $get): array => $this->columnOptions($get('csv_file')))
                            ->visible(fn (Get $get): bool => filled($get('csv_file')))
                            ->required(fn (Get $get): bool => filled($get('csv_file')))
                            ->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                    ])->key('sync-input-stack', isInheritable: false),
                    Group::make([
                        DateTimePicker::make('cutoff')
                            ->label(__('section-engine-audience::sync.cutoff'))
                            ->helperText(__('section-engine-audience::sync.cutoff_help'))
                            ->visible(fn (Get $get): bool => $get('mode') === UnsubscribeSyncMode::KeepSupplied->value)
                            ->required(fn (Get $get): bool => $get('mode') === UnsubscribeSyncMode::KeepSupplied->value)
                            ->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                        Textarea::make('source_note')
                            ->label(__('section-engine-audience::sync.source_note'))
                            ->required()->maxLength(1000)
                            ->live()->afterStateUpdated(fn () => $this->invalidatePreview()),
                        Toggle::make('confirmed')
                            ->label(__('section-engine-audience::sync.confirmation'))
                            ->visible(fn (): bool => $this->previewToken !== null),
                        Toggle::make('high_impact_confirmed')
                            ->label(__('section-engine-audience::sync.high_impact_confirmation'))
                            ->visible(fn (): bool => ($this->preview['requiresHighImpactConfirmation'] ?? false) === true),
                    ])->key('sync-review-stack', isInheritable: false),
                ]),
        ])->statePath('data');
    }

    public function previewSync(ParseUnsubscribeInput $parser, PreviewUnsubscribeSync $previewer): void
    {
        $input = $this->input($parser);
        $preview = $previewer->handle($this->list(), $input);
        $this->preview = $preview->toArray();
        $this->previewToken = $preview->token;
        $this->result = null;
        $this->data['confirmed'] = false;
        $this->data['high_impact_confirmed'] = false;
    }

    public function executeSync(ParseUnsubscribeInput $parser, ExecuteUnsubscribeSync $executor): void
    {
        if (($this->data['confirmed'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'data.confirmed' => __('section-engine-audience::sync.confirmation_required'),
            ]);
        }
        if (($this->preview['requiresHighImpactConfirmation'] ?? false) === true
            && ($this->data['high_impact_confirmed'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'data.high_impact_confirmed' => __('section-engine-audience::sync.errors.high_impact_confirmation'),
            ]);
        }
        $state = $this->form->getState();
        $input = $this->inputFromState($parser, $state)->withPreviewToken(
            (string) $this->previewToken,
            (bool) ($state['high_impact_confirmed'] ?? false),
        );
        $admin = auth()->user();
        abort_unless($admin instanceof Authenticatable, 403);
        try {
            $result = $executor->handle($this->list(), $input, $admin, RequestProof::fromRequest(request()));
        } catch (ValidationException $exception) {
            throw $this->mapServiceErrors($exception, filled($state['csv_file'] ?? null));
        }
        $this->result = $result->toArray();
    }

    private function input(ParseUnsubscribeInput $parser): UnsubscribeSyncInput
    {
        return $this->inputFromState($parser, $this->form->getState());
    }

    /** @param array<string, mixed> $state */
    private function inputFromState(ParseUnsubscribeInput $parser, array $state): UnsubscribeSyncInput
    {
        $mode = UnsubscribeSyncMode::from((string) $state['mode']);
        $cutoff = filled($state['cutoff'] ?? null) ? CarbonImmutable::parse((string) $state['cutoff']) : null;

        $csv = $this->fileContent($state['csv_file'] ?? null);
        try {
            return $parser->handle(
                pastedAddresses: is_string($state['pasted_addresses'] ?? null) ? $state['pasted_addresses'] : null,
                csv: $csv,
                emailColumn: is_string($state['email_column'] ?? null) ? $state['email_column'] : null,
                mode: $mode,
                cutoff: $cutoff,
                sourceNote: (string) ($state['source_note'] ?? ''),
            );
        } catch (ValidationException $exception) {
            throw $this->mapServiceErrors($exception, $csv !== null);
        }
    }

    private function mapServiceErrors(ValidationException $exception, bool $hasCsv): ValidationException
    {
        $mapped = [];
        foreach ($exception->errors() as $field => $messages) {
            $targets = match ($field) {
                'source' => ['data.pasted_addresses', 'data.csv_file'],
                'source_note' => ['data.source_note'],
                'cutoff' => ['data.cutoff'],
                'csv' => ['data.csv_file'],
                'email_column' => ['data.email_column'],
                'emails' => ['data.'.($hasCsv ? 'csv_file' : 'pasted_addresses')],
                'preview_token' => ['data.confirmed'],
                'high_impact_confirmation' => ['data.high_impact_confirmed'],
                default => [$field],
            };

            foreach ($targets as $target) {
                $mapped[$target] = array_merge($mapped[$target] ?? [], $messages);
            }
        }

        return ValidationException::withMessages($mapped);
    }

    /** @return array<string, string> */
    private function columnOptions(mixed $state): array
    {
        $csv = $this->fileContent($state);
        if ($csv === null) {
            return [];
        }

        return collect(app(ParseUnsubscribeInput::class)->columns($csv))
            ->mapWithKeys(fn (string $column): array => [$column => $column])
            ->all();
    }

    private function fileContent(mixed $state): ?string
    {
        $file = is_array($state) ? collect($state)->first() : $state;

        if ($file instanceof TemporaryUploadedFile) {
            return $file->get();
        }

        return $file instanceof UploadedFile ? $file->getContent() : null;
    }

    private function invalidatePreview(): void
    {
        $this->preview = null;
        $this->previewToken = null;
        $this->result = null;
        $this->data['confirmed'] = false;
        $this->data['high_impact_confirmed'] = false;
    }

    private function list(): NewsletterList
    {
        /** @var NewsletterList $record */
        $record = $this->getRecord();

        return $record;
    }
}
