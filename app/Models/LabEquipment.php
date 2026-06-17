<?php 

namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class LabEquipment extends Model
{
    protected $table = 'lab_equipment';
 
    protected $fillable = [
        'lab_id', 'name', 'category',
        'quantity', 'available', 'condition', 'notes',
    ];
}