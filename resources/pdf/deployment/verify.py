#!/usr/bin/env python3
"""MyVueFramework PDF isolation verification 0.2.0, 2026-12-09.
Operatore amministrativo: soli canary sintetici, FastCGI locale e Queue nativa.
Nessun login, sessione inventata, opera personale o migration.
"""
import argparse,os,json,subprocess,pwd,socket,struct,time,uuid,importlib.util,tempfile,shutil
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--bundle',required=True);a=p.parse_args()
if os.geteuid()!=0:raise SystemExit('Verifica effettiva da eseguire manualmente con sudo dopo apply.')
b=Path(a.bundle).resolve();m=json.loads((b/'deployment.json').read_text());app=m['app'];unit='myvue-'+app;u=pwd.getpwnam(m['account']);host=Path(m['host']);out={'scope':'Verifica mirata infrastruttura; nessuna qualificazione generale','checks':{}}
def check(name,ok,details=None):
 out['checks'][name]={'ok':bool(ok),'details':details}
 print(('OK ' if ok else 'FAIL ')+name,flush=True)
def as_user(user,args):return subprocess.run(['/usr/sbin/runuser','-u',user,'--',*args],capture_output=True,text=True,timeout=140)
def record(kind,data):
 return struct.pack('!BBHHBB',1,kind,1,len(data),0,0)+data
def param(k,v):
 k=k.encode();v=v.encode();size=lambda n:bytes([n]) if n<128 else struct.pack('!I',n|0x80000000)
 return size(len(k))+size(len(v))+k+v
def exact(s,n):
 data=b''
 while len(data)<n:
  x=s.recv(n-len(data))
  if not x:raise RuntimeError('FastCGI risposta incompleta')
  data+=x
 return data
def fcgi(path):
 with socket.socket(socket.AF_UNIX) as s:
  s.settimeout(120);s.connect('/run/'+unit+'/php-fpm.sock');s.sendall(record(1,struct.pack('!HB5x',1,0)))
  params={'SCRIPT_FILENAME':str(path),'SCRIPT_NAME':'/__operator_probe.php','REQUEST_METHOD':'GET','SERVER_PROTOCOL':'HTTP/1.1','SERVER_NAME':'localhost','REMOTE_ADDR':'127.0.0.1','DOCUMENT_ROOT':str(host/'public'),'CONTENT_LENGTH':'0'}
  s.sendall(record(4,b''.join(param(k,v) for k,v in params.items()))+record(4,b'')+record(5,b''));body=b''
  while True:
   version,kind,request,length,padding,_=struct.unpack('!BBHHBB',exact(s,8));data=exact(s,length);exact(s,padding)
   if kind==6:body+=data
   if len(body)>1048576:raise RuntimeError('FastCGI output oltre budget')
   if kind==3:break
  payload=body.split(b'\r\n\r\n',1)[-1];return json.loads(payload)
