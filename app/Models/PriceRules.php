<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class PriceRules extends Authenticatable
{
    use HasFactory;
    protected $fillable = [
        'rule_name',
        'look',
        'panel_type',
        'price',
        'reseller',
        'company_id'

    ];

    protected $table = 'price_rules';


    // De prijsregel van een kerndikte binnen een look (company_id 0 = algemene prijs)
    public static function forLook($panelTypeId, ?string $look, $companyId = 0): ?self
    {
        return static::where('panel_type', $panelTypeId)
            ->where('look', $look ?: 'Old look')
            ->where('company_id', $companyId)
            ->first();
    }

    public function panelType() {
        return $this->hasOne(PanelType::class,'id', 'panel_type');
    }

    public function company() {
        return $this->belongsTo(Company::class, 'id', 'company_id');
    }
}
