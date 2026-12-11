#!/usr/bin/env python3
"""PDF shared runtime deployment 0.1.0 — 2026-12-09.
Backend degli strumenti prepare/admin esistenti: nessun installer applicativo.
Solo prepare/dry-run/status senza privilegi; apply/rollback esclusivamente manuali.
"""
import argparse,hashlib,json,os,re,shutil,subprocess,sys,time
from pathlib import Path
BASE=Path('/opt/myvue/pdf')
def sha(p):return hashlib.sha256(Path(p).read_bytes()).hexdigest()
def run(argv,**kw):return subprocess.run(argv,check=True,**kw)
def safe(p):
 p=Path(p)
 if not p.is_absolute() or p.is_symlink():raise RuntimeError('Percorso assoluto senza symlink obbligatorio')
 for x in [*reversed(p.parents),p]:
  if x.exists():
   s=x.lstat()
   if x.is_symlink() or s.st_uid!=0 or s.st_mode&0o022:raise RuntimeError('Destinazione non root-managed: '+str(x))
 return p

def main(operation=None,bundle=None):
 os.umask(0o022)
 if operation is None:
  p=argparse.ArgumentParser(description='Prepara runtime condiviso, senza installarlo')
  p.add_argument('--bubblewrap-build',required=True);p.add_argument('--fonts',required=True);p.add_argument('--wheelhouse',required=True);p.add_argument('--output',required=True);a=p.parse_args()
  build=Path(a.bubblewrap_build).resolve();proof=json.loads((build/'qualification.json').read_text());binary=build/'bwrap'
  if proof.get('reproducible') is not True or proof.get('sha256')!=sha(binary) or proof.get('source_authenticated') is not True:raise RuntimeError('Build riproducibile/autenticata richiesta, nessun bypass')
  version=proof['version']
  if not re.fullmatch(r'\d+\.\d+\.\d+',version) or tuple(map(int,version.split('.')))<(0,12,0):raise RuntimeError('Versione non qualificata')
  if binary.stat().st_mode&0o6022 or 'security.capability' in os.listxattr(binary):raise RuntimeError('Build privilegiata o scrivibile da altri')
  b=Path(a.output).resolve();b.mkdir(parents=True,mode=0o700,exist_ok=False);payload=b/'files';payload.mkdir()
  def copy(src,dst):
   t=payload/str(dst).lstrip('/');t.parent.mkdir(parents=True,exist_ok=True);shutil.copyfile(src,t);t.chmod(0o755 if dst.name=='bwrap' else 0o644)
  root=BASE/'bubblewrap'/version;copy(binary,root/'bin/bwrap');copy(build/'LICENSE',root/'LICENSE');copy(build/'qualification.json',root/'qualification.json')
  archive=build/('bubblewrap-'+version+'.tar.xz')
  if sha(archive)!=proof['source_sha256']:raise RuntimeError('Sorgente corrispondente alterato')
  copy(archive,root/'source'/archive.name)
  lock=Path(__file__).resolve().parents[1]/'runtime/requirements.lock';copy(lock,BASE/'weasyprint-70.0.requirements.lock')
  for name in ['DejaVuSans.ttf','DejaVuSans-Bold.ttf','DejaVuSerif.ttf','DejaVuSansMono.ttf','COPYRIGHT.txt']:copy(Path(a.fonts)/name,BASE/'fonts'/name)
  shutil.copytree(a.wheelhouse,b/'wheelhouse');shutil.copyfile(__file__,b/'shared.py');shutil.copyfile(Path(__file__).with_name('admin.py'),b/'admin.py')
  m={'schema':1,'phase':'runtime','version':version,'bubblewrap':str(root/'bin/bwrap'),'weasyprint':str(BASE/'weasyprint-70.0'),'files':{str('/'+x.relative_to(payload).as_posix()):sha(x) for x in payload.rglob('*') if x.is_file()},'wheelhouse':{x.name:sha(x) for x in (b/'wheelhouse').glob('*.whl')}}
  (b/'runtime.json').write_text(json.dumps(m,indent=2));print('Runtime bundle predisposto:',b);return
 b=Path(bundle).resolve();m=json.loads((b/'runtime.json').read_text());journal=b/'runtime-journal.json'
 def validate(installed=False):
  if m.get('schema')!=1 or m.get('phase')!='runtime' or m['weasyprint']!=str(BASE/'weasyprint-70.0') or m['bubblewrap']!=str(BASE/'bubblewrap'/m['version']/'bin/bwrap'):raise RuntimeError('Manifest runtime non valido')
  if not re.fullmatch(r'\d+\.\d+\.\d+',m['version']) or tuple(map(int,m['version'].split('.')))<(0,12,0):raise RuntimeError('Versione non qualificata')
  for target,h in m['files'].items():
   p=Path(target)
   if not p.is_relative_to(BASE) or '..' in p.parts:raise RuntimeError('Target esterno al runtime')
   candidate=b/'files'/target.lstrip('/')
   if candidate.is_symlink() or sha(candidate)!=h:raise RuntimeError('Payload alterato')
   safe(p)
   if p.exists() and sha(p)!=h:raise RuntimeError('File preesistente differente, nessuna sovrascrittura: '+target)
   if installed and (not p.exists() or 'security.capability' in os.listxattr(p) or p.stat().st_mode&0o6000):raise RuntimeError('Runtime non installato o privilegiato')
  lock=b/'files/opt/myvue/pdf/weasyprint-70.0.requirements.lock';allowed=set(re.findall(r'sha256:([a-f0-9]{64})',lock.read_text()))
  if not m['wheelhouse'] or any(Path(n).name!=n or sha(b/'wheelhouse'/n)!=h or h not in allowed for n,h in m['wheelhouse'].items()):raise RuntimeError('Wheel non autorizzate')
  runtime=Path(m['weasyprint'])
  if runtime.exists():
   seal=runtime/'.myvue-runtime.json'
   if not seal.is_file() or json.loads(seal.read_text()).get('lock_sha256')!=sha(lock):raise RuntimeError('Runtime preesistente senza sigillo compatibile')
   for p in [runtime,*runtime.rglob('*')]:
    st=p.lstat()
    if st.st_uid!=0 or (not p.is_symlink() and st.st_mode&0o022):raise RuntimeError('Runtime non readonly/root')
    if p.is_symlink():safe(p.resolve())
  elif installed:raise RuntimeError('WeasyPrint non installato')
 if operation=='status':
  print(json.dumps({'phase':'runtime','journal':json.loads(journal.read_text()).get('state') if journal.exists() else 'not-applied','bubblewrap':m['bubblewrap'],'present':Path(m['bubblewrap']).is_file(),'weasyprint_present':Path(m['weasyprint']).is_dir()},indent=2));return
 if operation=='dry-run':validate();print(json.dumps({'phase':'runtime','writes':list(m['files']),'weasyprint':m['weasyprint'],'system_bwrap_replaced':False},indent=2));return
 if os.geteuid()!=0:raise RuntimeError('Azione amministrativa manuale richiesta; nessuna modifica eseguita')
 def save(j):
  t=journal.with_suffix('.tmp');t.write_text(json.dumps(j,indent=2));t.chmod(0o600);os.replace(t,journal)
 if operation=='rollback':
  if not journal.exists():print('Nessun journal');return
  j=json.loads(journal.read_text())
  # Any registered HOST is a blocker; never remove a runtime still referenced.
  for cfg in Path('/etc/myvue/pdf').glob('*.json'):
   data=json.loads(cfg.read_text())
   if data.get('runtime')==m['weasyprint'] or data.get('bubblewrap')==m['bubblewrap']:raise RuntimeError('Runtime referenziato da HOST: eseguire prima rollback HOST')
  for name in j['created_files']:
   p=Path(name);safe(p)
   if p.exists() and sha(p)!=m['files'][name]:raise RuntimeError('File modificato: rollback interrotto')
  # Quarantine only directories created by this invocation, without deleting unknown data.
  backup=Path(j['backup'])
  for i,name in enumerate(reversed(j['created_files'])):
   p=Path(name)
   if p.exists():shutil.move(str(p),str(backup/('file-'+str(i))))
  if j.get('created_weasyprint') and Path(m['weasyprint']).exists():safe(Path(m['weasyprint']));shutil.move(m['weasyprint'],str(backup/'weasyprint-retained'))
  j['state']='rolled-back';save(j);print('Runtime rimosso dalle destinazioni e conservato nel backup; nessun HOST modificato');return
 validate()
 if operation=='preflight':print('Runtime preflight OK; nessuna scrittura');return
 if operation=='verify':
  validate(True);v=run([m['bubblewrap'],'--version'],capture_output=True,text=True).stdout.strip()
  if v!='bubblewrap '+m['version']:raise RuntimeError('Versione binaria differente')
  run([str(Path(m['weasyprint'])/'bin/python'),'-I','-c','import weasyprint; assert weasyprint.__version__=="70.0"'],env={'PATH':'/usr/bin:/bin','LANG':'C.UTF-8'});print('Runtime: hash/versione/import OK; policy e servizio si verificano nella fase HOST');return
 if operation!='apply':raise RuntimeError('Operazione non prevista')
 old=json.loads(journal.read_text()) if journal.exists() else None
 if old and old['state']=='active':validate(True);print('UNCHANGED');return
 if old and old['state']!='rolled-back':raise RuntimeError('Journal interrotto: rollback prima di apply')
 backup=Path('/var/backups/myvue/runtime')/str(time.time_ns());backup.mkdir(parents=True,mode=0o700);backup.chmod(0o700)
 j={'state':'preparing','backup':str(backup),'created_files':[],'created_weasyprint':False};save(j)
 try:
  for target,h in m['files'].items():
   p=Path(target)
   if p.exists():continue
   safe(p);p.parent.mkdir(parents=True,exist_ok=True);j['created_files'].append(target);save(j)
   t=p.with_name(p.name+'.myvue-new');shutil.copyfile(b/'files'/target.lstrip('/'),t);t.chmod(0o755 if p.name=='bwrap' else 0o644);os.chown(t,0,0);os.replace(t,p)
  rt=Path(m['weasyprint'])
  if not rt.exists():
   j['created_weasyprint']=True;save(j);run(['/usr/bin/python3','-m','venv','--copies',str(rt)])
   run([str(rt/'bin/python'),'-m','pip','install','--no-index','--only-binary=:all:','--require-hashes','--find-links',str(b/'wheelhouse'),'-r',str(BASE/'weasyprint-70.0.requirements.lock')],env={'PATH':'/usr/bin:/bin','LANG':'C.UTF-8','PIP_CONFIG_FILE':'/dev/null'})
   if run([str(rt/'bin/python'),'-I','-c','import weasyprint;print(weasyprint.__version__)'],capture_output=True,text=True).stdout.strip()!='70.0':raise RuntimeError('Versione runtime differente')
   (rt/'.myvue-runtime.json').write_text(json.dumps({'weasyprint':'70.0','lock_sha256':sha(BASE/'weasyprint-70.0.requirements.lock')}))
  validate(True);j['state']='active';save(j);print('Runtime condiviso installato. Nessun HOST, servizio o configurazione OS modificato.')
 except BaseException:
  j['state']='failed';save(j);raise
if __name__=='__main__':main()
