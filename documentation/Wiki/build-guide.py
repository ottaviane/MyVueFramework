#!/usr/bin/env python3
# File: documentation/Wiki/build-guide.py — Versione componente: 0.5.0 — 2026-12-08.
# Fonte editoriale documentation/Wiki/manual, proiezioni Markdown e guida gerarchica.
# Fonte API unica, riferimenti verificati e identità stabili; nessun codice documentale eseguito.
from pathlib import Path
from urllib.parse import unquote
import hashlib,json,re,uuid,argparse,collections
from datetime import date
parser=argparse.ArgumentParser(description='Genera manuale ufficiale, proiezioni Markdown e capitoli dai manoscritti Wiki.')
parser.add_argument('--updated',default=date.today().isoformat());updated=date.fromisoformat(parser.parse_args().updated).isoformat()
root=Path(__file__).resolve().parents[2];out=root/'documentation/Wiki/guide.json';directory=out.parent
editorial=json.loads((directory/'editorial.json').read_text());contracts=json.loads((directory/'contracts.json').read_text())['components']
manuscripts=directory/'manual'
ns=uuid.UUID('bd89ad54-0b2f-4d54-8baa-c2cd5131ef1c')
def uid(key):return str(uuid.uuid5(ns,key))
def slug(text):return re.sub(r'[^\w\- ]','',text.replace('`','').lower()).strip().replace(' ','-')
paths=sorted(manuscripts.glob('*.md'))
for source in paths:
 projection=source.read_text()
 projection=re.sub(r'(?<=\()\.\./\.\./\.\./','',projection)
 (root/source.name).write_text('<!-- Generato da documentation/Wiki/manual/'+source.name+'; modificare la fonte, poi build-guide.py. -->\n'+projection)
identity_path=directory/'navigation-map.json';identity=json.loads(identity_path.read_text()) if identity_path.exists() else {}
# Migrazione dei vecchi offset editoriali: conserva ID/segni di lettura quando il titolo è riconoscibile.
if not identity and out.exists():
 old=json.loads(out.read_text());old_nodes=old['nodes']
 for p in paths:
  counts=collections.Counter();parent=uid('join:'+p.name)
  for pos in old['positions']:
   if pos['parent_uuid']!=parent:continue
   anchor=slug(old_nodes[pos['node_uuid']]['title']);count=counts[anchor];counts[anchor]+=1
   identity[p.name+'#'+anchor+('-'+str(count) if count else '')]=pos['uuid']
def source_sections(p):
 sections=[];preamble=[];title=p.stem;heading=None;lines=[];counts=collections.Counter();fence=False
 def flush():
  nonlocal lines,preamble
  if heading is None:preamble.extend(lines)
  if heading is not None:sections.append({**heading,'lines':lines})
  lines=[]
 for line in p.read_text().splitlines():
  if line.startswith('```'):fence=not fence
  m=None if fence else re.match(r'^(#{1,6}) (.+)',line)
  if m:
   if len(m[1])==1:title=m[2];continue
   flush();a=slug(m[2]);n=counts[a];counts[a]+=1;a+=('-'+str(n) if n else '')
   key=p.name+'#'+a;join=identity.setdefault(key,uid('join:'+key))
   heading={'title':m[2],'level':len(m[1]),'anchor':a,'join':join,'key':key}
  else:lines.append(line)
 flush();return title,sections,preamble
sections={};titles={};preambles={};targets={}
for p in paths:
 title,items,preamble=source_sections(p);preambles[p.name]=preamble;targets[p.name+"#"+slug(title)]=uid("join:"+p.name);titles[p.name]=title;sections[p.name]=items;targets[p.name]=uid('join:'+p.name)
 for section in items:targets[section['key']]=section['join']
nodes={};positions=[];sources=[];broken=[]
def local_target(source,target):
 path,_,anchor=unquote(target).partition('#');name=Path(path).name if path else source
 return targets.get(name+('#'+anchor if anchor else ''))
