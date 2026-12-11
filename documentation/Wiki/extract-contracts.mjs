/* File: documentation/Wiki/extract-contracts.mjs — 0.1.1 — 2026-12-08.
 * Inventario statico dalle macro Vue reali; nessun componente eseguito.
 * Usare il parser Babel già installato nell’ambiente HOST tramite MYVUE_PARSER_ROOT. */
import fs from 'node:fs'
import path from 'node:path'
import {createRequire} from 'node:module'
import {fileURLToPath} from 'node:url'
const directory=path.dirname(fileURLToPath(import.meta.url)),root=path.resolve(directory,'../..')
const require=createRequire(path.join(process.env.MYVUE_PARSER_ROOT??process.cwd(),'package.json'))
const {parse}=require('@babel/parser')
const {parse:parseVue}=require('@vue/compiler-sfc')
const files=fs.readdirSync(path.join(root,'resources/js'),{recursive:true}).filter(p=>p.endsWith('.vue')&&!p.includes('Wiki/Documentation/'))
const result={schema_version:1,authority:'generated-from-vue-source',components:{}}
for(const relative of files){
 const filename=path.join(root,'resources/js',relative),source=fs.readFileSync(filename,'utf8'),descriptor=parseVue(source,{filename}).descriptor,scripts=[descriptor.script?.content,descriptor.scriptSetup?.content].filter(Boolean).join('\n')
 const entry={path:'resources/js/'+relative,name:path.basename(relative,'.vue'),version:source.match(/(?:Versione(?: componente)?:?\s*|\.vue — (?:Versione componente: )?)([0-9]+\.[0-9]+\.[0-9]+)/)?.[1]??null,props:[],events:[],models:[],methods:[],slots:[...new Set([...source.matchAll(/<slot(?:\s[^>]*?)?(?:\sname="([\w-]+)")?[^>]*>/g)].map(m=>m[1]??'default'))]}
 const fragment=n=>scripts.slice(n.start,n.end).replace(/\s+/g,' ').slice(0,800)
 const walk=n=>{if(!n||typeof n!=='object')return
  if(n.type==='CallExpression'&&n.callee.type==='Identifier'){
   const first=n.arguments[0],name=n.callee.name
   if(name==='defineProps'&&first?.type==='ObjectExpression')for(const p of first.properties){if(p.type!=='ObjectProperty')continue;const key=p.key.name??p.key.value;let type='non specificato',def='—',required=false
    if(p.value.type==='ObjectExpression'){for(const v of p.value.properties){if(v.type!=='ObjectProperty')continue;const k=v.key.name??v.key.value;if(k==='type')type=fragment(v.value);if(k==='default')def=fragment(v.value);if(k==='required')required=v.value.value===true}}
    else type=fragment(p.value)
    entry.props.push({name:key,type,default:def,required})
   }
   if(name==='defineEmits'&&first?.type==='ArrayExpression')entry.events=first.elements.map(e=>e.value).filter(e=>typeof e==='string')
   if(name==='defineModel')entry.models.push(first?.type==='StringLiteral'?first.value:'modelValue')
   if(name==='defineExpose'&&first?.type==='ObjectExpression')entry.methods=first.properties.map(p=>p.key?.name??p.key?.value).filter(Boolean)
  }
  for(const [k,v]of Object.entries(n))if(!['loc','start','end','extra','comments'].includes(k))if(Array.isArray(v))v.forEach(walk);else if(v&&typeof v==='object')walk(v)
 }
 if(scripts.trim())try{walk(parse(scripts,{sourceType:'module',plugins:['typescript']}))}catch(e){throw new Error(entry.path+': '+e.message)}
 // Slot names from the template, including attributes following name.
 entry.slots=[...new Set([...source.matchAll(/<slot\b([^>]*)>/g)].map(m=>m[1].match(/\bname="([\w-]+)"/)?.[1]??'default'))]
 result.components[entry.path]=entry
}
fs.writeFileSync(path.join(directory,'contracts.json'),JSON.stringify(result,null,2)+'\n')
console.log('Contratti estratti dai sorgenti Vue:',Object.keys(result.components).length)
