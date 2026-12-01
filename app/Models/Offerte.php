<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasRietkleurLabel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class Offerte extends Authenticatable
{
    use HasRietkleurLabel;
   use HasFactory;

   protected $fillable = ['offerte_id', 'marge', 'discount', 'lang', 'rietkleur','requested_delivery_date', 'comment', 'status', 'toepassing', 'merk_paneel','kerndikte', 'project_naam', 'is_order', 'klantnaam', 'referentie','aflever_straat', 'aflever_postcode', 'aflever_plaats', 'aflever_land', 'intaker', 'user_id', 'status'];

   protected $table = 'offerte';
   public function offerteLines() {
       return $this->hasMany(OfferteLines::class);
   }

   public function user() {
       return $this->belongsTo(User::class);
   }

    public function surcharges()
    {
        return $this->hasMany(\App\Models\OfferteSurcharge::class, 'offerte_id');
    }

}