def inline(text,source):
 result=[];start=0
 pattern=re.compile(r'(`[^`]+`|\*\*[^*]+\*\*|~~[^~]+~~|(?<!\*)\*[^*\n]+\*(?!\*)|\[[^\]]+\]\([^)]+\))')
 for m in pattern.finditer(text):
  if m.start()>start:result.append({'type':'text','text':text[start:m.start()]})
  token=m[0];marks=[]
  if token.startswith('`'):token=token[1:-1];marks=[{'type':'code'}]
  elif token.startswith('**') or token.startswith('~~'):
   mark='bold' if token.startswith('**') else 'strike'
   for child in inline(token[2:-2],source):child.setdefault('marks',[]).append({'type':mark});result.append(child)
   start=m.end();continue
  elif token.startswith('*'):token=token[1:-1];marks=[{'type':'italic'}]
  else:
   link=re.match(r'\[([^\]]+)\]\(([^)]+)\)',token);token=link[1];url=link[2]
   label_code=token.startswith('`') and token.endswith('`')
   if label_code:token=token[1:-1]
   if re.match(r'^(https?://|mailto:)',url):marks=[{'type':'link','attrs':{'href':url}}]
   elif join:=local_target(source,url):marks=[{'type':'link','attrs':{'href':'#mywiki-join-'+join}}]
   else:
    file=(root/url.split('#')[0]).resolve()
    if url.startswith('../../../'):file=(root/url[9:].split('#')[0]).resolve()
    if url.split('#')[0] and file.is_relative_to(root) and file.is_file():
     token+=' — sorgente: '+url;marks=[{'type':'code'}]
     if url.lower().split('#')[0].endswith('.md'):broken.append({'source':source,'target':url,'reason':'documento-sorgente-fuori-bundle'})
    else:broken.append({'source':source,'target':url});token+=' (riferimento da verificare)'
   if label_code and not any(mark['type']=='code' for mark in marks):marks.append({'type':'code'})
  if token:result.append({'type':'text','text':token,**({'marks':marks} if marks else {})})
  start=m.end()
 if start<len(text):result.append({'type':'text','text':text[start:]})
 return result
registry=json.loads((directory/'examples.json').read_text())['examples']
def blocks(lines,source):
 result=[];i=0
 while i<len(lines):
  line=lines[i]
  example=re.fullmatch(r'<!-- mywiki-example: ([a-z0-9.\-]+) -->',line.strip())
  if example:
   if example[1] not in registry:raise ValueError('Esempio non registrato: '+example[1])
   result.append({'type':'myWikiExample','attrs':{'example_key':example[1],'contract_version':'1.0.0','props':{}}});i+=1;continue
  if line.startswith('```'):
   lang=line[3:].strip().lower();lang=lang if lang in ['text','php','javascript','typescript','json','html','css','sql','bash'] else 'text';code=[];i+=1
   while i<len(lines) and not lines[i].startswith('```'):code.append(lines[i]);i+=1
   result.append({'type':'codeBlock','attrs':{'language':lang},'content':[{'type':'text','text':'\n'.join(code)}]} if code else {'type':'paragraph'});i+=1;continue
  if line.startswith('|') and i+1<len(lines) and re.match(r'^\|[\s:|\-]+\|?$',lines[i+1]):
   rows=[];j=i
   while j<len(lines) and lines[j].startswith('|'):
    if j!=i+1:
     cells=re.split(r'(?<!\\)\|(?=(?:[^`]*`[^`]*`)*[^`]*$)',lines[j].strip().strip('|'))
     rows.append({'type':'tableRow','content':[{'type':'tableHeader' if j==i else 'tableCell','attrs':{'colspan':1,'rowspan':1,'colwidth':None},'content':[{'type':'paragraph',**({'content':inline(c.strip().replace('\\|','|'),source)} if c.strip() else {})}]} for c in cells]})
    j+=1
   if rows:result.append({'type':'table','content':rows})
   i=j;continue
  item_pattern=r'^(\s*)([-*]|\d+[.)])\s+(.+)'
  if re.match(item_pattern,line):
   stack=[]
   while i<len(lines) and (item:=re.match(item_pattern,lines[i])):
    indent=len(item[1]);ordered=item[2][0].isdigit();kind='orderedList' if ordered else 'bulletList'
    while stack and (indent<stack[-1][0] or indent==stack[-1][0] and kind!=stack[-1][1]['type']):stack.pop()
    if not stack or indent>stack[-1][0]:
     node={'type':kind,'content':[]}
     if ordered:node['attrs']={'start':int(re.match(r'\d+',item[2])[0])}
     if stack and stack[-1][1]['content']:stack[-1][1]['content'][-1]['content'].append(node)
     else:result.append(node)
     stack.append((indent,node))
    stack[-1][1]['content'].append({'type':'listItem','content':[{'type':'paragraph','content':inline(item[3],source)}]});i+=1
   continue
  if line.strip():
   text=[line.strip()];i+=1
   while i<len(lines) and lines[i].strip() and not re.match(r'^(```|\||\s*(?:[-*]|\d+[.)]) |<!-- mywiki-example:)',lines[i]):text.append(lines[i].strip());i+=1
   result.append({'type':'paragraph','content':inline(' '.join(text),source)});continue
  i+=1
 return result
