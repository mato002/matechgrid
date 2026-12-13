<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Industry extends Model { protected $fillable=['name','slug','description','challenges','solutions','seo_title','seo_description','published']; protected function casts(): array { return ['published'=>'boolean']; } }
