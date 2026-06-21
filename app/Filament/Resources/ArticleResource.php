<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleResource\Pages;
use App\Filament\Support\MediaFields;
use App\Filament\Support\TranslatableFields;
use App\Models\Article;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    public static function getModelLabel(): string
    {
        return __('Article');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Articles');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Article content'))
                    ->schema([
                        TranslatableFields::tabs([
                            [
                                'name' => 'title',
                                'label' => __('Title'),
                                'required' => true,
                                'maxLength' => 255,
                            ],
                            [
                                'name' => 'content',
                                'label' => __('Content'),
                                'type' => 'textarea',
                                'required' => true,
                            ],
                        ]),
                    ])
                    ->columns(1),
                Section::make(__('Presentation'))
                    ->schema([
                        MediaFields::coverUpload('image')
                            ->label(__('Cover image'))
                            ->directory('articles')
                            ->maxSize(4096)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label(__('Published'))
                            ->default(true),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MediaFields::imageColumn('image')
                    ->label(__('Cover')),
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->formatStateUsing(fn (Article $record): ?string => TranslatableFields::translation($record, 'title'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableFields::applyJsonSearch($query, 'title', $search))
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label(__('Published'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('Created'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('is_published')
                    ->label(__('Published')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
