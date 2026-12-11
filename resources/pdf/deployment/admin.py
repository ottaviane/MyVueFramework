#!/usr/bin/env python3
"""MyVueFramework PDF admin deployment 0.2.0, 2026-12-09.
SOLO esecuzione amministrativa manuale. Preflight/apply/rollback con journal.
Nessun database ripristinato, nessun servizio HOST condiviso fermato.
"""
import argparse,os,sys,json,hashlib,subprocess,shutil,pwd,grp,stat,time,sqlite3,re
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('operation',choices=['dry-run','preflight','apply','status','verify','rollback']);p.add_argument('--bundle',required=True);p.add_argument('--phase',choices=['host','runtime'],default='host');a=p.parse_args()
if a.phase=='runtime':
 import importlib.util
 spec=importlib.util.spec_from_file_location('pdf_shared_deployment',Path(__file__).with_name('shared.py'));module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module);module.main(a.operation,a.bundle);sys.exit(0)
if a.operation in ('dry-run','status'):
 b=Path(a.bundle).resolve();m=json.loads((b/'deployment.json').read_text());print(json.dumps({'phase':'host','app':m['app'],'worker':m.get('worker',True),'bubblewrap':m['bubblewrap'],'state':json.loads((b/'admin-journal.json').read_text())['state'] if (b/'admin-journal.json').exists() else 'not-applied','planned_files':list(m['files']) if a.operation=='dry-run' else []},indent=2));sys.exit(0)
if a.operation=='verify':
 import runpy
 sys.argv=[str(Path(__file__).with_name('verify.py')),'--bundle',a.bundle];runpy.run_path(sys.argv[0],run_name='__main__');sys.exit(0)
if os.geteuid()!=0:sys.exit('Usare sudo esclusivamente dal proprio terminale. Nessuna modifica eseguita.')
os.umask(0o022)
b=Path(a.bundle).resolve();m=json.loads((b/'deployment.json').read_text());app=m['app'];account=m['account'];host=Path(m['host']);journal=b/'admin-journal.json';files=b/'files';unit='myvue-'+app

def run(args,**kw):return subprocess.run(args,check=True,**kw)
def digest(path):return hashlib.sha256(Path(path).read_bytes()).hexdigest()
def save(j):
 tmp=journal.with_suffix('.tmp');tmp.write_text(json.dumps(j,indent=2));tmp.chmod(0o600);os.replace(tmp,journal)
def peer_check():
 # Current topology: Apache is unconfined; no unconfined www-data PHP/application
 # process may share that identity. Refuse ambiguous existing peers, never relax labels.
 for d in Path('/proc').iterdir():
  if not d.name.isdigit():continue
  try:
   status=dict(line.split(':',1) for line in (d/'status').read_text().splitlines() if ':' in line)
   if status['Uid'].split()[0]!='33':continue
   name=status['Name'].strip();label=(d/'attr/current').read_text().strip().split(' (')[0]
   if name=='apache2' and label!=m.get('apache_peer','unconfined'):raise RuntimeError('Label Apache diversa da quella prevista')
   if label==m.get('apache_peer','unconfined') and name not in ('apache2',):raise RuntimeError('Peer www-data non confinato: '+name+'; configurare un peer Apache distinto prima di applicare.')
  except (FileNotFoundError,ProcessLookupError,PermissionError):continue