def paragraph(text):return {'type':'paragraph','content':[{'type':'text','text':text}]}
def link_block(title,join):return {'type':'paragraph','content':[{'type':'text','text':title,'marks':[{'type':'link','attrs':{'href':'#mywiki-join-'+join}}]}]}
def add(title,key,parent,content,join=None):
 join=join or uid('join:'+key);node=uid('node:'+key)
 def stamp(n,path):
  if n['type'] not in ['doc','text','hardBreak']:n.setdefault('attrs',{})['id']=uid(key+':'+path)
  for i,c in enumerate(n.get('content',[])):stamp(c,path+'.'+str(i))
 doc={'type':'doc','content':content or [paragraph('Riferimento tecnico: consultare le sezioni seguenti.')]};stamp(doc,'body')
 nodes[node]={'title':title,'content':{'schema_version':'1.0.0','editor_schema':'mywiki-prosemirror-1','document':doc}}
 positions.append({'uuid':join,'node_uuid':node,'parent_uuid':parent,'kind':'content','sort_key':len(positions)});return join

# Struttura logica del manuale; i file di proiezione non determinano l’albero.
group_ids={};unit_ids={};example_ids={};priority={};all_sections=[];coverage=[];deduplicated=[]
part_ids={}
for part in editorial.get('parts',[]):
 if part['id'] not in {g['id'] for g in editorial['groups']}:part_ids[part['id']]=add(part['title'],'manual:'+part['id'],None,[paragraph(part['introduction'])])
for group in editorial['groups']:
 parent=part_ids.get(group.get('part'))
 group_ids[group['id']]=add(group['title'],'manual:'+group['id'],parent,[paragraph(group['introduction'])])
 part_ids.setdefault(group['id'],group_ids[group['id']])

for filename,items in sections.items():
 for section in items:all_sections.append((filename,section))
for name,definition in editorial['units'].items():
 group=group_ids[definition['group']];existing=next((section for filename,section in all_sections if section['title']==name and (filename in editorial['split_files'] or editorial['file_units'].get(filename)==name)),None)
 join=existing['join'] if existing else uid('unit:'+name)
 contract=contracts.get(definition.get('path',''))
 text=[paragraph(definition.get('description',definition['title']+' utilizza le infrastrutture native e i contratti pubblici descritti nelle sezioni seguenti.'))]
 if contract:text.append(paragraph('Versione effettiva '+str(contract['version'] or 'vedi header')+' · sorgente '+contract['path']+'. Funzionalità dev-main; la disponibilità nel tag pubblico va verificata separatamente.'))
 unit_ids[name]=add(definition['title'],'unit:'+name,group,text,join)
 for filename,section in all_sections:
  if section['title']==name:targets[section['key']]=join
 if definition.get('example'):
  old=next((section for filename,section in all_sections if filename=='BASIC_COMPONENTS_API.md' and name=='MyButton' and 'mywiki-example:' in '\n'.join(section['lines'])),None)
  ex=add(name+' — esempio documentale','example:'+name,part_ids.get('examples',join),[{'type':'myWikiExample','attrs':{'example_key':definition['example'],'contract_version':'1.0.0','props':{}}}],old['join'] if old else None)
  example_ids[name]=ex;priority[ex]=0
  nodes[next(p for p in positions if p['uuid']==join)['node_uuid']]['content']['document']['content'].append(link_block('Esempio del componente originale',ex))
  if old:targets[old['key']]=ex
