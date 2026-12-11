<?php
/** File: src/Wiki/Models/Operation.php — Versione componente: 0.1.0 — 2026-12-07.
 * Lettura nativa di myvue_wiki_operations; scritture protette dai servizi. WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Models;

final class Operation extends WikiModel
{
    protected $table='myvue_wiki_operations';
    protected function casts(): array { return ['checkpoint_json'=>'array','result_json'=>'array','lock_version'=>'integer','mutation_sequence'=>'integer','policy_version'=>'integer','draft_version'=>'integer','base_node_version'=>'integer','references_version'=>'integer','search_index_version'=>'integer','sequence'=>'integer','source_sequence'=>'integer','sort_key'=>'integer','byte_size'=>'integer','progress'=>'integer']; }
}
