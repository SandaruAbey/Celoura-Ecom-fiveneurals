<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'description', 'model', 'model_type', 'model_id'];

    /**
     * Most code writes 'model' (such as 'Category'), but the column is model_type.
     * Before this, 'model' was silently dropped, so the log never said what kind of record changed.
     */
    public function setModelAttribute($value): void
    {
        $this->attributes['model_type'] = $value;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
