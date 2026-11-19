<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Tok3\SectionEngineAudience\Models\Delivery;

/** @extends AuthorizedResource<Delivery> */
class DeliveryResource extends AuthorizedResource
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = Delivery::class;

    protected static ?string $slug = 'audience-deliveries';

    public static function getPluralModelLabel(): string
    {
        return __('section-engine-audience::offers.deliveries');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('claim.offer.title')->label(__('section-engine-audience::offers.offer'))->searchable(),
            TextColumn::make('type')->badge(),
            TextColumn::make('status')->badge(),
            TextColumn::make('attempt_count'),
            TextColumn::make('last_attempted_at')->dateTime(),
            TextColumn::make('failure_summary')->wrap(),
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Deliveries\Pages\ListDeliveries::route('/')];
    }
}
