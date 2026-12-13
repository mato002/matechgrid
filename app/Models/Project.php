<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Project extends Model { protected $fillable = ['title','slug','category','client_name','description','problem','solution','image','technologies','url','featured','published','seo_title','seo_description']; protected function casts(): array { return ['technologies'=>'array','featured'=>'boolean','published'=>'boolean']; } public function images() { return $this->hasMany(ProjectImage::class)->orderBy('sort_order'); } }
