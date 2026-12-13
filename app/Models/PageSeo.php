<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PageSeo extends Model
{
    protected $table = 'page_seo';

    protected $fillable = ['page_key', 'title', 'description', 'og_image', 'canonical_url', 'robots'];
}
