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

    public function readable(): bool
    {
        if (! $this->path || ! self::storageConfigured()) {
            return false;
        }

        try {
            $stream = \Illuminate\Support\Facades\Storage::readStream($this->path);
            if (! is_resource($stream)) {
                return false;
            }
            try {
                return strlen((string) fread($stream, 1)) === 1;
            } finally {
                fclose($stream);
            }
        } catch (\Throwable $error) {
            report($error);

            return false;
        }
    }

    public function documentable() { return $this->morphTo(); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
