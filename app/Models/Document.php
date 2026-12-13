<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $guarded = [];

    public static function storageConfigured(): bool
    {
        if (config('filesystems.default') !== 's3') {
            return true;
        }

        foreach (['bucket', 'region', 'key', 'secret'] as $setting) {
            if (blank(config("filesystems.disks.s3.$setting"))) {
                return false;
            }
        }

        return true;
    }

    public function documentable() { return $this->morphTo(); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
