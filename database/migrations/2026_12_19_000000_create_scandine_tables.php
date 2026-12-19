<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('cafes', function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->string('status')->default('trial');$t->timestamps();});
  Schema::create('users', function(Blueprint $t){$t->id();$t->foreignId('cafe_id')->nullable()->constrained()->nullOnDelete();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('role')->default('owner');$t->timestamps();});
  Schema::create('tables', function(Blueprint $t){$t->id();$t->foreignId('cafe_id')->constrained()->cascadeOnDelete();$t->string('number');$t->string('token')->unique();$t->boolean('active')->default(true);$t->timestamps();$t->unique(['cafe_id','number']);});
  Schema::create('categories', function(Blueprint $t){$t->id();$t->foreignId('cafe_id')->constrained()->cascadeOnDelete();$t->string('name');$t->timestamps();});
  Schema::create('menu_items', function(Blueprint $t){$t->id();$t->foreignId('cafe_id')->constrained()->cascadeOnDelete();$t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();$t->string('name');$t->text('description')->nullable();$t->unsignedInteger('price');$t->boolean('available')->default(true);$t->timestamps();});
  Schema::create('orders', function(Blueprint $t){$t->id();$t->foreignId('cafe_id')->constrained()->cascadeOnDelete();$t->foreignId('table_id')->constrained()->cascadeOnDelete();$t->string('code')->unique();$t->string('payment_method');$t->string('payment_status')->default('pending');$t->string('status')->default('baru');$t->unsignedInteger('total');$t->string('idempotency_key')->unique();$t->json('items');$t->text('reject_reason')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('orders');Schema::dropIfExists('menu_items');Schema::dropIfExists('categories');Schema::dropIfExists('tables');Schema::dropIfExists('users');Schema::dropIfExists('cafes');}
};