def preflight(repeat=False):
 if m.get('schema')!=1 or not re.fullmatch(r'[a-z][a-z0-9-]{0,20}',app):raise RuntimeError('Manifest non valido')
 if str(host)!=str(host.resolve()) or not (host/'artisan').is_file():raise RuntimeError('HOST non valido')
 for name,expected in m['files'].items():
  if digest(files/name.lstrip('/'))!=expected['sha256']:raise RuntimeError('Materiale cambiato: '+name)
 for name,expected in m['package_sources'].items():
  if digest(name)!=expected:raise RuntimeError('Sorgente framework cambiato: rigenerare il bundle')
 for name,expected in m['protected'].items():
  if digest(name)!=expected:raise RuntimeError('Profilo condiviso cambiato: rigenerare il confronto, nessuna modifica applicata')
 if not repeat:
  for name,expected in m['sources'].items():
   if digest(name)!=expected:raise RuntimeError('File HOST cambiato: '+name)
 for binary in ['/usr/sbin/apparmor_parser','/usr/sbin/php-fpm'+m['php_version'],'/usr/bin/php'+m['php_version'],'/usr/sbin/apache2ctl','/usr/bin/setfacl','/usr/bin/getfacl',m['bubblewrap']]:
  if not Path(binary).exists():raise RuntimeError('Prerequisito mancante: '+binary)
 bc=json.loads((files/'etc/myvue/pdf'/(app+'.json')).read_text())
 bp=Path(m['bubblewrap'])
 if not bp.is_absolute() or bp.is_symlink() or str(bp.resolve())!=str(bp):raise RuntimeError('Bubblewrap assoluto senza symlink richiesto')
 for ancestor in [*bp.parents,bp]:
  st=ancestor.stat()
  if ancestor.is_symlink() or st.st_uid!=0 or st.st_mode&0o022:raise RuntimeError('Percorso Bubblewrap non root-managed')
 bst=bp.stat()
 if 'security.capability' in os.listxattr(bp):raise RuntimeError('Capability persistenti vietate')
 if bst.st_uid!=0 or bst.st_mode&0o6022:raise RuntimeError('Bubblewrap deve essere root-managed e senza setuid/setgid')
 bv=run([str(bp),'--version'],capture_output=True,text=True).stdout.strip().split()[-1]
 if not re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+',bv) or tuple(map(int,bv.split('.'))) < (0,12,0):raise RuntimeError('Bubblewrap >= 0.12.0 richiesto: CVE-2026-87766. Nessuna installazione automatica; aggiornare con procedura amministrativa approvata e rigenerare il bundle.')
 bc=json.loads((files/'etc/myvue/pdf'/ (app+'.json')).read_text())
 if digest(bp)!=bc['bubblewrap_sha256'] or bv!=bc['bubblewrap_version']:raise RuntimeError('Bubblewrap cambiato: rigenerare il bundle')
 if (host/'bootstrap/cache/config.php').exists():raise RuntimeError('Configurazione Laravel in cache: rimuoverla manualmente prima di applicare, conservandone copia.')
 for name in m['files']:
  target=Path(name)
  if not repeat and target.exists() and name not in m['sources']:
   shared=any(name.startswith(prefix) for prefix in ['/usr/local/lib/myvue/pdf/','/usr/local/share/myvue/pdf/','/opt/myvue/pdf/'])
   if not shared or target.is_symlink() or digest(target)!=m['files'][name]['sha256']:raise RuntimeError('Target preesistente non adottabile: '+name)
 runtime=Path(m['runtime'])
 if runtime.exists() and not (runtime/'.myvue-runtime.json').is_file():raise RuntimeError('Runtime preesistente privo di sigillo: riesame manuale')
 labels=Path('/sys/kernel/security/apparmor/profiles').read_text().splitlines()
 if not repeat and any(line.startswith(unit+'-') for line in labels):raise RuntimeError('Label AppArmor già presente senza journal attivo')
 peer_check()
 if Path('/sys/module/apparmor/parameters/enabled').read_text().strip()!='Y':raise RuntimeError('AppArmor obbligatorio non attivo')
 for relative in ['storage','bootstrap/cache','database','.env']:
  if (host/relative).is_symlink():raise RuntimeError('Radice HOST symlink rifiutata')
 run(['/usr/sbin/apparmor_parser','-Q','-T','-I','/etc/apparmor.d',str(files/'etc/apparmor.d'/unit)])
 run(['/usr/sbin/apache2ctl','configtest'])
 runtime=Path(m['runtime'])
 seal=runtime/'.myvue-runtime.json'
 if not seal.is_file():raise RuntimeError('Runtime condiviso non installato: completare prima --phase runtime')
 expected_lock=digest(Path(m['package'])/'resources/pdf/runtime/requirements.lock')
 if json.loads(seal.read_text()).get('lock_sha256')!=expected_lock:raise RuntimeError('Sigillo runtime incompatibile')
 for x in [runtime,*runtime.rglob('*')]:
  st=x.lstat()
  if st.st_uid!=0 or (not x.is_symlink() and st.st_mode&0o022):raise RuntimeError('Runtime condiviso non root-managed/readonly')
 for name in ['DejaVuSans.ttf','DejaVuSans-Bold.ttf','DejaVuSerif.ttf','DejaVuSansMono.ttf']:
  font=Path('/opt/myvue/pdf/fonts')/name
  if not font.is_file() or font.is_symlink() or font.stat().st_uid!=0 or font.stat().st_mode&0o022:raise RuntimeError('Font condivisi non installati/root-managed')
 print('Preflight OK; verifica kernel effettiva soltanto dopo attivazione.')

