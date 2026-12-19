<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
Route::get('/', fn()=>view('scandine'));
Route::get('/{slug}/meja/{token}', function($slug,$token){$c=DB::table('cafes')->where('slug',$slug)->first();$t=$c?DB::table('tables')->where('cafe_id',$c->id)->where('token',$token)->where('active',1)->first():null;abort_unless($c&&$t,404);$menu=DB::table('menu_items')->where('cafe_id',$c->id)->where('available',1)->get();return view('customer',compact('c','t','menu'));})->where(['slug'=>'[a-z0-9-]+','token'=>'[A-Za-z0-9]+']);
Route::post('/admin/cafes',function(Request $r){$d=$r->validate(['name'=>'required|string|max:120']);$slug=Str::slug($d['name']).'-'.Str::lower(Str::random(5));$id=DB::table('cafes')->insertGetId(['name'=>$d['name'],'slug'=>$slug,'status'=>'trial','created_at'=>now(),'updated_at'=>now()]);DB::table('tables')->insert(['cafe_id'=>$id,'number'=>'7','token'=>Str::random(32),'created_at'=>now(),'updated_at'=>now()]);return back()->with('ok','Kafe dibuat dan QR meja otomatis tersedia.');});
