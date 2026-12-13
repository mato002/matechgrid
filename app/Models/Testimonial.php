<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Testimonial extends Model { protected $fillable=['name','role','company','quote','image','approved','published']; protected function casts(): array { return ['approved'=>'boolean','published'=>'boolean']; } }
