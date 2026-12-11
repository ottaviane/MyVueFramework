/* File: resources/tools/navigation-source.mjs — 0.3.0 — 2026-12-08.
 * Parser strutturale Babel JS/TS e compiler-sfc Vue già presenti nello stack HOST.
 * Solo lettura AST: nessun import/require/eval dei sorgenti analizzati. PAGES_API.md. */
import { createRequire } from 'node:module'
import { resolve } from 'node:path'
const require = createRequire(resolve(process.cwd(), 'package.json'))
try {
  const { parse } = require('@babel/parser')
  let input = ''; for await (const chunk of process.stdin) { input += chunk; if (input.length > 2097152) throw new Error('Sorgente oltre 2 MiB') }
  const inputRequest = JSON.parse(input)
  const inspect = request => {
  const imports = {}, data = {}, used = new Set()
  const ast = code => parse(code, { sourceType: 'module', plugins: ['typescript'], errorRecovery: false })
  const unwrap = n => ['TSAsExpression','TSSatisfiesExpression','TSNonNullExpression','ParenthesizedExpression'].includes(n?.type) ? unwrap(n.expression) : n
  const value = raw => {
    const n = unwrap(raw)
    if (!n) throw new Error('Valore assente')
    if (['StringLiteral','NumericLiteral','BooleanLiteral'].includes(n.type)) return n.value
    if (n.type === 'NullLiteral') return null
    if (n.type === 'ArrayExpression') return n.elements.map(value)
    if (n.type === 'ObjectExpression') { const result = {}; for (const p of n.properties) { if (p.type !== 'ObjectProperty' || p.computed || p.method) throw new Error('Oggetto dinamico: sola lettura'); const key = p.key.name ?? p.key.value; if (Object.hasOwn(result, key) || ['__proto__','constructor','prototype'].includes(key)) throw new Error('Chiave duplicata/non consentita'); result[key] = value(p.value) } return result }
    if (n.type === 'MemberExpression' && !n.computed && n.object.type === 'Identifier' && n.property.type === 'Identifier') {
      if (n.object.name === 'Groups' && imports.Groups) { used.add('Groups'); return { $group: n.property.name } }
      if (n.object.name === 'Pages' && imports.Pages) { used.add('Pages'); return { $page: n.property.name } }
    }
    if (n.type === 'Identifier' && imports[n.name]) { used.add(n.name); return { $import: imports[n.name] } }
    throw new Error('Espressione ' + n.type + ' non statica: sola lettura')
  }
  if (request.kind === 'script') { const tree = ast(request.code); return { syntax: true, imports: tree.program.body.filter(n => n.type === 'ImportDeclaration').map(n => n.source.value) } } else if (request.kind === 'vue') {
    const { parse: parseSfc } = require('@vue/compiler-sfc'), { descriptor, errors } = parseSfc(request.code)
    if (errors.length) throw new Error(String(errors[0]))
    const code = [descriptor.script?.content, descriptor.scriptSetup?.content].filter(Boolean).join('\n'), tree = ast(code)
    let explicitLayout = false, title = null
    const walk = n => { if (!n || typeof n !== 'object') return; if (n.type === 'ObjectProperty' && (n.key?.name ?? n.key?.value) === 'layout') explicitLayout = true; if (n.type === 'AssignmentExpression' && n.left?.property?.name === 'layout') explicitLayout = true; if (n.type === 'CallExpression' && n.callee?.name === 'defineOptions' && n.arguments[0]) { try { if (Object.hasOwn(value(n.arguments[0]), 'layout')) explicitLayout = true } catch {} }; for (const v of Object.values(n)) if (Array.isArray(v)) v.forEach(walk); else if (v && typeof v === 'object') walk(v) }
    walk(tree)
    // Template structural elements, not execution; conservative wrapper detection.
    const template = descriptor.template?.content ?? ''
    const { baseParse } = require('@vue/compiler-dom'), templateAst = baseParse(template)
    const roots = templateAst.children.filter(n => n.type === 1 && n.tag !== 'Head')
    const wrapper = roots.length === 1 && /layout$/i.test(roots[0].tag) ? roots[0].tag : null
    const head = templateAst.children.find(n => n.type === 1 && n.tag === 'Head')
    title = head?.props?.find(p => p.type === 6 && p.name === 'title')?.value?.content ?? null
    const navigationBindings=[], pending=[...templateAst.children]
    while(pending.length){const element=pending.pop();if(element.type!==1)continue;pending.push(...(element.children??[]));for(const p of element.props??[])if(p.type===7&&p.name==='bind'&&['voci-di-menu','vociDiMenu','items','menu','menus'].includes(p.arg?.content)&&/layout$|mymenu/i.test(element.tag))navigationBindings.push({component:element.tag,prop:p.arg.content,expression:p.exp?.content?.slice(0,200)??null,certainty:'binding-observed-not-evaluated'})}
    return { navigationBindings, explicitLayout: explicitLayout || !!wrapper, wrapper, title, language: descriptor.scriptSetup?.lang ?? descriptor.script?.lang ?? 'js', scriptImports: tree.program.body.filter(n => n.type === 'ImportDeclaration').map(n => n.source.value) }
  } else {
    const tree = ast(request.code)
    for (const n of tree.program.body) {
      if (n.type === 'ImportDeclaration') { if (n.importKind === 'type') continue; if (!n.specifiers.length) throw new Error('Import con effetti collaterali: sorgente protetto'); for (const s of n.specifiers) { if (['Groups','Pages'].includes(s.local.name) ? s.type !== 'ImportSpecifier' || s.imported.name !== s.local.name : s.type !== 'ImportDefaultSpecifier') throw new Error('Contratto import non dimostrato'); imports[s.local.name] = n.source.value }; continue }
      if (n.type === 'EmptyStatement') continue
      if (n.type !== 'ExportNamedDeclaration' || n.declaration?.type !== 'VariableDeclaration' || n.declaration.kind !== 'const') throw new Error('Solo import e export const dichiarativi: codice dinamico protetto')
      for (const d of n.declaration.declarations) { if (d.id.type !== 'Identifier' || Object.hasOwn(data, d.id.name)) throw new Error('Dichiarazione non univoca'); data[d.id.name] = value(d.init) }
    }
    if (Object.keys(imports).some(name => !used.has(name))) throw new Error('Import non dimostrato/unused: sorgente protetto');
    return { exports: data, imports, comments: (tree.comments ?? []).map(c => request.code.slice(c.start, c.end)) }
  }
  }
  if (inputRequest.kind === 'batch') {
    if (!Array.isArray(inputRequest.items) || inputRequest.items.length > 64) throw new Error('Batch oltre 64 sorgenti')
    console.log(JSON.stringify({ results: inputRequest.items.map(item => { try { return inspect(item) } catch (error) { return { error: error.message } } }) }))
  } else console.log(JSON.stringify(inspect(inputRequest)))
} catch (error) { console.log(JSON.stringify({ error: error.message })); process.exitCode = 1 }
