<?php
/** File: src/Wiki/Models/Publication.php — Versione componente: 0.1.0 — 2026-12-07.
 * Lettura nativa di myvue_wiki_publications; scritture protette dai servizi. WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Models;

final class Publication extends WikiModel
{
    protected $table='myvue_wiki_publications';
    protected function casts(): array { return ['manifest_json'=>'array','lock_version'=>'integer','mutation_sequence'=>'integer','policy_version'=>'integer','draft_version'=>'integer','base_node_version'=>'integer','references_version'=>'integer','search_index_version'=>'integer','sequence'=>'integer','source_sequence'=>'integer','sort_key'=>'integer','byte_size'=>'integer','progress'=>'integer']; }
}
