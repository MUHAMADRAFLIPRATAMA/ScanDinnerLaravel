<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Route::get('/', function () {
    $cafes = DB::table('cafes')->where('status', '!=', 'stopped')->where('name', 'not like', 'Test Cafe%')->where('name', 'not like', '%Test%')->orderBy('name')->get()->unique('name')->values();
    return view('scandine', compact('cafes'));
});
Route::get('/customer', fn () => redirect('/'))->name('customer.start');
Route::get('/customer/{slug}', function ($slug) { $cafe = DB::table('cafes')->where('slug', $slug)->where('status', '!=', 'stopped')->firstOrFail(); $tables = DB::table('tables')->where('cafe_id', $cafe->id)->where('active', true)->orderBy('number')->get(); return view('customer-entry', compact('cafe','tables')); })->name('customer.cafe');
Route::get('/customer/{slug}/meja/{token}', fn($slug,$token) => redirect('/'.$slug.'/meja/'.$token));
Route::get('/loginadmin', fn () => view('jwt-login-perfect', ['role' => 'admin']));
Route::get('/loginowner', fn () => view('jwt-login-perfect', ['role' => 'owner']));
Route::post('/logout', function (\Illuminate\Http\Request $request) { \Illuminate\Support\Facades\Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/loginowner'); })->name('logout');
Route::get('/login', fn () => redirect('/loginowner'))->name('login');
Route::get('/register', fn () => redirect('/regisowner'))->name('register');
Route::get('/regisadmin', fn () => view('jwt-register-perfect', ['role' => 'admin']));
Route::get('/regisowner', fn () => view('jwt-register-perfect', ['role' => 'owner']));

Route::post('/web-login-token', function (\Illuminate\Http\Request $request) {
    $token = $request->input('token');
    $user = $token ? auth('api')->setToken($token)->user() : null;
    if (!$user || !in_array($user->role, ['admin', 'owner'], true)) {
        return response()->json(['ok' => false, 'redirect' => url('/loginowner')], 200);
    }
    \Illuminate\Support\Facades\Auth::login($user);
    $request->session()->regenerate();
    return response()->json(['ok' => true]);
});

Route::get('/owner', fn () => redirect()->route('dashboard'))->name('owner');
Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
    $user = auth()->user();
    if (!$user || !in_array($user->role, ['admin', 'owner'], true)) return redirect('/loginowner');
    $isAdmin = $user->role === 'admin'; $cafeId = $user->cafe_id;
    $orders = DB::table('orders')->when(!$isAdmin, fn($q) => $q->where('cafe_id',$cafeId))->latest()->get();
    $menus = DB::table('menu_items')->when(!$isAdmin, fn($q) => $q->where('cafe_id',$cafeId))->get();
    $cafes = $isAdmin ? DB::table('cafes')->latest()->get() : collect();
    $tables = $isAdmin ? DB::table('tables')->get() : ($cafeId ? DB::table('tables')->where('cafe_id',$cafeId)->get() : collect());
    return view('dashboard', array_merge(['cafe' => $cafeId ? DB::table('cafes')->find($cafeId) : null, 'user' => $user], compact('orders','menus','cafes','tables')));
})->name('dashboard');
Route::patch('/orders/{id}/status', function(\Illuminate\Http\Request $r, int $id) {
    $user = auth()->user(); $order = DB::table('orders')->find($id); abort_unless($order && ($user->role === 'admin' || $user->cafe_id === $order->cafe_id), 403);
    $r->validate(['status'=>'required|in:baru,diproses,siap,selesai,ditolak']); DB::table('orders')->where('id',$id)->update(['status'=>$r->status,'updated_at'=>now()]); return back()->with('ok','Status pesanan diperbarui.');
})->middleware('auth');
Route::patch('/owner/menu/{id}', function(\Illuminate\Http\Request $r,int $id){$u=auth()->user();$m=DB::table('menu_items')->where('id',$id)->where('cafe_id',$u->cafe_id)->first();abort_unless($m,404);$d=$r->validate(['name'=>'required','price'=>'required|integer|min:0','available'=>'required|boolean','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);$update=['name'=>$d['name'],'price'=>$d['price'],'available'=>$d['available'],'updated_at'=>now()];if($r->hasFile('image')){if($m->image_path)Storage::disk('public')->delete($m->image_path);$update['image_path']=$r->file('image')->store('menu-images','public');}DB::table('menu_items')->where('id',$id)->update($update);return back()->with('ok','Menu diperbarui.');})->middleware('auth');
Route::delete('/owner/menu/{id}',function(int $id){$u=auth()->user();$m=DB::table('menu_items')->where('id',$id)->where('cafe_id',$u->cafe_id)->first();abort_unless($m,404);if($m->image_path)Storage::disk('public')->delete($m->image_path);$n=DB::table('menu_items')->where('id',$id)->delete();return back()->with('ok','Menu dihapus.');})->middleware('auth');
Route::delete('/owner/tables/{id}',function(int $id){$u=auth()->user();$n=DB::table('tables')->where('id',$id)->where('cafe_id',$u->cafe_id)->delete();abort_unless($n,404);return back()->with('ok','QR meja dihapus.');})->middleware('auth');
Route::patch('/admin/cafes/{id}',function(\Illuminate\Http\Request $r,int $id){abort_unless(auth()->user()?->role==='admin',403);$d=$r->validate(['name'=>'required','status'=>'required|in:trial,active,stopped']);$n=DB::table('cafes')->where('id',$id)->update([...$d,'updated_at'=>now()]);abort_unless($n,404);return back()->with('ok','Cafe diperbarui.');})->middleware('auth');
Route::delete('/admin/cafes/{id}',function(int $id){abort_unless(auth()->user()?->role==='admin',403);$n=DB::table('cafes')->where('id',$id)->delete();abort_unless($n,404);return back()->with('ok','Cafe dihapus.');})->middleware('auth');
Route::delete('/orders/{id}',function(int $id){$u=auth()->user();$q=DB::table('orders')->where('id',$id);if($u->role!=='admin')$q->where('cafe_id',$u->cafe_id);abort_unless($q->exists(),404);$q->delete();return back()->with('ok','Pesanan dihapus.');})->middleware('auth');
Route::post('/owner/menu', function(\Illuminate\Http\Request $r) { $u=auth()->user(); abort_unless($u->cafe_id,403); $d=$r->validate(['name'=>'required','price'=>'required|integer|min:0','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']); $path=$r->hasFile('image') ? $r->file('image')->store('menu-images','public') : null; DB::table('menu_items')->insert(['name'=>$d['name'],'price'=>$d['price'],'image_path'=>$path,'cafe_id'=>$u->cafe_id,'available'=>true,'created_at'=>now(),'updated_at'=>now()]); return back()->with('ok','Menu ditambahkan.'); })->middleware('auth');
Route::post('/owner/tables', function(\Illuminate\Http\Request $r) {
    $u=auth()->user(); abort_unless($u && $u->role === 'owner' && $u->cafe_id,403); abort_if(DB::table('tables')->where('cafe_id',$u->cafe_id)->count() >= 40,422,'Batas meja maksimal 40.');
    $last=DB::table('tables')->where('cafe_id',$u->cafe_id)->orderByDesc('id')->value('number');
    $number=(int)$last+1;
    do {$token=Str::random(32);} while(DB::table('tables')->where('token',$token)->exists());
    DB::table('tables')->insert(['cafe_id'=>$u->cafe_id,'number'=>(string)$number,'token'=>$token,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
    return back()->with('ok','QR Meja '.$number.' berhasil dibuat.');
})->middleware('auth');
Route::patch('/owner/tables/{id}', function(\Illuminate\Http\Request $r, int $id) { $u=auth()->user(); abort_unless(DB::table('tables')->where('id',$id)->where('cafe_id',$u->cafe_id)->exists(),403); $r->validate(['active'=>'required|boolean']); DB::table('tables')->where('id',$id)->update(['active'=>$r->boolean('active')]); return back()->with('ok','Meja diperbarui.'); })->middleware('auth');
Route::get('/{slug}/meja/{token}', function($slug,$token){$c=DB::table('cafes')->where('slug',$slug)->first();$t=$c?DB::table('tables')->where('cafe_id',$c->id)->where('token',$token)->where('active',1)->first():null;abort_unless($c&&$t,404);$menu=DB::table('menu_items')->where('cafe_id',$c->id)->where('available',1)->get();return view('customer',compact('c','t','menu'));})->where(['slug'=>'[a-z0-9-]+','token'=>'[A-Za-z0-9]+']);
Route::post('/admin/cafes',function(\Illuminate\Http\Request $r){abort_unless(auth()->check() && auth()->user()->role === 'admin',403);$d=$r->validate(['name'=>'required|string|max:120','table_count'=>'required|integer|min:1|max:40']);$slug=Str::slug($d['name']).'-'.Str::lower(Str::random(5));$id=DB::transaction(function()use($d,$slug){do{$restaurantCode='REST-'.strtoupper(Str::random(12));}while(DB::table('cafes')->where('qr_code',$restaurantCode)->exists());$id=DB::table('cafes')->insertGetId(['name'=>$d['name'],'slug'=>$slug,'qr_code'=>$restaurantCode,'status'=>'trial','created_at'=>now(),'updated_at'=>now()]);$now=now();$rows=[];for($n=1;$n<=$d['table_count'];$n++){do{$tableToken=Str::random(32);}while(DB::table('tables')->where('token',$tableToken)->exists());$rows[]=['cafe_id'=>$id,'number'=>(string)$n,'token'=>$tableToken,'created_at'=>$now,'updated_at'=>$now];}DB::table('tables')->insert($rows);return $id;});return back()->with('ok','Cafe dibuat dengan '.$d['table_count'].' QR meja otomatis.');})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Auth web routes removed. Authentication uses JWT API routes only.
