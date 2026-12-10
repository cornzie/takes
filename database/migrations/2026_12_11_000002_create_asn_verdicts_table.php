<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One verdict per network (ASN): is it a hosting/datacenter network or
        // one where real people browse from? Decided once, then reused.
        Schema::create('asn_verdicts', function (Blueprint $table) {
            $table->string('asn', 16)->primary();
            $table->string('as_name')->nullable();
            $table->string('as_domain')->nullable();
            $table->string('verdict', 16); // hosting | residential | unclear
            $table->string('source', 16);  // list | ai | manual
            $table->string('reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('user_agent', 512)->nullable();
            $table->string('asn', 16)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['asn']);
            $table->dropColumn(['user_agent', 'asn']);
        });

        Schema::dropIfExists('asn_verdicts');
    }
};
