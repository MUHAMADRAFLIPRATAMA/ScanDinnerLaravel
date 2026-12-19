<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::post('/regisadmin', function (Request $r) {
    abort_unless(auth('api')->check() && auth('api')->user()->role === 'admin', 403);
    $data = $r->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users,email','password'=>'required|string|min:8|confirmed']);
    $user = User::create([...$data, 'password'=>Hash::make($data['password']), 'role'=>'admin', 'cafe_id'=>null]);
    return response()->json(['message'=>'Registrasi admin berhasil','token'=>auth('api')->login($user),'token_type'=>'Bearer','user'=>$user], 201);
});

Route::post('/regisowner', function (Request $r) {
    $data = $r->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users,email','password'=>'required|string|min:8|confirmed']);
    $user = User::create([...$data, 'password'=>Hash::make($data['password']), 'role'=>'owner', 'cafe_id'=>null]);
    return response()->json(['message'=>'Registrasi berhasil','token'=>auth('api')->login($user),'token_type'=>'Bearer','user'=>$user], 201);
});

$jwtLogin = function (Request $r, string $role) {
    $data = $r->validate(['email'=>'required|email','password'=>'required|string']);
    $token = auth('api')->attempt(['email'=>$data['email'],'password'=>$data['password'],'role'=>$role]);
    abort_unless($token, 401, 'Email atau password salah untuk role '.$role.'.');
    return response()->json(['message'=>'Login '.$role.' berhasil','token'=>$token,'token_type'=>'Bearer','expires_in'=>auth('api')->factory()->getTTL()*60,'user'=>auth('api')->user()]);
};

Route::post('/loginadmin', fn (Request $r) => $jwtLogin($r, 'admin'));
Route::post('/loginowner', fn (Request $r) => $jwtLogin($r, 'owner'));

Route::post('/auth/login', function (Request $r) {
    $data = $r->validate(['email'=>'required|email','password'=>'required|string','role'=>'required|in:admin,owner']);
    $token = auth('api')->attempt(['email'=>$data['email'],'password'=>$data['password'],'role'=>$data['role']]);
    abort_unless($token, 401, 'Email, password, atau role salah.');
    return response()->json(['message'=>'Login berhasil','token'=>$token,'token_type'=>'Bearer','expires_in'=>auth('api')->factory()->getTTL()*60,'user'=>auth('api')->user()]);
});

Route::middleware('auth:api')->group(function () {
    Route::get('/auth/me', fn (Request $r) => response()->json($r->user()));
    Route::post('/auth/logout', function () { auth('api')->logout(); return response()->json(['message'=>'Token dicabut']); });
    Route::post('/auth/refresh', fn () => response()->json(['token'=>auth('api')->refresh(),'token_type'=>'Bearer']));
});