# Fonte → ramo autorevole. Nomi API coincidenti non producono un secondo ramo.
file_parents={}
for source in paths:
 filename=source.name
 default_unit=editorial['file_units'].get(filename)
 parent=unit_ids[default_unit] if default_unit else part_ids.get(editorial['file_groups'].get(filename,''),group_ids.get(editorial['file_groups'].get(filename,'development'),group_ids['development']))
 targets[filename]=parent;file_parents[filename]=parent
 if titles[filename]:targets[filename+'#'+slug(titles[filename])]=parent

def clean_title(title):
 title=re.sub(r'\s*[—–-]\s*\d{4}-\d{2}-\d{2}.*$','',title)
 title=re.sub(r'\s*\(\d{4}-\d{2}-\d{2}\)','',title)
 title=re.sub(r'\s+\d+\.\d+\.\d+(?:\s*[,—–-]\s*)?',' — ',title)
 title=re.sub(r'\s*[—–-]?\s*Unreleased','',title,flags=re.I).strip(' —–-,')
 title=re.sub(r'\s*\(\s*\)','',title)
 return title or 'Disponibilità e compatibilità'

def section_unit(filename,section,last):
 title=section['title']
 if filename in editorial['split_files']:
  match=next((name for name in sorted(unit_ids,key=len,reverse=True) if re.search(r'\b'+re.escape(name)+r'\b',title)),None)
  if match:return match
  return last
 if filename=='AUTH_MAIL_API.md' and title.startswith('MyMail'):return 'MyMail'
 return editorial['file_units'].get(filename)

# Preamboli conservati senza ripetere l’intestazione del file o i percorsi.
for source in paths:
 filename=source.name;content=blocks(preambles[filename],filename)
 if content:
  if editorial['file_units'].get(filename):
   node=next(p for p in positions if p['uuid']==file_parents[filename])['node_uuid'];nodes[node]['content']['document']['content'].extend(content)
  else:
   pre=add({'BASIC_COMPONENTS_API.md':'Contratti comuni dei componenti','ICONS_API.md':'Icone e provenienza'}.get(filename,titles[filename]),filename,file_parents[filename],content);priority[pre]=1
 stack=[];last=editorial['file_units'].get(filename)
 for section in sections[filename]:
  unit=section_unit(filename,section,last)
  if section['level']==2:last=unit
  parent=unit_ids[unit] if unit else file_parents[filename]
  # Resoconti e sequenze di verifica non interrompono la spiegazione corrente.
  audit=bool(re.search(r'^(Verifiche|Collaudo|Procedura di collaudo|Demo HOST e procedura|Riesame|Correzioni motivate|Chiusura implementazione|Verifica ingegneristica)',section['title'],re.I))
  if audit:parent=group_ids['troubleshooting']
  if section['title'].startswith('Adeguamento generale delle interfacce'):parent=group_ids['history']
  while stack and stack[-1][0]>=section['level']:stack.pop()
  if stack and section['level']>2:parent=stack[-1][1]
  title=clean_title(section['title'])
  if audit:title=(unit or titles[filename])+' · '+title
  if title=='Esempio HOST' or title=='Esempi HOST':title='Codice di utilizzo'
  if title in unit_ids and title!=unit:title='Integrazione '+title
  if section['title']==unit:
   # La presentazione confluisce nell’unico ramo del componente.
   node=next(p for p in positions if p['uuid']==unit_ids[unit])['node_uuid']
   content=blocks(section['lines'],filename);nodes[node]['content']['document']['content'].extend(content)
   current=unit_ids[unit]
  elif unit in example_ids and any('mywiki-example:' in line for line in section['lines']):
   current=example_ids[unit]
   node=next(p for p in positions if p['uuid']==current)['node_uuid']
   extra=blocks([line for line in section['lines'] if 'mywiki-example:' not in line],filename)
   nodes[node]['content']['document']['content'].extend(extra)
  else:
   content=blocks(section['lines'],filename)
   if title==unit:title='API e integrazione'
   current=add(title,section['key'],parent,content,section['join'])
   if title=='Codice di utilizzo':priority[current]=2
  stack.append((section['level'],current));coverage.append({'source':filename,'anchor':section['anchor'],'join':current})

