<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSentToAmoToTestContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('test_contacts', function (Blueprint $table) {
            $table->boolean('sent_to_amo')->nullable()->default(false)->after('emails');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('test_contacts', function (Blueprint $table) {
            $table->dropColumn('sent_to_amo');
        });
    }
}
