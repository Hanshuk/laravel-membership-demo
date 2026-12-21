<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Invoice extends Model {
    protected $fillable = ['membership_id','number','amount_cents','currency','status','due_at','paid_at'];
    protected function casts(): array {
        return ['amount_cents'=>'integer','due_at'=>'datetime','paid_at'=>'datetime'];
    }
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function markPaid(): void {
        if ($this->status === 'paid') return;
        $this->update(['status'=>'paid','paid_at'=>now()]);
    }
}
