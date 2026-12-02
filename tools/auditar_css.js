'use strict';
const fs = require('fs');
const path = require('path');
const prettier = require('/home/cheo/.vscode/extensions/esbenp.prettier-vscode-12.4.0/node_modules/prettier');
const root = process.cwd();
const out = path.join(root, 'tools/reportes');
const excluded = new Set(['.git','vendor','node_modules','storage','logs','log','respaldos','backups','reportes']);
function walk(dir) {
  return fs.readdirSync(dir, {withFileTypes:true}).flatMap(entry => {
    const full = path.join(dir,entry.name);
    if (entry.isDirectory()) return excluded.has(entry.name.toLowerCase()) ? [] : walk(full);
    if (!entry.isFile() || /(?:\.bak(?:\.|$)|\.zip$|\.mbz$|\.log$)/i.test(entry.name)) return [];
    return [full];
  });
}
const relative = p => path.relative(root,p).split(path.sep).join('/');
const esc = s => String(s ?? '').replace(/[\t\r\n]+/g,' ').trim();
const tsv = (name, header, rows) => fs.writeFileSync(path.join(out,name),[header.join('\t'),...rows.map(r=>r.map(esc).join('\t'))].join('\n')+'\n');
const files = walk(root);
const cssFiles = files.filter(f=>f.endsWith('.css') && relative(f).startsWith('assets/css/'));
const sources = files.filter(f=>/\.(php|js|mjs|cjs|html?|twig|blade\.php|tpl|mustache|hbs)$/i.test(f) && !relative(f).startsWith('tools/'));
const unreadable=[];
const sourceData = sources.flatMap(f=>{try{return [{file:relative(f),text:fs.readFileSync(f,'utf8')}]}catch(error){unreadable.push([relative(f),error.code]);return []}});
const combined = sourceData.map(x=>x.text).join('\n');
const identifiers = new Set(combined.match(/[A-Za-z_][A-Za-z0-9_-]*/g)||[]);
const dynamic = new Map();
function addPrefix(prefix, file, line, kind) {
  if (prefix.length < 3 || !/[A-Za-z]/.test(prefix)) return;
  const key = prefix+'\t'+file+'\t'+line+'\t'+kind;
  dynamic.set(key,[prefix,file,line,kind]);
}
for (const {file,text} of sourceData) {
  const patterns = [
    {re:/['"]([A-Za-z_][\w-]{2,})['"]\s*(?:\.|\+)\s*(?:\$|[A-Za-z_(])/g, kind:'concatenación'},
    {re:/['"]([A-Za-z_][\w-]{2,})\$\{?[A-Za-z_]/g, kind:'interpolación PHP'},
    {re:/`([A-Za-z_][\w-]{2,})\$\{/g, kind:'plantilla JS'}
  ];
  for (const {re,kind} of patterns) for (const m of text.matchAll(re)) addPrefix(m[1],file,text.slice(0,m.index).split('\n').length,kind);
}
const prefixes = [...new Set([...dynamic.values()].map(x=>x[0]))].sort((a,b)=>b.length-a.length);
const rules=[], media=[], comments=[], selectorNames=new Map(), parseErrors=[];
function splitSelectors(s) {
  const result=[]; let start=0, depth=0, bracket=0, quote='', escaped=false;
  for(let i=0;i<s.length;i++) {const c=s[i]; if(escaped){escaped=false;continue} if(c==='\\'){escaped=true;continue} if(quote){if(c===quote)quote='';continue} if(c==='"'||c==="'"){quote=c;continue} if(c==='(')depth++;else if(c===')')depth--;else if(c==='[')bracket++;else if(c===']')bracket--;else if(c===','&&!depth&&!bracket){result.push(s.slice(start,i).trim());start=i+1}}
  result.push(s.slice(start).trim()); return result.filter(Boolean);
}
function collectSelectorNodes(node, found) {
  if (!node || typeof node!=='object') return;
  if (node.type==='selector-class' || node.type==='selector-id') found.add((node.type==='selector-id'?'#':'.')+node.value);
  if (Array.isArray(node.nodes)) node.nodes.forEach(n=>collectSelectorNodes(n,found));
}
function traverse(node, file, context=[], parent='') {
  if(node.type==='css-comment') {
    const value=node.text||node.value||'';
    if (/\b(todo|fixme|v22[789]|obsole|legacy|heredad|eliminad|antigu|ya no)\b/i.test(value))
      comments.push([file,node.source?.start?.line||1,value]);
  }
  if(node.type==='css-atrule') {
    const name=node.name||'', params=(typeof node.raws?.params === 'string' ? node.raws.params : node.raws?.params?.raw) || node.params?.value || node.params?.text || (typeof node.params==='string'?node.params:'');
    const at='@'+name+' '+params;
    if(name.toLowerCase()==='media') media.push([at.trim(),file,node.source?.start?.line||1,context.join(' > ')]);
    context=[...context,at.trim()];
  }
  if(node.type==='css-rule') {
    const raw=node.raws?.selector || '';
    const set=new Set(); collectSelectorNodes(node.selector,set);
    for(const key of set) {
      if(!selectorNames.has(key)) selectorNames.set(key,new Map());
      const byfile=selectorNames.get(key);
      if(!byfile.has(file))byfile.set(file,new Set());
      byfile.get(file).add(node.source?.start?.line||1);
    }
    const decl=(node.nodes||[]).filter(n=>n.type==='css-decl').map(n=>({prop:n.prop,value:typeof n.value==='string'?n.value:n.value?.text||'',important:!!n.important,line:n.source?.start?.line||1}));
    const selectors=splitSelectors(raw);
    for (const selector of selectors) rules.push({selector:parent && selector.includes('&')?selector.replace(/&/g,parent):selector,file,line:node.source?.start?.line||1,context:context.join(' > '),decl});
    parent=selectors.length===1?(parent&&selectors[0].includes('&')?selectors[0].replace(/&/g,parent):selectors[0]):parent;
  }
  for(const child of node.nodes||[]) if(child.type!=='css-decl') traverse(child,file,context,parent);
}
(async()=>{
  for(const f of cssFiles) {
    try { const parsed=await prettier.__debug.parse(fs.readFileSync(f,'utf8'),{parser:'css'});traverse(parsed.ast,relative(f)); }
    catch(error){parseErrors.push([relative(f),error.message]);}
  }
  const classRows=[], counts={USADO:0,'DINÁMICO POSIBLE':0,'SIN USO PROBABLE':0}, per={};
  for(const [key,locations] of [...selectorNames].sort((a,b)=>a[0].localeCompare(b[0]))) {
    const name=key.slice(1), prefix=prefixes.find(p=>name.startsWith(p));
    const status=identifiers.has(name)?'USADO':prefix?'DINÁMICO POSIBLE':'SIN USO PROBABLE';
    counts[status]++;
    const uses=sourceData.filter(x=>new RegExp('(^|[^A-Za-z0-9_-])'+name.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+'(?![A-Za-z0-9_-])').test(x.text)).map(x=>x.file);
    for(const [file,lines] of locations) {
      per[file] ||= {USADO:0,'DINÁMICO POSIBLE':0,'SIN USO PROBABLE':0};
      per[file][status]++;
      classRows.push([key,status,file,[...lines].sort((a,b)=>a-b).join(','),prefix||'',uses.join(', ')]);
    }
  }
  tsv('selectores-clases-ids.tsv',['selector','clasificación','css','líneas','prefijo dinámico','archivos de uso'],classRows);
  for (const [status, filename] of [
    ['USADO','selectores-usados.tsv'],
    ['DINÁMICO POSIBLE','selectores-dinamicos.tsv'],
    ['SIN USO PROBABLE','selectores-sin-uso-probable.tsv']
  ]) tsv(filename,['selector','clasificación','css','líneas','prefijo dinámico','archivos de uso'],classRows.filter(row=>row[1]===status));
  tsv('prefijos-dinamicos.tsv',['prefijo','archivo','línea','patrón'],[...dynamic.values()]);
  const grouped=new Map();
  for(const r of rules){const k=r.selector.replace(/\s+/g,' ').trim();if(!grouped.has(k))grouped.set(k,[]);grouped.get(k).push(r)}
  const duplicateRows=[], conflictRows=[];
  for(const [sel,rs] of grouped) {
    if(rs.length>1) duplicateRows.push([sel,rs.length,rs.map(r=>r.file+':'+r.line+' '+r.context).join(' | ')]);
    const props=new Map();
    for(const r of rs) for(const d of r.decl) {
      const key=r.context+'\t'+d.prop;
      if(!props.has(key))props.set(key,[]);
      props.get(key).push([r.file,d.line,d.value,d.important]);
    }
    for(const [k,ds] of props) if(ds.length>1 && new Set(ds.map(x=>x[2]+'|'+x[3])).size>1) {
      const [ctx,prop]=k.split('\t'); conflictRows.push([sel,ctx,prop,ds.map(d=>d[0]+':'+d[1]+' = '+d[2]+(d[3]?' !important':'')).join(' | ')]);
    }
  }
  tsv('selectores-duplicados.tsv',['selector','ocurrencias','ubicaciones y contexto'],duplicateRows);
  tsv('propiedades-conflictivas.tsv',['selector','contexto','propiedad','declaraciones en orden de inventario'],conflictRows);
  const mediaMap=new Map();
  for(const row of media){if(!mediaMap.has(row[0]))mediaMap.set(row[0],[]);mediaMap.get(row[0]).push(row)}
  tsv('media-repetidas.tsv',['media','repeticiones','ubicaciones'],[...mediaMap].filter(([,r])=>r.length>1).map(([k,r])=>[k,r.length,r.map(x=>x[1]+':'+x[2]+' '+x[3]).join(' | ')]));
  tsv('comentarios-revisar.tsv',['archivo','línea','comentario'],comments);
  const layout=sourceData.find(x=>x.file==='includes/SGCE_Layout.php').text;
  const aliases=[...layout.matchAll(/['"](assets\/css\/[^'"]+\.css)['"]\s*=>\s*['"](assets\/css\/[^'"]+\.css)['"]/g)].map(m=>[m[1],m[2],layout.slice(0,m.index).split('\n').length]);
  tsv('mapa-consolidacion.tsv',['ruta solicitada','archivo efectivo','línea SGCE_Layout.php'],aliases);
  const refs=[];
  for(const item of sourceData) for(const match of item.text.matchAll(/assets\/(?:css|vendor)\/[A-Za-z0-9_./-]+\.css/g)) refs.push([item.file,item.text.slice(0,match.index).split('\n').length,match[0]]);
  tsv('referencias-carga.tsv',['archivo','línea','ruta solicitada'],refs);
  tsv('errores-parser.tsv',['archivo','error'],parseErrors);
  tsv('archivos-no-leidos.tsv',['archivo','error'],unreadable);
  const idRules=rules.filter(r=>/#[-_A-Za-z]/.test(r.selector));
  tsv('reglas-con-id.tsv',['archivo','línea','contexto','selector'],idRules.map(r=>[r.file,r.line,r.context,r.selector]));
  const standard=['SgceAccionFila','SgceSemanticBtn','SgceBtnSave','SgceClearFiltersBtn','SgceAccionEditar','SgceAccionBaja','SgceSearchableSelectButton'];
  const risky=rules.filter(r=>r.file!=='assets/css/sgce-release.css' && standard.some(k=>r.selector.includes(k)) && r.decl.some(d=>/^(background|background-image|color|border-radius|box-shadow|transform|filter)$/.test(d.prop)));
  tsv('posibles-conflictos-estandar.tsv',['archivo','línea','contexto','selector','declaraciones'],risky.map(r=>[r.file,r.line,r.context,r.selector,r.decl.map(d=>d.prop+':'+d.value+(d.important?' !important':'')).join('; ')]));
  const inventory=cssFiles.map(f=>{
    const file=relative(f), text=fs.readFileSync(f,'utf8'), decls=rules.filter(r=>r.file===file);
    const imp=[...text.replace(/\/\*[\s\S]*?\*\//g,'').matchAll(/!\s*important\b/gi)].length;
    const refs=sourceData.filter(x=>x.text.includes(file) || x.text.includes(path.basename(file))).map(x=>x.file);
    const src=file.endsWith('.min.css')?file.replace(/\.min\.css$/,'.css'):'';
    return {file,bytes:fs.statSync(f).size,lines:text.split('\n').length-(text.endsWith('\n')?1:0),important:imp,rules:decls.length,source:src && fs.existsSync(path.join(root,src))?src:'',refs};
  });
  tsv('inventario-css.tsv',['archivo','bytes','líneas','important','reglas selectoras','fuente homónima','referencias literales PHP/JS/HTML'],inventory.map(x=>[x.file,x.bytes,x.lines,x.important,x.rules,x.source|| (x.file.endsWith('.min.css')?'No localizada':''),x.refs.join(', ')]));
  tsv('resumen-por-archivo.tsv',['archivo','usados','dinámicos posibles','sin uso probable'],Object.entries(per).map(([k,v])=>[k,v.USADO,v['DINÁMICO POSIBLE'],v['SIN USO PROBABLE']]));
  const summary={sourceFiles:sourceData.length,unreadable:unreadable.length,css:inventory.length,counts,per,unique:selectorNames.size,ruleOccurrences:rules.length,duplicates:duplicateRows.length,conflicts:conflictRows.length,media:media.length,mediaRepeated:[...mediaMap].filter(([,r])=>r.length>1).length,ids:idRules.length,dynamicPrefixes:prefixes.length,comments:comments.length,important:inventory.reduce((a,x)=>a+x.important,0),parseErrors,inventory};
  fs.writeFileSync(path.join(out,'resumen.json'),JSON.stringify(summary,null,2)+'\n');
  console.log(JSON.stringify({...summary,per:undefined,inventory:undefined},null,2));
})().catch(e=>{console.error(e);process.exitCode=1});
