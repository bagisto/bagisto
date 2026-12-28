<?php

namespace Webkul\Category\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Contracts\CategoryTranslation as CategoryTranslationContract;
use Webkul\Category\Database\Factories\CategoryTranslationFactory;

class CategoryTranslation extends Model implements CategoryTranslationContract
{
    use HasFactory;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'slug',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'logo_alt',
        'banner_alt',
        'locale_id',
    ];

    /**
     * Get the url of the banner of this locale.
     *
     * @return string|null
     */
    public function getBannerUrlAttribute()
    {
        if (! $this->banner_path) {
            return null;
        }

        return Storage::url($this->banner_path);
    }

    /**
     * Get the banner file name, without the directory and the extension.
     *
     * @return string
     */
    public function getBannerFileNameAttribute()
    {
        return pathinfo((string) $this->banner_path, PATHINFO_FILENAME);
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): Factory
    {
        return CategoryTranslationFactory::new();
    }
}
