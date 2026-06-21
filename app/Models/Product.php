<?php

namespace App\Models;

use App\Enums\NoteType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Translatable\HasTranslations;

#[Fillable(['title', 'slug', 'description', 'oil_price_per_ml', 'is_active', 'tags'])]
class Product extends Model
{
    public const MAX_IMAGES = 5;

    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'oil_price_per_ml' => 'decimal:2',
            'is_active' => 'bool',
            'tags' => 'array',
        ];
    }

    /**
     * @return BelongsToMany<Note, $this>
     */
    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class)->withPivot('type');
    }

    /**
     * @return BelongsToMany<Note, $this>
     */
    public function topNotes(): BelongsToMany
    {
        return $this->notes()->wherePivot('type', NoteType::Top->value);
    }

    /**
     * @return BelongsToMany<Note, $this>
     */
    public function heartNotes(): BelongsToMany
    {
        return $this->notes()->wherePivot('type', NoteType::Heart->value);
    }

    /**
     * @return BelongsToMany<Note, $this>
     */
    public function baseNotes(): BelongsToMany
    {
        return $this->notes()->wherePivot('type', NoteType::Base->value);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * @return HasOne<ProductImage, $this>
     */
    public function defaultImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_default', true);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Waitlist, $this>
     */
    public function waitlists(): HasMany
    {
        return $this->hasMany(Waitlist::class);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @param  array<int, string>  $tags
     * @return Builder<Product>
     */
    public function scopeMatchingTags(Builder $query, array $tags): Builder
    {
        $tags = array_values(array_unique(array_filter(array_map(
            static fn (string $tag): string => mb_strtolower(trim($tag)),
            $tags,
        ))));

        if ($tags === []) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($tags): void {
            foreach ($tags as $tag) {
                $query->orWhereJsonContains('tags', $tag);
            }
        });
    }
}
