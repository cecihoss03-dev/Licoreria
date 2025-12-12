<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Kardex extends Model
{
    protected $table = 'kardex';
    protected $fillable = ['producto_id', 'fecha', 'tipo', 'cantidad', 'costo_unitario', 'saldo_cantidad', 'saldo_valor', 'referencia_id', 'referencia_tipo'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}