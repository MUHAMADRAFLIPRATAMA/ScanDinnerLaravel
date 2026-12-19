<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

Route::get('/', fn () => view('scandine', ['cafes' => DB::table('cafes')->where('status', '!=', 'stopped')->orderBy('name')->get()]));
Route::get('/customer', fn () => redirect('/'))->name('customer.start');
Route::get('/customer/{slug}', function ($slug) { $cafe = DB::table('cafes')->where('slug', $slug)->where('status', '!=', 'stopped')->firstOrFail(); $tables = DB::table('tables')->where('cafe_id', $cafe->id)->where('active', true)->orderBy('number')->get(); return view('customer-entry', compact('cafe','tables')); })->name('customer.cafe');
Route::get('/customer/{slug}/meja/{token}', fn($slug,$token) => redirect('/'.$slug.'/meja/'.$token));

$jwtLogin = function (\Illuminate\Http\Request $r, string $role) {
    $data = $r->validate(['email'=>'required|email','password'=>'required|string']);
    $token = auth('api')->attempt(['email'=>$data['email'],'password'=>$data['password'],'role'=>$role]);
    abort_unless($token, 401, 'Email atau password salah.');
    return response()->json(['message'=>'Login '.$role.' berhasil','token'=>$token,'token_type'=>'Bearer','expires_in'=>auth('api')->factory()->getTTL()*60,'user'=>auth('api')->user()]);
};
Route::post('/loginadmin', fn (\Illuminate\Http\Request $r) => $jwtLogin($r, 'admin'));
Route::post('/loginowner', fn (\Illuminate\Http\Request $r) => $jwtLogin($r, 'owner'));

$jwtRegister = function (\Illuminate\Http\Request $r, string $role) {
    if ($role === 'admin') abort_unless(auth('api')->check() && auth('api')->user()->role === 'admin', 403);
    $data = $r->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users,email','password'=>'required|string|min:8|confirmed']);
    $user = \App\Models\User::create([...$data, 'password'=>\Illuminate\Support\Facades\Hash::make($data['password']), 'role'=>$role, 'cafe_id'=>null]);
    return response()->json(['message'=>'Registrasi '.$role.' berhasil','token'=>auth('api')->login($user),'token_type'=>'Bearer','user'=>$user], 201);
};
Route::post('/regisadmin', fn (\Illuminate\Http\Request $r) => $jwtRegister($r, 'admin'));
Route::post('/regisowner', fn (\Illuminate\Http\Request $r) => $jwtRegister($r, 'owner'));
Route::get('/dashboard', function () {
    abort_unless(in_array(auth()->user()->role, ['admin', 'owner'], true), 403);
    $isAdmin = auth()->user()->role === 'admin'; $cafeId = auth()->user()->cafe_id;
    $orders = DB::table('orders')->when(!$isAdmin, fn($q) => $q->where('cafe_id',$cafeId))->latest()->get();
    $menus = DB::table('menu_items')->when(!$isAdmin, fn($q) => $q->where('cafe_id',$cafeId))->get();
    $cafes = $isAdmin ? DB::table('cafes')->latest()->get() : collect();
    $tables = $cafeId ? DB::table('tables')->where('cafe_id',$cafeId)->get() : collect();
    return view('dashboard', array_merge(['cafe' => $cafeId ? DB::table('cafes')->find($cafeId) : null], compact('orders','menus','cafes','tables')));
})->middleware(['auth'])->name('dashboard');
Route::patch('/orders/{id}/status', function(\Illuminate\Http\Request $r, int $id) {
    $user = auth()->user(); $order = DB::table('orders')->find($id); abort_unless($order && ($user->role === 'admin' || $user->cafe_id === $order->cafe_id), 403);
    $r->validate(['status'=>'required|in:baru,diproses,siap,selesai,ditolak']); DB::table('orders')->where('id',$id)->update(['status'=>$r->status,'updated_at'=>now()]); return back()->with('ok','Status pesanan diperbarui.');
})->middleware('auth');
Route::post('/owner/menu', function(\Illuminate\Http\Request $r) { $u=auth()->user(); abort_unless($u->cafe_id,403); $d=$r->validate(['name'=>'required','price'=>'required|integer|min:0']); DB::table('menu_items')->insert([...$d,'cafe_id'=>$u->cafe_id,'available'=>true,'created_at'=>now(),'updated_at'=>now()]); return back()->with('ok','Menu ditambahkan.'); })->middleware('auth');
Route::patch('/owner/tables/{id}', function(\Illuminate\Http\Request $r, int $id) { $u=auth()->user(); abort_unless(DB::table('tables')->where('id',$id)->where('cafe_id',$u->cafe_id)->exists(),403); $r->validate(['active'=>'required|boolean']); DB::table('tables')->where('id',$id)->update(['active'=>$r->boolean('active')]); return back()->with('ok','Meja diperbarui.'); })->middleware('auth');
Route::get('/{slug}/meja/{token}', function($slug,$token){$c=DB::table('cafes')->where('slug',$slug)->first();$t=$c?DB::table('tables')->where('cafe_id',$c->id)->where('token',$token)->where('active',1)->first():null;abort_unless($c&&$t,404);$menu=DB::table('menu_items')->where('cafe_id',$c->id)->where('available',1)->get();return view('customer',compact('c','t','menu'));})->where(['slug'=>'[a-z0-9-]+','token'=>'[A-Za-z0-9]+']);
Route::post('/admin/cafes',function(\Illuminate\Http\Request $r){abort_unless(auth()->check() && auth()->user()->role === 'admin',403);$d=$r->validate(['name'=>'required|string|max:120','table_count'=>'required|integer|min:1|max:40']);$slug=Str::slug($d['name']).'-'.Str::lower(Str::random(5));$id=DB::transaction(function()use($d,$slug){$id=DB::table('cafes')->insertGetId(['name'=>$d['name'],'slug'=>$slug,'status'=>'trial','created_at'=>now(),'updated_at'=>now()]);$now=now();$rows=[];for($n=1;$n<=$d['table_count'];$n++)$rows[]=['cafe_id'=>$id,'number'=>(string)$n,'token'=>Str::random(32),'created_at'=>$now,'updated_at'=>$now];DB::table('tables')->insert($rows);return $id;});return back()->with('ok','Cafe dibuat dengan '.$d['table_count'].' QR meja otomatis.');})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
