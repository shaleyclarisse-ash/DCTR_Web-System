<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['instructors' => ['first_name','middle_name','last_name','accreditation_no','accreditation_expires_on'],
            'vehicles' => ['registration_expires_on','insurance_expires_on']] as $table => $fields) {
            foreach ($fields as $field) {
                if (! Schema::hasColumn($table, $field)) {
                    Schema::table($table, function (Blueprint $t) use ($field) {
                        if (str_ends_with($field, '_on')) {
                            $t->date($field)->nullable();
                        } else {
                            $t->string($field)->nullable();
                        }
                    });
                }
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the coordinated backup to roll back recorded names and credentials.');
    }
};