# Contratti generati per le unità non coperte da una tabella API manuale: nessuna API inventata.
for name,definition in editorial['units'].items():
 c=contracts.get(definition.get('path',''));parent=unit_ids[name]
 if not c:continue
 children=[p for p in positions if p['parent_uuid']==parent]
 has_props=any('props' in nodes[p['node_uuid']]['title'].lower() for p in children)
 if not has_props and c['props']:
  lines=['| Nome | Tipo | Default dichiarato | Obbligatorio |','|---|---|---|---|']
  for prop in c['props']:lines.append('| `'+prop['name']+'` | `'+prop['type'].replace('|',' / ')+'` | `'+prop['default'].replace('|',' / ')+'` | '+('Sì' if prop['required'] else 'No')+' |')
  add('Props effettive','contract:'+name,parent,blocks(lines,'COMPONENT_CATALOG.md'))
 if not any(re.search('eventi|slot|metodi',nodes[p['node_uuid']]['title'],re.I) for p in children):
  details=[]
  for label,key in [('Eventi dichiarati','events'),('Slot','slots'),('Model','models'),('Metodi esposti','methods')]:
   if c[key]:details.append(paragraph(label+': '+', '.join(c[key])+'.'))
  if details:add('Eventi, slot e metodi','contract:events:'+name,parent,details)
# Deduplicazione letterale solo di paragrafi lunghi: informazioni differenti restano distinte.
seen={}
for pos in positions:
 doc=nodes[pos['node_uuid']]['content']['document'];new=[]
 for block in doc['content']:
  text=''.join(n.get('text','') for n in block.get('content',[]) if n.get('type')=='text')
  if block['type']=='paragraph' and len(text)>200:
   signature=json.dumps(block.get('content',[]),ensure_ascii=False,sort_keys=True)
   if signature in seen and seen[signature]!=pos['uuid']:
    block=link_block('Regola condivisa: consulta il riferimento autorevole',seen[signature]);deduplicated.append({'join':pos['uuid'],'canonical':seen[signature]})
   else:seen[signature]=pos['uuid']
  new.append(block)
 doc['content']=new
 if new and all(x['type']=='paragraph' and any(n.get('text')=='Regola condivisa: consulta il riferimento autorevole' for n in x.get('content',[])) for x in new):
  owner=next((filename for filename,items in sections.items() if any(item['join']==pos['uuid'] for item in items)),None)
  if owner:nodes[pos['node_uuid']]['title']='Rimando · '+titles[owner]
# Una sequenza pre-order è indispensabile alla lettura continua per posizione.
children={}
for position in positions:children.setdefault(position['parent_uuid'],[]).append(position)
ordered=[]
def visit(parent):
 for position in sorted(children.get(parent,[]),key=lambda p:(priority.get(p['uuid'],3),p['sort_key'])):
  position['sort_key']=len(ordered);ordered.append(position);visit(position['uuid'])
for rank,name in enumerate(['introduction','installation','operations','reference','examples','troubleshooting','history']):
 if name in part_ids:priority[part_ids[name]]=rank-20
