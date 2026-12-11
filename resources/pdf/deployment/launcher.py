"""MyVueFramework trusted PDF launcher 0.2.0, 2026-12-09.
Root-owned; nessun setuid, sudo, shell, rete o argv Bubblewrap dal chiamante.
Config HOST immutabile /etc/myvue/pdf/<app>.json; operazioni chiuse.
"""
import os,sys,stat,json,re,hashlib,fcntl,tempfile,shutil,subprocess,time,signal,selectors,resource
from pathlib import Path
UUID=re.compile(r'^[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}$')
APP=re.compile(r'^[a-z][a-z0-9-]{0,30}$')
class Rejected(Exception):pass
def require(ok,reason):
 if not ok:raise Rejected(reason)
def label():
 return Path('/proc/self/attr/current').read_text().strip().split(' (')[0]
def trusted(path,kind=None):
 p=Path(path);require(p.is_absolute(),'absolute-path-required')
 for x in [*reversed(p.parents),p]:
  st=x.lstat();require(not stat.S_ISLNK(st.st_mode) and st.st_uid==0 and not st.st_mode&0o022,'untrusted-installation')
 if kind=='file':require(p.is_file(),'file-required')
 return p
def read_at(fd,name,limit,uid):
 require('/' not in name and name not in ('.','..'),'filename-invalid')
 f=os.open(name,os.O_RDONLY|os.O_NOFOLLOW|os.O_NONBLOCK|os.O_CLOEXEC,dir_fd=fd)
 try:
  st=os.fstat(f);require(stat.S_ISREG(st.st_mode) and st.st_nlink==1 and st.st_uid==uid and st.st_size<=limit,'input-invalid')
  data=b''
  while len(data)<=limit:
   chunk=os.read(f,min(65536,limit+1-len(data)))
   if not chunk:break
   data+=chunk
  require(len(data)<=limit,'input-budget');return data
 finally:os.close(f)
def directory_at(parent,name,uid):
 fd=os.open(name,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW|os.O_CLOEXEC,dir_fd=parent)
 st=os.fstat(fd);require(st.st_uid==uid and not st.st_mode&0o077,'private-directory-required');return fd
def write(path,data):
 fd=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW|os.O_CLOEXEC,0o600)
 try:
  with os.fdopen(fd,'wb') as stream:stream.write(data);stream.flush();os.fsync(stream.fileno())
 except:raise

