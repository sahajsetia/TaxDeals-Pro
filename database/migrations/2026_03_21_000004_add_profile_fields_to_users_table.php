<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->foreignId('organization_id')->nullable()->after('avatar')
                ->constrained('organizations')->nullOnDelete();
            $table->string('ssn_last_four')->nullable()->after('organization_id');
            $table->date('date_of_birth')->nullable()->after('ssn_last_four');
            $table->text('address')->nullable()->after('date_of_birth');
            $table->string('city')->nullable()->after('address');
            $table->string('state')->nullable()->after('city');
            $table->string('zip')->nullable()->after('state');
            $table->string('filing_status')->nullable()->after('zip'); // single, married_joint, married_separate, head_of_household, widow
            $table->string('timezone')->default('America/New_York')->after('filing_status');
            $table->timestamp('last_login_at')->nullable()->after('timezone');
            $table->boolean('portal_onboarded')->default(false)->after('last_login_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
            $table->dropColumn([
                'phone', 'avatar', 'organization_id', 'ssn_last_four',
                'date_of_birth', 'address', 'city', 'state', 'zip',
                'filing_status', 'timezone', 'last_login_at', 'portal_onboarded',
                'deleted_at',
            ]);
        });
    }
};
