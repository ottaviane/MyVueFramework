<?php
/** File: src/Wiki/Models/Draft.php — Versione componente: 0.1.0 — 2026-12-07.
 * Lettura nativa di myvue_wiki_drafts; scritture protette dai servizi. WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Models;

final class Draft extends WikiModel
{
    protected $table='myvue_wiki_drafts';
    protected function casts(): array { return ['content_json'=>'array','lock_version'=>'integer','mutation_sequence'=>'integer','policy_version'=>'integer','draft_version'=>'integer','base_node_version'=>'integer','references_version'=>'integer','search_index_version'=>'integer','sequence'=>'integer','source_sequence'=>'integer','sort_key'=>'integer','byte_size'=>'integer','progress'=>'integer']; }
}
