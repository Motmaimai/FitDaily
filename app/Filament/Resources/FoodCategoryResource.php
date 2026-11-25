<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FoodCategoryResource\Pages\ManageCategories;
use App\Models\FoodCategory;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class FoodCategoryResource extends Resource
{
    protected static ?string $model = FoodCategory::class;

    protected static ?string $pluralModelLabel = 'Danh mục món ăn';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên danh mục')->required()->maxLength(140),
            TextInput::make('slug')->label('Đường dẫn')->required()->maxLength(140)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Danh mục')->searchable(),
            TextColumn::make('slug')->label('Đường dẫn'),
        ])->recordActions([EditAction::make()])->headerActions([CreateAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
