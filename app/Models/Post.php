<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Post extends Model { protected $fillable=['blog_category_id','user_id','title','slug','excerpt','body','image','featured','status','published_at','seo_title','seo_description']; protected function casts(): array { return ['featured'=>'boolean','published_at'=>'datetime']; } public function category(): BelongsTo { return $this->belongsTo(BlogCategory::class,'blog_category_id'); } public function author(): BelongsTo { return $this->belongsTo(User::class,'user_id'); } }
