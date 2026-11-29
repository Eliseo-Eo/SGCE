'use strict';
const fs = require('fs');
const path = require('path');
const prettier = require('/home/cheo/.vscode/extensions/esbenp.prettier-vscode-12.4.0/node_modules/prettier');
const root = process.cwd();
const report = path.join(root, 'tools/reportes');
const rows = fs.readFileSync(path.join(report, 'selectores-dudosos-protegidos.tsv'), 'utf8').trimEnd().split('\n').slice(1);
const names = [...new Set(rows.map(row => row.split('\t')[0].slice(1)))];
const prefixPatterns = ['SgceCronCard--','SgceInstallerCheck','SgceReportExport','SgceStats','DashboardStatusPill','DashboardKpiCard','DashboardRisk','SgceConductaFilaEstado','SgceCaptureStatus'];
function files(dir) {
  return fs.readdirSync(dir, {withFileTypes:true}).flatMap(entry => {
    const file = path.join(dir, entry.name);
    return entry.isDirectory() ? files(file) : entry.name.endsWith('.css') ? [file] : [];
  });
}
function clean(value) { return String(value).replace(/[\t\r\n]+/g, ' ').trim(); }
const matches = [];
function visit(node, file, context=[]) {
  if (node.type === 'css-atrule') {
    const params = typeof node.raws?.params === 'string' ? node.raws.params : node.params?.value || '';
    context = [...context, '@' + node.name + ' ' + params];
  }
  if (node.type === 'css-rule') {
    const selector = node.raws?.selector || '';
    const reasons = names.filter(name => {
      const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      return new RegExp('[.#]' + escaped + '(?![A-Za-z0-9_-])').test(selector);
    });
    for (const prefix of prefixPatterns) {
      if (selector.includes(prefix) && !reasons.includes(prefix)) reasons.push(prefix);
    }
    if (reasons.length) matches.push([file, node.source?.start?.line || 1, context.join(' > '), selector, reasons.join(', ')]);
  }
  for (const child of node.nodes || []) if (child.type !== 'css-decl') visit(child, file, context);
}
(async () => {
  for (const file of files(path.join(root, 'assets/css'))) {
    const ast = await prettier.__debug.parse(fs.readFileSync(file, 'utf8'), {parser:'css'});
    visit(ast.ast, path.relative(root, file));
  }
  fs.writeFileSync(path.join(report,'reglas-dudosas-protegidas.tsv'), ['archivo\tlínea\tcontexto\tselector completo\tmotivos', ...matches.map(row => row.map(clean).join('\t'))].join('\n') + '\n');
  console.log('Reglas completas protegidas:', matches.length);
})().catch(error => { console.error(error); process.exitCode = 1; });
