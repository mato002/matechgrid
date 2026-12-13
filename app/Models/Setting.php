<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
class Setting extends Model { protected $fillable = ['key','value']; protected static function booted(): void { static::saved(fn($setting)=>Cache::forget('site-setting:'.$setting->key)); static::deleted(fn($setting)=>Cache::forget('site-setting:'.$setting->key)); } public static function get(string $key, ?string $default = null): ?string { $value=Cache::rememberForever('site-setting:'.$key,fn()=>static::where('key',$key)->value('value') ?? '__EMPTY_SITE_SETTING__'); return $value==='__EMPTY_SITE_SETTING__' ? $default : $value; } }