def restore(j):
 # Do not overwrite changes made after this deployment.
 for r in j['files']:
  if Path(r['path']).exists() and digest(r['path']) not in [r['installed'],r.get('old_sha256')]:raise RuntimeError('Rollback bloccato: personalizzazione successiva '+r['path'])
 for suffix in ['worker.service','fpm.service','pdf-cleanup.timer']:
  name=unit+'-'+suffix
  if any(r['path']=='/etc/systemd/system/'+name for r in j['files']):subprocess.run(['/usr/bin/systemctl','disable','--now',name],check=False)
 for r in reversed(j['files']):
  pth=Path(r['path'])
  if r['old']:
   shutil.copy2(r['old'],pth);os.chmod(pth,r['mode']);os.chown(pth,r['uid'],r['gid'])
  else:
   if not any(str(pth).startswith(prefix) for prefix in ['/usr/local/lib/myvue/pdf/','/usr/local/share/myvue/pdf/','/opt/myvue/pdf/']):pth.unlink(missing_ok=True)
 # ACL dump restores owner, group, modes and named ACLs of existing HOST paths.
 if j.get('acl'):run(['/usr/bin/setfacl','--restore='+j['acl']])
 # Only own profiles, never /etc/apparmor.d/php-fpm.
 if j.get('profile_attempted'):
  subprocess.run(['/usr/sbin/apparmor_parser','-R',j['profile_copy']],check=False)
 run(['/usr/bin/systemctl','daemon-reload']);run(['/usr/sbin/apache2ctl','configtest']);run(['/usr/bin/systemctl','reload','apache2'])
 if j.get('new_runtime'):
  r=Path(j['new_runtime'])
  if r.exists() and not (r/'.myvue-runtime.json').exists():shutil.move(str(r),str(Path(j['backup'])/'runtime-incomplete'))
 j['state']='rolled-back';save(j)
 print('Rollback concluso. Database non ripristinato; identità e runtime readonly conservati per evitare riuso UID/danni ad altri HOST.')

if a.operation=='rollback':
 if not journal.exists():sys.exit('Nessun journal: nessuna modifica.')
 j=json.loads(journal.read_text());restore(j);sys.exit(0)
old=json.loads(journal.read_text()) if journal.exists() else None
if old and old['state']=='active':
 for r in old['files']:
  if not Path(r['path']).is_file() or digest(r['path'])!=r['installed']:sys.exit('Installazione modificata: riesame manuale, nessuna sovrascrittura.')
 preflight(True);print('UNCHANGED: distribuzione già applicata.');sys.exit(0)
