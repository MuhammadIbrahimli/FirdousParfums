<?php

namespace App\Models;

use App\Enums\NoteType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'slug'])]
class Note extends Model
{
    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['name'];

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('type');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function topProducts(): BelongsToMany
    {
        return $this->products()->wherePivot('type', NoteType::Top->value);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function heartProducts(): BelongsToMany
    {
        return $this->products()->wherePivot('type', NoteType::Heart->value);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function baseProducts(): BelongsToMany
    {
        return $this->products()->wherePivot('type', NoteType::Base->value);
    }
}