def php_string(x):return "'"+str(x).replace('\\','\\\\').replace("'","\\'")+"'"
try:
 # DAC is tested even without the protection of the other application's AppArmor label.
 for name,path in [('other-app-submit',host/'storage/app/private/myvue/pdf'),('other-app-work',Path('/var/lib/myvue')/app/'renderer-jobs'),('other-app-launcher',Path('/usr/local/libexec/myvue/pdf')/app)]:
  r=as_user('www-data',['/usr/bin/test','-r',str(path)]);check(name,r.returncode!=0)
 identity=as_user('www-data',['/usr/bin/php'+m['php_version'],'-r',f'echo posix_setuid({u.pw_uid}) ? "changed" : "denied";']);check('other-app-identity',identity.stdout=='denied')
 r=as_user('www-data',['/usr/bin/aa-exec','-p','php-fpm','--','/usr/bin/php'+m['php_version'],'-r',f'$s=@stream_socket_client("unix:///run/{unit}/php-fpm.sock",$e,$m,1);echo $s?"connected":"denied";']);check('other-app-fastcgi',r.returncode==0 and r.stdout=='denied',{'exit':r.returncode,'result':r.stdout[:100]})
 args=as_user(m['account'],['/usr/bin/aa-exec','-p',unit+'-worker','--','/usr/local/libexec/myvue/pdf/'+app,'--render','../../etc/passwd']);check('arbitrary-launcher-argument',args.returncode!=0)
 r=as_user(m['account'],['/usr/bin/aa-exec','-p',unit+'-worker','--',m['bubblewrap'],'--version']);check('direct-bubblewrap-denied',r.returncode!=0)
 # Two overlapping payloads in the actual runtime label, using ONLY synthetic canaries.
 c=json.loads(Path('/etc/myvue/pdf',app+'.json').read_text());source=Path('/usr/local/lib/myvue/pdf/launchers',c['launcher_script_sha256']+'.py')
 spec=importlib.util.spec_from_file_location('trusted_launcher',source);L=importlib.util.module_from_spec(spec);spec.loader.exec_module(L)
 canaries=[];processes=[]
 try:
  for marker in ['A','B']:
   w=Path(tempfile.mkdtemp(prefix=str(uuid.uuid4())+'.',dir=c['work']));canaries.append(w);os.chown(w,u.pw_uid,u.pw_gid);w.chmod(0o700)
   (w/'input.html').write_text(marker);os.chown(w/'input.html',u.pw_uid,u.pw_gid);(w/'input.html').chmod(0o600)
   payload="import os,json,socket,time;from pathlib import Path;data={'marker':Path('/job/input.html').read_text(),'uid':os.getuid(),'host_absent':not Path('/var/www').exists(),'oldroot_absent':not Path('/oldroot').exists(),'sibling_absent':not Path("+repr(str(Path(c['work'])))+").exists(),'secret_env_absent':'SYNTHETIC_SECRET' not in os.environ,'label':Path('/proc/self/attr/current').read_text().strip()};"+"\nfor name,family in [('inet',socket.AF_INET),('unix',socket.AF_UNIX)]:\n try:s=socket.socket(family);s.close();data[name+'_denied']=False\n except PermissionError:data[name+'_denied']=True\ntime.sleep(.25);print(json.dumps(data))"
   args=L.command(c,w)[:-3]+['/runtime/bin/python','-I','-c',payload]
   processes.append(subprocess.Popen(['/usr/sbin/runuser','-u',m['account'],'--','/usr/bin/aa-exec','-p',unit+'-pdf-setup','--',*args],stdout=subprocess.PIPE,stderr=subprocess.PIPE,env={'PATH':'/usr/bin:/bin','LANG':'C.UTF-8','SYNTHETIC_SECRET':'synthetic-only'}))
  for marker,process in zip(['A','B'],processes):
   stdout,stderr=process.communicate(timeout=20);result=json.loads(stdout) if process.returncode==0 else {'failed':True,'exit':process.returncode}
   check('runtime-private-job-'+marker,result.get('marker')==marker and result.get('uid')==u.pw_uid and all(result.get(k) is True for k in ['host_absent','oldroot_absent','sibling_absent','secret_env_absent','inet_denied','unix_denied']) and c['runtime_profile'] in result.get('label',''),result)
  slow=L.command(c,canaries[0])[:-3]+['/runtime/bin/python','-I','-c','import time;time.sleep(5)'];short=dict(c,timeout=.25)
  try:L.wait_process(short,['/usr/sbin/runuser','-u',m['account'],'--','/usr/bin/aa-exec','-p',unit+'-pdf-setup','--',*slow]);check('runtime-timeout',False)
  except L.Rejected as e:check('runtime-timeout',str(e)=='render-timeout')
 finally:
  for process in processes:
   if process.poll() is None:process.kill();process.wait()
  for w in canaries:shutil.rmtree(w)
 cleanup=as_user(m['account'],['/usr/bin/aa-exec','-p',unit+'-worker','--','/usr/local/libexec/myvue/pdf/'+app,'--cleanup']);check('trusted-cleanup',cleanup.returncode==0)
 # Root-managed, transient PHP script OUTSIDE DocumentRoot; only synthetic self-check.
 token=uuid.uuid4().hex;probe_dir=Path('/usr/local/lib/myvue/pdf/probes');probe_dir.mkdir(mode=0o755,exist_ok=True);probe=probe_dir/(app+'-'+token+'.php')
 report=host/'storage/app/private/myvue/pdf-diagnostics'/('queue-'+token+'.json')
 code='<?php\nrequire '+php_string(host/'vendor/autoload.php')+'; $app=require '+php_string(host/'bootstrap/app.php')+'; $app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();\n'
 if m.get('worker',True):code+='$queue=config("queue.connections.".'+php_string(m.get('queue_connection','myvue-pdf'))+');if(!is_array($queue)||!in_array($queue["driver"]??null,["database","redis"])||($queue["retry_after"]??0)<=120){header("Content-Type: application/json");echo json_encode(["ready"=>false,"reason"=>"queue-configuration-required"]);exit;}\n'
 code+='$report='+php_string(report)+'; $inline=app(\\MyVueFramework\\Pdf\\PdfService::class)->inspect(true);\n'
 if m.get('worker',True):code+='\\Illuminate\\Support\\Facades\\Queue::connection('+php_string(m.get('queue_connection','myvue-pdf'))+')->push(static function() use($report){$result=app(\\MyVueFramework\\Pdf\\PdfService::class)->inspect(true);if(!is_dir(dirname($report)))mkdir(dirname($report),0700,true);file_put_contents($report,json_encode($result),LOCK_EX);chmod($report,0600);},null,'+php_string(m.get('queue_name','myvue-pdf'))+');\n'
 code+='header("Content-Type: application/json");echo json_encode($inline);'
 probe.write_text(code);os.chown(probe,0,u.pw_gid);probe.chmod(0o640)
 try:
  result=fcgi(probe);check('php-fpm-pdf',result.get('ready') is True and result.get('deployment',{}).get('verified') is True and result.get('self_check',{}).get('pages',0)>0,result)
  deadline=time.monotonic()+(130 if m.get('worker',True) else 0)
  while not report.exists() and time.monotonic()<deadline:time.sleep(.5)
  result=json.loads(report.read_text()) if report.exists() else {'ready':False,'reason':'worker-report-not-observed'}
  if m.get('worker',True):check('laravel-worker-pdf',result.get('ready') is True and result.get('deployment',{}).get('verified') is True and result.get('self_check',{}).get('pages',0)>0,result)
 finally:probe.unlink(missing_ok=True);report.unlink(missing_ok=True)
finally:
 (b/'verification-root.json').write_text(json.dumps(out,indent=2));os.chown(b/'verification-root.json',0,b.stat().st_gid);(b/'verification-root.json').chmod(0o640)
if not all(v['ok'] for v in out['checks'].values()):raise SystemExit('Verifica non completata: non dichiarare l’isolamento operativo.')
print('Verifiche mirate concluse nel contesto attivato. Non è una qualificazione generale del framework.')