visit(None);positions=ordered
# Riassegna gli ID dei blocchi dopo fusioni e deduplicazioni.
for pos in positions:
 def stamp_final(node,path):
  if node['type'] not in ['doc','text','hardBreak']:node.setdefault('attrs',{})['id']=uid(pos['uuid']+':'+path)
  for i,child in enumerate(node.get('content',[])):stamp_final(child,path+'.'+str(i))
 stamp_final(nodes[pos['node_uuid']]['content']['document'],'body')
for source in paths:sources.append({'path':'documentation/Wiki/manual/'+source.name,'projection':source.name,'sha256':hashlib.sha256(source.read_bytes()).hexdigest(),'projection_sha256':hashlib.sha256((root/source.name).read_bytes()).hexdigest()})

# Tutti i riferimenti attivi devono puntare a una posizione realmente presente.
ids={p['uuid'] for p in positions}
assert len(ids)==len(positions),'Identità di posizione duplicate'
assert {p['node_uuid'] for p in positions}==set(nodes),'Contenuti non raggiungibili'
def check(n):
 for mark in n.get('marks',[]):
  if mark['type']=='link' and mark['attrs']['href'].startswith('#mywiki-join-'):assert mark['attrs']['href'][13:] in ids,mark
 for child in n.get('content',[]):check(child)
for node in nodes.values():check(node['content']['document'])
bundle={'schema_version':'1.0.0','book':{'uuid':uid('official-book'),'title':'MyVueFramework — guida ufficiale','version':'dev-main / target 1.2.0','publisher':'myvue/framework','source_authority':'documentation-wiki-manual'},'nodes':nodes,'positions':positions,'sources':sources}
out.write_text(json.dumps(bundle,ensure_ascii=False,separators=(',',':'))+'\n')
manifest={'schema_version':'1.0.0','updated':updated,'source_authority':'documentation-wiki-manual','conversion_status':'editorial-transition-complete;functional-review-pending','book_uuid':bundle['book']['uuid'],'sources':sources,'nodes':len(nodes),'positions':len(positions),'guide_sha256':hashlib.sha256(out.read_bytes()).hexdigest(),'unresolved_links':broken}
chapters=directory/'chapters';chapters.mkdir(exist_ok=True);position_map={p['uuid']:p for p in positions};groups={};node_chunks={}
for position in positions:
 ancestor=position
 while ancestor['parent_uuid'] is not None and ancestor['parent_uuid'] not in group_ids.values():ancestor=position_map[ancestor['parent_uuid']]
 key=ancestor['uuid'];groups.setdefault(key,{})[position['node_uuid']]=nodes[position['node_uuid']];node_chunks[position['node_uuid']]=key
for key,group in groups.items():(chapters/(key+'.json')).write_text(json.dumps(group,ensure_ascii=False,separators=(',',':'))+'\n')
for old in chapters.glob('*.json'):
 if old.stem not in groups:old.unlink()
index={**bundle,'nodes':{key:{'title':node['title'],'chunk':node_chunks[key]} for key,node in nodes.items()}}
(directory/'index.json').write_text(json.dumps(index,ensure_ascii=False,separators=(',',':'))+'\n')
identity_path.write_text(json.dumps(identity,ensure_ascii=False,indent=2)+'\n')
manifest['editorial_checksums']={name:hashlib.sha256((directory/name).read_bytes()).hexdigest() for name in ['editorial.json','contracts.json','examples.json','navigation-map.json']}
manifest['coverage']={'sections':coverage,'deduplicated_paragraphs':deduplicated,'source_documents':len(paths),'projected_documents':len(sources),'contracts':len(contracts)}
manifest['frontend']={'index_sha256':hashlib.sha256((directory/'index.json').read_bytes()).hexdigest(),'chapters':{key:hashlib.sha256((chapters/(key+'.json')).read_bytes()).hexdigest() for key in groups}}
(directory/'manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print('Guida consolidata:',len(paths),'fonti editoriali;',len(groups),'capitoli lazy;',len(broken),'riferimenti non risolti.')
