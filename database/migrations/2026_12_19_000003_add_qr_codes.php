<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
return new class extends Migration {
 public function up(): void {
  Schema::table('cafes', function(Blueprint $t){$t->string('qr_code', 40)->nullable()->unique()->after('slug');});
  DB::table('cafes')->orderBy('id')->get()->each(function($c){
   do {$code='REST-'.strtoupper(Str::random(12));} while(DB::table('cafes')->where('qr_code',$code)->exists());
   DB::table('cafes')->where('id',$c->id)->update(['qr_code'=>$code]);
  });
 }
 public function down(): void {Schema::table('cafes', function(Blueprint $t){$t->dropUnique(['qr_code']);$t->dropColumn('qr_code');});}
};
