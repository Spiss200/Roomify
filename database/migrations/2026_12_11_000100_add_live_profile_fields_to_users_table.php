<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'phone'))       $t->string('phone', 32)->nullable();
            if (!Schema::hasColumn('users', 'city'))        $t->string('city', 80)->nullable();
            if (!Schema::hasColumn('users', 'bio'))         $t->string('bio', 300)->nullable();
            if (!Schema::hasColumn('users', 'avatar_path')) $t->string('avatar_path', 255)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            foreach (['phone','city','bio','avatar_path'] as $c) {
                if (Schema::hasColumn('users', $c)) $t->dropColumn($c);
            }
        });
    }
};
