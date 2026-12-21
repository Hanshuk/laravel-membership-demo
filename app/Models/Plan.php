<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Plan extends Model {
    protected $fillable = ['name','slug','price_cents','currency','interval','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean','price_cents'=>'integer']; }
    public function memberships(): HasMany { return $this->hasMany(Membership::class); }
    public function scopeActive($query) { return $query->where('is_active', true); }
}
