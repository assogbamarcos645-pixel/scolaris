<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('classes')) {
            Schema::table('classes', function (Blueprint $table): void {
                if (! Schema::hasColumn('classes', 'edt_verrouille')) {
                    $table->boolean('edt_verrouille')->default(false)->after('est_classe_examen');
                }
                if (! Schema::hasColumn('classes', 'edt_verrouille_le')) {
                    $table->timestamp('edt_verrouille_le')->nullable()->after('edt_verrouille');
                }
            });
        }

        if (Schema::hasTable('creneaux_emploi_du_temps')) {
            Schema::table('creneaux_emploi_du_temps', function (Blueprint $table): void {
                if (! Schema::hasColumn('creneaux_emploi_du_temps', 'type_seance')) {
                    $table->string('type_seance', 20)->default('regulier')->after('salle');
                }
                if (! Schema::hasColumn('creneaux_emploi_du_temps', 'date_specifique')) {
                    $table->date('date_specifique')->nullable()->after('type_seance');
                }
                if (! Schema::hasColumn('creneaux_emploi_du_temps', 'motif')) {
                    $table->string('motif', 200)->nullable()->after('date_specifique');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('creneaux_emploi_du_temps')) {
            Schema::table('creneaux_emploi_du_temps', function (Blueprint $table): void {
                $cols = array_filter(
                    ['type_seance', 'date_specifique', 'motif'],
                    fn (string $c) => Schema::hasColumn('creneaux_emploi_du_temps', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('classes')) {
            Schema::table('classes', function (Blueprint $table): void {
                $cols = array_filter(
                    ['edt_verrouille', 'edt_verrouille_le'],
                    fn (string $c) => Schema::hasColumn('classes', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
