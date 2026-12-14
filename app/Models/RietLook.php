<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RietLook extends Model
{
    protected $table = 'riet_looks';

    protected $fillable = ['name', 'image'];

    // Weergavenaam; de opgeslagen waarde van Gemêleerd blijft 'Gemêleerd'
    public function getLabelAttribute(): string
    {
        return $this->name === 'Gemêleerd' ? __('messages.Gemêleerde look') : $this->name;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public static function imageUrlFor(?string $name): ?string
    {
        return $name ? static::where('name', $name)->first()?->image_url : null;
    }

    public function priceRules()
    {
        return $this->hasMany(PriceRules::class, 'look', 'name');
    }
}
