<?php
/** File: database/migrations/2026_12_08_000007_create_myvue_pdf_profiles.php — 0.1.0 — 2026-12-08.
 * Tre tabelle opzionali PDF, nessun FK verso HOST; pubblicazione/esecuzione esplicite. PDF_API.md.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        $s=Schema::connection(config('myvue-pdf.profiles.connection'));
        $s->create('myvue_pdf_profiles',function(Blueprint $t){$t->uuid('uuid')->primary();$t->string('owner_type',64);$t->string('owner_key',191);$t->string('name',160);$t->text('description')->nullable();$t->string('base_profile_id',40);$t->unsignedInteger('version')->default(1);$t->uuid('current_revision_uuid')->nullable();$t->timestamps();$t->softDeletes();$t->index(['owner_type','owner_key']);});
        $s->create('myvue_pdf_profile_revisions',function(Blueprint $t){$t->uuid('uuid')->primary();$t->uuid('profile_uuid');$t->unsignedInteger('sequence');$t->json('payload_json');$t->string('sha256',64);$t->string('actor_type',64);$t->string('actor_key',191);$t->timestamp('created_at');$t->unique(['profile_uuid','sequence']);$t->foreign('profile_uuid')->references('uuid')->on('myvue_pdf_profiles')->restrictOnDelete();});
        $s->create('myvue_pdf_profile_grants',function(Blueprint $t){$t->uuid('uuid')->primary();$t->uuid('profile_uuid');$t->string('subject_type',64);$t->string('subject_key',191);$t->string('permission',8);$t->string('digest',64)->unique();$t->timestamp('created_at');$t->foreign('profile_uuid')->references('uuid')->on('myvue_pdf_profiles')->restrictOnDelete();});
    }
    public function down(): void {$s=Schema::connection(config('myvue-pdf.profiles.connection'));foreach(['grants','revisions','profiles'] as $name)$s->dropIfExists('myvue_pdf_'.$name);}
};
