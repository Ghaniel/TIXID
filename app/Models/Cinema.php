<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cinema extends Model
{
    //mendaftarkan softdeletes
    use SoftDeletes;

    // mendaftarkan detail data (column) agar data tersebut bisa di isi
    protected $fillable = ['name', 'location'];

    // mendefinisikan relasi , karena ke schedule nya many jadi jamak (s)
    public function schedules()
    {
        // hasmany() : one to many
        // hasone() : one to one
        return $this->hasMany(Schedule::class);
    }
}