def configuration(app):
 require(APP.fullmatch(app),'app-invalid');require(label()==f'myvue-{app}-pdf-launcher','launcher-profile-required')
 p=trusted('/etc/myvue/pdf/'+app+'.json','file');c=json.loads(p.read_bytes())
 require(hashlib.sha256(Path(__file__).read_bytes()).hexdigest()==c['launcher_script_sha256'],'launcher-changed')
 require(c['schema']==1 and c['app']==app and c['uid']==os.getuid() and os.getuid()!=0,'identity-denied')
 bwrap=trusted(c['bubblewrap'],'file');require(not bwrap.stat().st_mode&0o6000,'privileged-bubblewrap-denied')
 require(re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+',c.get('bubblewrap_version','')) and tuple(map(int,c['bubblewrap_version'].split('.'))) >= (0,12,0),'bubblewrap-security-update-required')
 require(not os.getxattr(bwrap,'security.capability') if 'security.capability' in os.listxattr(bwrap) else True,'file-capabilities-denied')
 require(hashlib.sha256(bwrap.read_bytes()).hexdigest()==c['bubblewrap_sha256'],'bubblewrap-changed')
 require(c['setup_profile']==f'myvue-{app}-pdf-setup' and c['runtime_profile']==f'myvue-{app}-pdf-runtime','profile-invalid')
 for k in ('runtime','renderer'):trusted(c[k])
 # Real runtime executable is validated independently: venv bin/python symlinks are intentional.
 exe=Path(c['runtime'])/'bin/python';trusted(exe.resolve(),'file')
 require(hashlib.sha256(Path(c['renderer']).read_bytes()).hexdigest()==c['renderer_sha256'],'renderer-changed')
 require(Path(c['runtime'],'pyvenv.cfg').is_file(),'runtime-invalid')
 seal=trusted(Path(c['runtime'],'.myvue-runtime.json'),'file');seal_data=json.loads(seal.read_text());require(seal_data.get('weasyprint')=='70.0' and seal_data.get('lock_sha256')==c['runtime_lock_sha256'],'runtime-unsealed')
 metadata=list(Path(c['runtime']).glob('lib/python*/site-packages/weasyprint-70.0.dist-info/METADATA'));require(len(metadata)==1 and '\nVersion: 70.0\n' in metadata[0].read_text(),'runtime-version')
 for d,dirs,files in os.walk(c['runtime']):
  for n in dirs+files:
   f=Path(d,n);st=f.lstat();require(st.st_uid==0 and (stat.S_ISLNK(st.st_mode) or not st.st_mode&0o022),'runtime-not-readonly')
   if f.is_symlink():trusted(f.resolve())
 for source,target in c['readonly_binds']:trusted(source)
 for source,expected_hash in c['native_sha256'].items():require(hashlib.sha256(Path(source).read_bytes()).hexdigest()==expected_hash,'native-library-changed')
 for k in ('submit','work','locks'):
  p=Path(c[k]);require(p.is_absolute() and p.resolve()==p and p.is_dir(),'storage-invalid')
  st=p.stat();require(st.st_uid==c['uid'] and st.st_mode&0o077==0,'storage-permissions')
 require(c['work']!=c['submit'] and not c['work'].startswith(c['submit']+'/'),'storage-overlap')
 require(shutil.rmtree.avoids_symlink_attacks,'safe-cleanup-required')
 return c

def locked(c,uid):
 p=Path(c['locks'],uid+'.lock');fd=os.open(p,os.O_RDWR|os.O_CREAT|os.O_NOFOLLOW|os.O_CLOEXEC,0o600);s=os.fstat(fd)
 require(s.st_uid==c['uid'] and stat.S_ISREG(s.st_mode) and s.st_nlink==1,'lock-invalid')
 try:fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
 except BlockingIOError:os.close(fd);raise Rejected('operation-running')
 return fd

def snapshot(c,job,work):
 parent=os.open(c['submit'],os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW|os.O_CLOEXEC);fd=None;rf=None
 try:
  fd=directory_at(parent,job,c['uid']);html=read_at(fd,'input.html',c['html_bytes'],c['uid']);raw=read_at(fd,'manifest.json',524288,c['uid']);m=json.loads(raw)
  require(set(m)=={'resources','limits'} and isinstance(m['resources'],dict) and len(m['resources'])<=256,'manifest-invalid')
  limits=m['limits'];require(set(limits)=={'cpu','memory','output','pixels'},'limits-invalid')
  maxima={'cpu':c['cpu_seconds'],'memory':c['memory_bytes'],'output':c['pdf_bytes'],'pixels':c['image_pixels']}
  require(all(type(limits[k]) is int and 0<limits[k]<=maxima[k] for k in maxima),'limits-invalid')
  res=Path(work,'resources');res.mkdir(mode=0o700);rf=directory_at(fd,'resources',c['uid']);total=0
  for key,item in m['resources'].items():
   require(re.fullmatch(r'[A-Za-z0-9_-]{1,100}',key) and isinstance(item,dict),'resource-invalid')
   name=item.get('filename','');require(re.fullmatch(r'[a-f0-9]{64}\.(ttf|png|jpg)',name),'resource-invalid')
   require(set(item)=={'filename','bytes','sha256','mime'},'resource-fields')
   require(item.get('mime') in ('font/ttf','application/x-font-ttf','application/x-font-sfnt','font/sfnt','application/font-sfnt','image/png','image/jpeg'),'resource-mime')
   data=read_at(rf,name,c['asset_bytes'],c['uid']);total+=len(data)
   require(total<=c['resource_bytes'] and type(item.get('bytes')) is int and len(data)==item['bytes'] and hashlib.sha256(data).hexdigest()==item.get('sha256') and name.startswith(item['sha256']+'.'),'resource-integrity')
   if not (res/name).exists():write(res/name,data)
  write(Path(work,'input.html'),html);write(Path(work,'manifest.json'),json.dumps(m,separators=(',',':')).encode())
  write(Path(work,'fonts.conf'),b'<?xml version="1.0"?><fontconfig><dir>/job/resources</dir><cachedir>/job/cache</cachedir></fontconfig>')
  for name in ('cache','home'):Path(work,name).mkdir(mode=0o700)
  return fd # Keep the actual input directory pinned; never re-resolve output paths.
 except:
  if fd is not None:os.close(fd)
  raise
 finally:
  if rf is not None:os.close(rf)
  os.close(parent)

def command(c,work):
 args=[c['bubblewrap'],'--unshare-all','--unshare-user','--disable-userns','--new-session','--die-with-parent','--clearenv','--cap-drop','ALL']
 # No /usr bind: only root-managed interpreter, standard library and native data.
 for source,target in c['readonly_binds']:args+=['--ro-bind',source,target]
 args+=['--proc','/proc','--dev','/dev','--ro-bind',c['runtime'],'/runtime','--ro-bind',c['renderer'],'/render.py','--bind',str(work),'/job','--chdir','/job']
 env={'PATH':'/runtime/bin:/usr/bin','FONTCONFIG_FILE':'/job/fonts.conf','HOME':'/job/home','TMPDIR':'/job/cache','XDG_CACHE_HOME':'/job/cache','PYTHONDONTWRITEBYTECODE':'1','PYTHONNOUSERSITE':'1','LANG':'C.UTF-8','MYVUE_PDF_EXPECTED_PROFILE':c['runtime_profile']}
 for k,v in env.items():args+=['--setenv',k,v]
 return args+['/runtime/bin/python','-I','/render.py']

def wait_process(c,args):
 p=subprocess.Popen(args,stdin=subprocess.DEVNULL,stdout=subprocess.DEVNULL,stderr=subprocess.PIPE,env={'PATH':'/usr/bin:/bin','LANG':'C.UTF-8'},start_new_session=True,close_fds=True)
 deadline=time.monotonic()+c['timeout'];data=b'';s=selectors.DefaultSelector();s.register(p.stderr,selectors.EVENT_READ)
 try:
  while p.poll() is None:
   require(time.monotonic()<deadline,'render-timeout')
   for key,_ in s.select(min(.2,max(0,deadline-time.monotonic()))):
    chunk=os.read(key.fileobj.fileno(),4096)
    if not chunk:s.unregister(key.fileobj);continue
    data+=chunk;require(len(data)<=65536,'renderer-log-budget')
  require(p.returncode==0,'render-failed')
 finally:
  if p.poll() is None:
   os.killpg(p.pid,signal.SIGKILL);p.wait()
  s.close();p.stderr.close()

def deliver(c,work,fd):
 wf=os.open(work,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW|os.O_CLOEXEC)
 try:
  created=[]
  pdf=read_at(wf,'artifact.pdf',c['pdf_bytes'],c['uid']);result=read_at(wf,'result.json',65536,c['uid']);r=json.loads(result)
  require(pdf.startswith(b'%PDF-') and len(pdf)>=100 and r.get('version')=='70.0' and type(r.get('pages')) is int and r['pages']>0 and r.get('confinement',{}).get('verified') is True,'artifact-invalid')
  # Fixed basenames, pinned directory, exclusive output. No receipt/key is read by this launcher.
  for name,data in [('artifact.pdf',pdf),('result.json',result)]:
   out=os.open(name,os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW|os.O_CLOEXEC,0o600,dir_fd=fd)
   created.append(name)
   with os.fdopen(out,'wb') as stream:stream.write(data);stream.flush();os.fsync(stream.fileno())
 except:
  for name in locals().get('created',[]):
   try:os.unlink(name,dir_fd=fd)
   except FileNotFoundError:pass
  raise
 finally:os.close(wf)

def render(c,job):
 require(UUID.fullmatch(job),'job-invalid');lock=locked(c,job);work=None;fd=None
 try:
  work=Path(tempfile.mkdtemp(prefix=job+'.',dir=c['work']));write(work/'launcher.json',json.dumps({'job':job,'created':time.time()}).encode());fd=snapshot(c,job,work)
  # Immutable hard limits inherited by Bubblewrap; renderer can only reduce them.
  resource.setrlimit(resource.RLIMIT_CORE,(0,0));resource.setrlimit(resource.RLIMIT_FSIZE,(c['pdf_bytes'],c['pdf_bytes']))
  wait_process(c,command(c,work));deliver(c,work,fd)
 finally:
  if fd is not None:os.close(fd)
  if work is not None:shutil.rmtree(work)
  os.close(lock)

def cleanup(c):
 n=0
 for d in Path(c['work']).iterdir():
  if not d.is_dir() or d.is_symlink() or not re.fullmatch(r'[0-9a-fA-F-]{36}\.[A-Za-z0-9_-]+',d.name):continue
  job=d.name[:36]
  if not UUID.fullmatch(job) or d.stat().st_uid!=c['uid'] or time.time()-d.stat().st_mtime<c['cleanup_after']:continue
  try:lock=locked(c,job)
  except Rejected:continue
  try:
   marker=d/'launcher.json'
   if marker.is_symlink() or not marker.is_file():continue
   info=json.loads(marker.read_text())
   if info.get('job')!=job:continue
   shutil.rmtree(d);n+=1
  finally:os.close(lock)
 return n

def main():
 require(len(sys.argv) in (4,5) and sys.argv[1]=='--app','arguments-denied');app=sys.argv[2];op=sys.argv[3]
 require(op in ('--check','--render','--cleanup') and len(sys.argv)==(5 if op=='--render' else 4),'arguments-denied');c=configuration(app)
 if op=='--check':
  print(json.dumps({'schema':1,'ready':True,'app':app,'uid':os.getuid(),'profile':label(),'runtime':'70.0','root_managed':True,'per_job_snapshot':True,'runtime_profile':c['runtime_profile'],'renderer_sha256':c['renderer_sha256'],'launcher_sha256':c['launcher_script_sha256'],'launcher_version':'0.2.0'}))
 elif op=='--cleanup':print(json.dumps({'removed':cleanup(c)}))
 else:render(c,sys.argv[4])
if __name__=='__main__':
 try:main()
 except BaseException as e:
  print(str(e) if isinstance(e,Rejected) else 'launcher-failed',file=sys.stderr);sys.exit(1)
