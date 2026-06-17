<?php 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
 
class LabOffering extends Model
{
    use SoftDeletes;
 
    protected $table = 'lab_services'; // tabel tetap lab_services
 
    protected $fillable = [
        'lab_id', 'name', 'description',
        'price', 'duration_minutes', 'is_active',
    ];
 
    protected $casts = [
        'is_active'        => 'boolean',
        'price'            => 'integer',
        'duration_minutes' => 'integer',
    ];
 
    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }
}