if old and old['state'] not in ('rolled-back',):sys.exit('Journal interrotto: usare rollback prima di una nuova applicazione.')
preflight()
if a.operation=='preflight':sys.exit(0)
backup=Path('/var/backups/myvue')/app/str(time.time_ns());backup.mkdir(parents=True,mode=0o700);os.chmod(backup,0o700)
j={'state':'preparing','backup':str(backup),'files':[],'acl':None,'profile_loaded':False,'profile_copy':str(backup/'profile.loaded'),'shared_profile_sha256':digest('/etc/apparmor.d/local/php-fpm')};save(j)
try:
 # Consistent SQLite backup, never a migration or automatic restore.
 db=host/'database/database.sqlite'
 if db.is_file():
  src=sqlite3.connect('file:'+str(db)+'?mode=ro',uri=True);dst=sqlite3.connect(backup/'database.sqlite');src.backup(dst);dst.close();src.close();os.chmod(backup/'database.sqlite',0o600)
 try:u=pwd.getpwnam(account)
 except KeyError:
  run(['/usr/sbin/useradd','--system','--user-group','--no-create-home','--home-dir','/nonexistent','--shell','/usr/sbin/nologin',account]);u=pwd.getpwnam(account)
 if u.pw_uid<=0 or u.pw_uid==33 or u.pw_uid>=1000 or u.pw_shell!='/usr/sbin/nologin' or u.pw_dir!='/nonexistent' or grp.getgrgid(u.pw_gid).gr_name!=account or any(g.gr_name not in [account,'myvue-pdf-pool'] and account in g.gr_mem for g in grp.getgrall()):raise RuntimeError('Identità esistente incompatibile')
 try:g=grp.getgrnam('myvue-pdf-pool')
 except KeyError:run(['/usr/sbin/groupadd','--system','myvue-pdf-pool']);g=grp.getgrnam('myvue-pdf-pool')
 run(['/usr/sbin/usermod','-a','-G','myvue-pdf-pool',account])
 # Preserve permissions before narrowing only Tester runtime paths and .env.
 acl=backup/'host.acl';roots=[host/'storage',host/'bootstrap/cache',host/'database',host/'.env']
 with acl.open('wb') as out:run(['/usr/bin/getfacl','-R','-p',*[str(x) for x in roots]],stdout=out)
 j['acl']=str(acl);save(j)
 for root in roots:
  entries=[root]+list(root.rglob('*')) if root.is_dir() else [root]
  for x in entries:
   # Old venv is historical and not reused; do not recurse/chown it or follow symlinks.
   if 'pdf-runtime' in x.parts or x.is_symlink():continue
   os.chown(x,u.pw_uid,u.pw_gid);os.chmod(x,0o700 if x.is_dir() else 0o600)
   run(['/usr/bin/setfacl','-b',str(x)],stdout=subprocess.DEVNULL)
   if x.is_dir():run(['/usr/bin/setfacl','-k',str(x)],stdout=subprocess.DEVNULL)
   if x==host/'storage/app/private/myvue/pdf' or (host/'storage/app/private/myvue/pdf') in x.parents:continue
   if m['developer_uid']==0:continue
   run(['/usr/bin/setfacl','-m',('u:'+str(m['developer_uid'])+':rwx' if x.is_dir() else 'u:'+str(m['developer_uid'])+':rw-'),str(x)],stdout=subprocess.DEVNULL)
 # Apache can only traverse to static public storage. .env/private/database remain inaccessible.
 public=host/'storage/app/public'
 if public.exists():
  for x in [host/'storage',host/'storage/app',public]+list(public.rglob('*')):
   if x.is_symlink():raise RuntimeError('Symlink storage pubblico: riesame manuale richiesto')
   run(['/usr/bin/setfacl','-m','u:www-data:'+('r-x' if x.is_dir() else 'r--'),str(x)],stdout=subprocess.DEVNULL)
 for d in [Path('/var/lib/myvue')/app,Path('/var/lib/myvue')/app/'renderer-jobs',Path('/var/lib/myvue')/app/'renderer-locks']:
  d.mkdir(parents=True,exist_ok=True);os.chown(d,u.pw_uid,u.pw_gid);os.chmod(d,0o700)
 pool=Path('/var/lib/myvue/pdf-pool');pool.mkdir(exist_ok=True,parents=True);os.chmod(pool,0o755)
 slot=pool/'renderer-slot.0';slot.touch(exist_ok=True);os.chown(slot,0,g.gr_gid);os.chmod(slot,0o660)
 for name,meta in m['files'].items():
  target=Path(name);source=files/name.lstrip('/');data=source.read_bytes();mode=int(meta['mode'],8)
  if mode&0o6000:raise RuntimeError('Setuid/setgid vietati nel deployment')
  if name.endswith('/'+app+'.json'):data=data.replace(b'"@UID@"',str(u.pw_uid).encode())
  previous={'path':name,'old':None,'mode':0,'uid':0,'gid':0,'installed':hashlib.sha256(data).hexdigest(),'old_sha256':None}
  if target.exists():
   if target.is_symlink():raise RuntimeError('Target symlink rifiutato: '+name)
   if name not in m['sources']:
    st=target.stat()
    if any(name.startswith(prefix) for prefix in ['/usr/local/lib/myvue/pdf/','/usr/local/share/myvue/pdf/','/opt/myvue/pdf/']) and st.st_uid==0 and not st.st_mode&0o022 and digest(target)==hashlib.sha256(data).hexdigest():continue
    raise RuntimeError('File di sistema preesistente non previsto: '+name)
   st=target.stat();saved=backup/('file-'+str(len(j['files'])));shutil.copy2(target,saved);previous.update(old=str(saved),old_sha256=digest(target),mode=stat.S_IMODE(st.st_mode),uid=st.st_uid,gid=st.st_gid)
  target.parent.mkdir(parents=True,exist_ok=True)
  j['files'].append(previous);save(j)
  temp=target.with_name(target.name+'.myvue-new');temp.write_bytes(data);os.chmod(temp,mode);os.chown(temp,0,u.pw_gid if (name.startswith('/etc/myvue/pdf/') or name.startswith('/usr/local/libexec/') or name.startswith(str(host/'config')+'/')) else 0);os.replace(temp,target);save(j)
  if name.startswith(str(host/'config')+'/') and m['developer_uid']:
   run(['/usr/bin/setfacl','-m','u:'+str(m['developer_uid'])+':r--',str(target)],stdout=subprocess.DEVNULL)
 profile=Path('/etc/apparmor.d')/unit;shutil.copy2(profile,j['profile_copy'])
 j['profile_attempted']=True;save(j)
 run(['/usr/sbin/apparmor_parser','-r',str(profile)]);j['profile_loaded']=True;save(j)
 run(['/usr/sbin/runuser','-u',account,'--','/usr/bin/aa-exec','-p',unit+'-fpm','--','/usr/sbin/php-fpm'+m['php_version'],'--test','--fpm-config','/etc/myvue/'+app+'/php-fpm.conf'])
 run(['/usr/bin/systemctl','daemon-reload'])
 run(['/usr/bin/systemctl','start',unit+'-fpm.service'])
 run(['/usr/bin/systemctl','is-active','--quiet',unit+'-fpm.service'])
 run(['/usr/sbin/apache2ctl','configtest']);run(['/usr/bin/systemctl','reload','apache2'])
 
 if m.get('worker',True):run(['/usr/bin/systemctl','start',unit+'-worker.service'])
 run(['/usr/bin/systemctl','enable',unit+'-fpm.service',unit+'-pdf-cleanup.timer',*([unit+'-worker.service'] if m.get('worker',True) else [])])
 run(['/usr/bin/systemctl','start',unit+'-pdf-cleanup.timer'])
 if digest('/etc/apparmor.d/local/php-fpm')!=j['shared_profile_sha256']:raise RuntimeError('Profilo condiviso cambiato: nessuna attestazione di isolamento')
 j['state']='active';save(j);print('Infrastruttura attivata; eseguire le verifiche di isolamento e PDF indicate nel dossier. Backup:',backup)
except BaseException:
 j['state']='failed';save(j)
 try:restore(j)
 except BaseException:print('Rollback incompleto: consultare journal e backup; non proseguire automaticamente.',file=sys.stderr)
 raise
