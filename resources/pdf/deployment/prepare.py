#!/usr/bin/env python3
"""MyVueFramework PDF deployment 0.2.0, 2026-12-09. Generatore non privilegiato.
Modello HOST parametrico; crea soltanto una cartella NUOVA di materiali ispezionabili.
"""
import argparse,sys,sysconfig,os,re,json,hashlib,subprocess,shutil
from pathlib import Path
if len(sys.argv)>1 and sys.argv[1]=='runtime':
 import runpy
 sys.argv=[sys.argv[0],*sys.argv[2:]]
 runpy.run_path(str(Path(__file__).with_name('shared.py')),run_name='__main__');sys.exit(0)
p=argparse.ArgumentParser();p.add_argument('--app');p.add_argument('--host-root',default=str(Path.cwd()));p.add_argument('--package-root',default=str(Path(__file__).resolve().parents[3]));p.add_argument('--vhost');p.add_argument('--fonts',default='/opt/myvue/pdf/fonts');p.add_argument('--output',required=True);p.add_argument('--apache-peer',default='unconfined');p.add_argument('--php-version',default='8.3');p.add_argument('--queue-connection',default='myvue-pdf');p.add_argument('--queue-name',default='myvue-pdf');p.add_argument('--bubblewrap',required=True);p.add_argument('--worker',action='store_true');a=p.parse_args()
a.app=a.app or re.sub('[^a-z0-9-]','-',Path(a.host_root).resolve().name.lower())
if not a.vhost:
 matches=[]
 for candidate in Path('/etc/apache2/sites-available').glob('*.conf'):
  if re.findall(r'^\s*DocumentRoot\s+([^\s]+)',candidate.read_text(),re.M)==[str(Path(a.host_root).resolve()/'public')]:matches.append(candidate)
 if len(matches)!=1:p.error('Vhost non univoco: specificare --vhost')
 a.vhost=str(matches[0])
bwrap=Path(a.bubblewrap)
if not bwrap.is_absolute() or bwrap.is_symlink() or not re.fullmatch(r'/[A-Za-z0-9_./-]+',str(bwrap)) or not bwrap.is_file():p.error('Bubblewrap richiede un percorso assoluto esplicito a un binario esistente, senza symlink')
if bwrap.stat().st_mode&0o6022 or 'security.capability' in os.listxattr(bwrap):p.error('Bubblewrap privilegiato o scrivibile: rifiutato')
if not re.fullmatch(r'[A-Za-z0-9_./-]+',a.apache_peer):p.error('Label Apache non valida')
if not re.fullmatch(r'8\.[3-9]',a.php_version) or not all(re.fullmatch(r'[A-Za-z0-9_.-]+',v) for v in [a.queue_connection,a.queue_name]):p.error('Versione PHP o coda non validi')
if not re.fullmatch('[a-z][a-z0-9-]{0,20}',a.app):p.error('ID HOST non valido')
h=Path(a.host_root).resolve();pkg=Path(a.package_root).resolve();v=Path(a.vhost).resolve();out=Path(a.output).resolve()
if out.exists():p.error('Output già esistente: nessuna sovrascrittura')
for x in [h,pkg,Path(a.fonts).resolve()]:
 if not re.fullmatch(r'/[A-Za-z0-9_./-]+',str(x)):p.error('Percorso non supportato dalla generazione sicura')
if not (h/'artisan').is_file() or not (pkg/'src/Pdf/PdfService.php').is_file():p.error('Radici non riconosciute')
out.mkdir(mode=0o700,parents=True);files=out/'files';files.mkdir();app=a.app;account='myvue-'+app;name='myvue-'+app
runtime='/opt/myvue/pdf/weasyprint-70.0';renderer='/usr/local/lib/myvue/pdf/renderers/'+hashlib.sha256((pkg/'resources/pdf/runtime/render.py').read_bytes()).hexdigest()+'.py';launcher_script='/usr/local/lib/myvue/pdf/launchers/'+hashlib.sha256(Path(__file__).with_name('launcher.py').read_bytes()).hexdigest()+'.py';base='/var/lib/myvue/'+app
submit=str(h/'storage/app/private/myvue/pdf');entry='/usr/local/libexec/myvue/pdf/'+app;py=str(Path(sys.executable).resolve());pyver=f'python{sys.version_info.major}.{sys.version_info.minor}';php='/usr/bin/php'+a.php_version;fpm='/usr/sbin/php-fpm'+a.php_version
# Canonical readonly roots: no /usr tree, executable directory or HOST configuration mount.
# File-level native allowlist: ldd is used only on root-managed system binaries.
sources=[(py,py),(py,'/usr/bin/python3'),(f'/usr/lib/{pyver}',f'/usr/lib/{pyver}')]
ldcache=subprocess.check_output(['/usr/sbin/ldconfig','-p'],text=True)
required=['libgobject-2.0.so.0','libpango-1.0.so.0','libharfbuzz.so.0','libharfbuzz-subset.so.0','libfontconfig.so.1','libpangoft2-1.0.so.0']
roots=[py,str(bwrap),*[str(x) for x in Path('/usr/lib/'+pyver+'/lib-dynload').glob('*.so')]]
for soname in required:
 line=next((x for x in ldcache.splitlines() if x.strip().startswith(soname+' ') and 'x86-64' in x),None)
 if line is None:
  if soname=='libharfbuzz-subset.so.0':continue
  p.error('Libreria nativa mancante: '+soname)
 roots.append(line.split('=>',1)[1].strip())
native={}
for root in roots:
 st=Path(root).stat()
 if st.st_uid!=0 or st.st_mode&0o022:p.error('Libreria/interprete non root-managed')
 text=subprocess.run(['/usr/bin/ldd',root],capture_output=True,text=True,check=True).stdout
 for source in [root,*re.findall(r'(?:=> )?(/[^ \n]+)',text)]:
  source=str(Path(source).resolve())
  if not Path(source).is_file() or source in (py,str(bwrap.resolve())) or source.startswith('/usr/lib/'+pyver+'/'):continue
  # Only native ELF libraries in the platform library directory, never arbitrary /usr files.
  if not source.startswith('/usr/lib/x86_64-linux-gnu/'):p.error('Libreria fuori dal modello qualificato: '+source)
  native[source]=hashlib.sha256(Path(source).read_bytes()).hexdigest()
for source in sorted(native):
 for prefix in ['/usr/lib/x86_64-linux-gnu/','/lib/x86_64-linux-gnu/']:
  # Bind both canonical basename and installed SONAME links used by the loader.
  aliases={Path(source).name}
  for link in Path('/usr/lib/x86_64-linux-gnu').glob('*.so*'):
   if link.resolve()==Path(source):aliases.add(link.name)
  for alias in aliases:sources.append((source,prefix+alias))
loader='/usr/lib/x86_64-linux-gnu/ld-linux-x86-64.so.2'
sources.append((loader,'/lib64/ld-linux-x86-64.so.2'))
for d in ['/usr/lib/locale','/usr/share/locale','/usr/share/zoneinfo']:
 if Path(d).is_dir():sources.append((d,d))
sources=list(dict.fromkeys(sources))
bwrap_version=subprocess.check_output([str(bwrap),'--version'],text=True).strip().split()[-1]
c={'bubblewrap':str(bwrap),'bubblewrap_version':bwrap_version,'bubblewrap_sha256':hashlib.sha256(bwrap.read_bytes()).hexdigest(),'schema':1,'app':app,'uid':'@UID@','runtime':runtime,'renderer':renderer,'launcher_script_sha256':hashlib.sha256(Path(__file__).with_name('launcher.py').read_bytes()).hexdigest(),'renderer_sha256':hashlib.sha256((pkg/'resources/pdf/runtime/render.py').read_bytes()).hexdigest(),'setup_profile':name+'-pdf-setup','runtime_profile':name+'-pdf-runtime','readonly_binds':sources,'native_sha256':native,'runtime_lock_sha256':hashlib.sha256((pkg/'resources/pdf/runtime/requirements.lock').read_bytes()).hexdigest(),'submit':submit,'work':base+'/renderer-jobs','locks':base+'/renderer-locks','timeout':85,'cpu_seconds':80,'memory_bytes':1073741824,'pdf_bytes':33554432,'html_bytes':4194304,'resource_bytes':33554432,'asset_bytes':10485760,'image_pixels':16000000,'cleanup_after':1800}
def save(target,text,mode=0o644):
 f=files/target.lstrip('/');f.parent.mkdir(parents=True,exist_ok=True);f.write_text(text);f.chmod(mode);return f
save('/etc/myvue/pdf/'+app+'.json',json.dumps(c,indent=2)+'\n',0o640)
for src,dest in [('launcher.py',launcher_script)]:
 if Path(__file__).with_name(src).exists():save(dest,Path(__file__).with_name(src).read_text())
save(renderer,(pkg/'resources/pdf/runtime/render.py').read_text())
binfile=files/entry.lstrip('/');binfile.parent.mkdir(parents=True,exist_ok=True)
subprocess.run(['/usr/bin/gcc','-std=c11','-O2','-Wall','-Wextra','-Werror','-D_FORTIFY_SOURCE=2','-fstack-protector-strong','-Wl,-z,relro,-z,now','-DMYVUE_APP="'+app+'"','-DMYVUE_PYTHON="'+py+'"','-DMYVUE_LAUNCHER="'+launcher_script+'"',str(Path(__file__).with_name('entry.c')),'-o',str(binfile)],check=True);binfile.chmod(0o750)
newv=v.read_text();roots=re.findall(r'^\s*DocumentRoot\s+([^\s]+)',newv,re.M)
if roots!=[str(h/'public')]:p.error('DocumentRoot non corrisponde al solo HOST selezionato')
require_marker='    # MyVueFramework dedicated identity: '+app
if require_marker in newv:p.error('Vhost già predisposto: usare il journal, non duplicare il blocco')
if newv.count('</VirtualHost>')!=1:p.error('Vhost ambiguo')
newv=newv.replace('</VirtualHost>',require_marker+'\n    <FilesMatch "\\.php$">\n        SetHandler "proxy:unix:/run/'+name+'/php-fpm.sock|fcgi://localhost"\n    </FilesMatch>\n</VirtualHost>')
save(str(v),newv)
# HOST config source changes are prepared, not applied.
configfile=h/'config/myvue-pdf.php';configtext=configfile.read_text().replace('— 0.2.0 —','— 0.3.0 —')
if configtext.count('return [')!=1 or not configtext.rstrip().endswith('];'):p.error('Config HOST non riconosciuta come array nativo: predisporre integrazione manuale, nessuna riscrittura')
configtext=configtext.replace('return [','return array_replace_recursive([',1)
pos=configtext.rfind('];');configtext=configtext[:pos]+"], require __DIR__.'/myvue-pdf-deployment.php');"+configtext[pos+2:]
save(str(configfile),configtext,0o640)
overlay="<?php\n/** HOST PDF deployment 0.2.0 — 2026-12-09. Root-managed, nessun segreto. */\nreturn [\n 'launcher'=>'"+entry+"','bubblewrap'=>'"+str(bwrap)+"','runtime'=>'"+runtime+"','shared'=>true,'shared_pool'=>'/var/lib/myvue/pdf-pool','timeout'=>90,'cpu_seconds'=>80,'address_space_mib'=>1024,'root'=>'"+submit+"',\n 'fonts'=>[\n"
for key,filename in [('sans','DejaVuSans.ttf'),('sans-bold','DejaVuSans-Bold.ttf'),('serif','DejaVuSerif.ttf'),('mono','DejaVuSansMono.ttf')]:overlay+=" '"+key+"'=>['path'=>'/opt/myvue/pdf/fonts/"+filename+"'],\n"
overlay+=" ],\n];\n";save(str(h/'config/myvue-pdf-deployment.php'),overlay,0o640)
save('/etc/myvue/'+app+'/php-fpm.conf',f'''[global]
pid = /run/{name}/php-fpm.pid
error_log = {h}/storage/logs/php-fpm-dedicated.log
daemonize = no
include = /etc/myvue/{app}/pool.conf
''')
save('/etc/myvue/'+app+'/pool.conf',f'''[{name}]
listen = /run/{name}/php-fpm.sock
listen.mode = 0600
listen.acl_users = www-data
pm = ondemand
pm.max_children = 4
pm.process_idle_timeout = 20s
pm.max_requests = 500
clear_env = yes
security.limit_extensions = .php
chdir = {h}
catch_workers_output = yes
php_admin_value[error_log] = {h}/storage/logs/php-fpm-errors.log
php_admin_flag[log_errors] = on
''')
unit_common=f'''User={account}
Group={account}
UMask=0077
WorkingDirectory={h}
NoNewPrivileges=no
CapabilityBoundingSet=
AmbientCapabilities=
ProtectSystem=strict
ProtectHome=yes
PrivateTmp=yes
ProtectKernelTunables=yes
ProtectKernelModules=yes
ProtectControlGroups=yes
RestrictSUIDSGID=yes
LockPersonality=yes
ReadWritePaths={h}/storage {h}/bootstrap/cache {h}/database {base} /var/lib/myvue/pdf-pool
TimeoutStopSec=130
KillMode=control-group
'''
save('/etc/systemd/system/'+name+'-fpm.service',f'''[Unit]
Description=MyVueFramework {app} isolated PHP-FPM
After=network.target
[Service]
Type=simple
{unit_common}RuntimeDirectory={name}
RuntimeDirectoryMode=0755
AppArmorProfile={name}-fpm
ExecStart={fpm} --nodaemonize --fpm-config /etc/myvue/{app}/php-fpm.conf
Restart=on-failure
[Install]
WantedBy=multi-user.target
''')
save('/etc/systemd/system/'+name+'-worker.service',f'''[Unit]
Description=MyVueFramework {app} isolated PDF Laravel worker
After={name}-fpm.service
[Service]
Type=simple
{unit_common}AppArmorProfile={name}-worker
ExecStart={php} {h}/artisan queue:work {a.queue_connection} --queue={a.queue_name} --sleep=1 --tries=1 --timeout=120 --max-time=3600
Restart=always
RestartSec=3
[Install]
WantedBy=multi-user.target
''')
save('/etc/systemd/system/'+name+'-pdf-cleanup.service',f'''[Unit]
Description=MyVueFramework {app} private renderer cleanup
[Service]
Type=oneshot
User={account}
Group={account}
UMask=0077
AppArmorProfile={name}-pdf-launcher
NoNewPrivileges=yes
CapabilityBoundingSet=
ExecStart={entry} --cleanup
''')
save('/etc/systemd/system/'+name+'-pdf-cleanup.timer',f'''[Unit]
Description=MyVueFramework {app} expired PDF staging cleanup
[Timer]
OnBootSec=15min
OnUnitActiveSec=15min
[Install]
WantedBy=timers.target
''')
# Explicit runtime whitelist: no abstractions/base, no sockets, no HOST paths.
native_paths={str(src) for src,dst in sources if str(src).startswith('/usr/lib/x86_64-linux-gnu/')}|{dst for src,dst in sources if dst.startswith(('/usr/lib/x86_64-linux-gnu/','/lib/x86_64-linux-gnu/','/lib64/'))}
libs=''.join(' '+x+' mr,\n' for x in sorted(native_paths))+" /etc/ld.so.cache r,\n /etc/ld.so.preload r,\n /usr/lib/locale/** r,\n /usr/share/locale/** r,\n /usr/share/zoneinfo/** r,\n"
pyread=f''' {py} mr,
 /usr/lib/{pyver}/** mr,
'''
proc=''' /proc/ r,
 /proc/self/attr/current r,
 /proc/[0-9]*/attr/current r,
 /proc/self/status r,
 /proc/[0-9]*/status r,
 /proc/self/maps r,
 /proc/meminfo r,
 /proc/cpuinfo r,
 /proc/sys/kernel/cap_last_cap r,
 /dev/null rw,
 /dev/urandom r,
 /dev/random r,
'''
common=f''' include <abstractions/base>
 include <abstractions/php>
 include <abstractions/ssl_certs>
 {h}/ r,
 {h}/** r,
 {pkg}/ r,
 {pkg}/** r,
 /usr/local/lib/myvue/pdf/probes/{app}-*.php r,
 {h}/storage/** rwk,
 {h}/bootstrap/cache/** rwk,
 {h}/database/ rw,
 {h}/database/database.sqlite* rwk,
 {base}/ r,
 /etc/{{passwd,group,nsswitch.conf,hosts,resolv.conf,gai.conf,localtime}} r,
 {entry} Px -> {name}-pdf-launcher,
 /var/lib/myvue/pdf-pool/ r,
 /var/lib/myvue/pdf-pool/renderer-slot.* rwk,
 network inet,
 network inet6,
 deny unix (connect,send,receive,accept) peer=(label=php-fpm{{,//**}}),
 unix (connect,send,receive,accept) peer=(label={a.apache_peer}),
 unix (connect,send,receive,accept) peer=(label={name}-{{fpm,worker}}),
 signal (send,receive) peer={name}-{{fpm,worker}},
 signal (send) peer={name}-pdf-{{launcher,setup}}{{,//**}},
 signal (receive) peer=unconfined,
 /usr/bin/node Cx -> {name}-parser,
'''
# Application profiles exclude renderer-jobs/locks by default (not under HOST source/storage).
aa='abi <abi/4.0>,\ninclude <tunables/global>\n'
aa+=f'profile {name}-fpm {{\n'+common+f''' {fpm} mr,
 /etc/myvue/{app}/** r,
 /etc/php/{a.php_version}/** r,
 /run/{name}/ rw,
 /run/{name}/** rwk,
 unix (create,bind,listen,getattr,getopt,setopt,shutdown),
}}\n'''
aa+=f'profile {name}-worker {{\n'+common+f''' {php} mr,
 /usr/bin/php{a.php_version} rix,
 /etc/php/{a.php_version}/** r,
 unix (create,getattr,getopt,setopt,shutdown),
}}\n'''
aa+=f'''profile {name}-parser {{
 include <abstractions/base>
 /usr/bin/node mr,
 {pkg}/resources/tools/navigation-source.mjs r,
 {pkg}/**/package.json r,
 {h}/package.json r,
 {h}/node_modules/** r,
 /sys/devices/system/cpu/** r,
 signal (receive) peer={name}-{{fpm,worker}},
 deny network,
}}
profile {name}-pdf-launcher {{
 {libs}{pyread}{proc}
 {entry} mr,
 {py} ix,
 {launcher_script} r,
 /etc/myvue/pdf/{app}.json r,
 {runtime}/** r,
 {runtime}/ r,
 {renderer} r,
 {submit}/ r,
 {submit}/** rwk,
 {base}/ r,
 {base}/renderer-jobs/ rw,
 {base}/renderer-jobs/** rwk,
 {base}/renderer-locks/ rw,
 {base}/renderer-locks/** rwk,
 {bwrap} rPx -> {name}-pdf-setup,
 signal (send,receive) peer={name}-pdf-setup{{,//**}},
 signal (receive) peer={name}-{{fpm,worker}},
 signal (receive) peer=unconfined,
 deny network,
}}
profile {name}-pdf-setup flags=(attach_disconnected) {{
 {libs}{pyread}{proc}
 {bwrap} mr,
 userns,
 capability sys_admin,
 capability sys_chroot,
 capability setuid,
 capability setgid,
 capability setpcap,
 capability kill,
 /proc/filesystems r,
 /proc/sys/kernel/overflow{{uid,gid}} r,
 /proc/sys/user/max_user_namespaces rw,
 /proc/self/ns/{{user,cgroup}} r,
 /proc/[0-9]*/{{uid_map,gid_map,setgroups}} rw,
 /oldroot/proc/self/fd/ r,
 /oldroot/proc/self/fd/[0-9]* r,
 /oldroot/dev/{{null,zero,full,random,urandom,tty}} rw,
 / r,
 /tmp/ rw,
 /tmp/{{newroot,oldroot}}/ rw,
 /tmp/newroot/** rwklm,
 /newroot/ rw,
 /newroot/** rwklm,
 /oldroot/ r,
 {runtime}/** mr,
 /oldroot{runtime}/** mr,
 /oldroot{renderer} r,
 {renderer} r,
 {base}/renderer-jobs/** rwkl,
 /oldroot{base}/renderer-jobs/** rwkl,
 /job/** rwkl,
 /runtime/** mr,
 /render.py r,
 /dev/ r,
 /dev/{{null,zero,full,random,urandom,tty}} rw,
 /dev/pts/ rw,
 /dev/pts/** rw,
 /dev/shm/ rw,
 /dev/shm/** rwk,
 mount options in (rw,rslave,silent) -> /,
 mount fstype=tmpfs options in (rw,nosuid,nodev) -> /tmp/,
 mount options in (rw,bind,rbind,silent) /tmp/newroot/ -> /tmp/newroot/,
 pivot_root oldroot=/tmp/oldroot/ /tmp/,
 pivot_root oldroot=/newroot/ /newroot/,
 mount fstype=proc options in (rw,nosuid,nodev,noexec) -> /newroot/proc/,
 mount fstype=tmpfs options in (rw,nosuid,nodev) -> /newroot/dev/,
 mount fstype=devpts options in (rw,nosuid,noexec) -> /newroot/dev/pts/,
 mount fstype=tmpfs options in (rw,nosuid,nodev) -> /newroot/dev/shm/,
 mount options in (rw,rprivate,silent) /oldroot/ -> /oldroot/,
 mount options in (rw,remount,bind,nosuid,nodev,relatime,silent) -> /newroot/job/,
 umount /oldroot/,
 umount /newroot/,
 /runtime/bin/python{{,3,3.12}} px -> &{name}-pdf-runtime,
 {py} px -> &{name}-pdf-runtime,
 signal (send,receive) peer={name}-pdf-setup{{,//**}},
 signal (receive) peer={name}-pdf-launcher,
 deny network inet,
 deny network inet6,
 unix peer=(label={name}-pdf-setup),
 unix (create,getattr,getopt,setopt,shutdown),
'''
for src,dst in sources+[(runtime,'/runtime'),(renderer,'/render.py'),(base+'/renderer-jobs/*','/job')]+[('/dev/'+n,'/dev/'+n) for n in ('null','zero','full','random','urandom','tty')]:
 slash='/' if not Path(src).suffix and not dst.endswith(('.py','.12')) and dst not in ('/dev/null','/dev/zero','/dev/full','/dev/random','/dev/urandom','/dev/tty') else ''
 # Runtime/interpreter directories must match directory paths; proc/sys paths never become bind sources.
 if src in (runtime,base+'/renderer-jobs/*') or Path(src).is_dir():slash='/'
 else:slash=''
 aa+=f' mount options in (rw,bind,rbind,silent) /oldroot{src}{slash} -> /newroot{dst}{slash},\n'
 if dst!='/job':aa+=f' mount options in (ro,remount,bind,nosuid,nodev,noexec,relatime,silent) -> /newroot{dst}{slash},\n'
 if src.startswith('/usr/'):aa+=f' /oldroot{src}'+('/** mr,\n' if slash else ' mr,\n')
aa+='}\n'
aa+=f'''profile {name}-pdf-runtime flags=(attach_disconnected) {{
 {libs}{pyread}{proc}
 /runtime/ r,
 /runtime/** mr,
 /render.py r,
 /job/ r,
 /job/input.html r,
 /job/manifest.json r,
 /job/fonts.conf r,
 /job/resources/** r,
 /job/{{partial.pdf,artifact.pdf,result.json}} rw,
 /job/cache/ rw,
 /job/cache/** rwk,
 /job/home/ rw,
 /job/home/** rwk,
 deny capability,
 deny mount,
 deny umount,
 deny pivot_root,
 deny userns,
 deny network,
 signal (receive) peer={name}-pdf-{{setup,launcher}}{{,//**}},
 signal (send,receive) peer={name}-pdf-runtime,
 signal (receive) peer=unconfined,
}}
'''
if not a.worker:(files/'etc/systemd/system'/ (name+'-worker.service')).unlink()
quoted=[]
for line in aa.splitlines():
 if 'unix ' in line and 'label=' in line:
  line=re.sub(r'label=([^\)]+)',lambda m:'label="'+m[1]+'"',line)
 elif 'signal ' in line and 'peer=' in line:
  left,right=line.split('peer=',1);line=left+'peer="'+right.rstrip().removesuffix(',')+'",'
 quoted.append(line)
aa='\n'.join(quoted)+'\n'
save('/etc/apparmor.d/'+name,aa)
metadata={'schema':1,'app':app,'account':account,'host':str(h),'package':str(pkg),'vhost':str(v),'runtime':runtime,'php_version':a.php_version,'apache_peer':a.apache_peer,'worker':a.worker,'bubblewrap':str(bwrap),'queue_connection':a.queue_connection,'queue_name':a.queue_name,'developer_uid':h.stat().st_uid if h.stat().st_uid>=1000 else 0,'package_sources':{str(p):hashlib.sha256(p.read_bytes()).hexdigest() for p in [pkg/'src/Pdf/PdfService.php',pkg/'resources/pdf/runtime/render.py',Path(__file__).with_name('launcher.py'),Path(__file__).with_name('entry.c')]},'protected':{p:hashlib.sha256(Path(p).read_bytes()).hexdigest() for p in ['/etc/apparmor.d/php-fpm','/etc/apparmor.d/local/php-fpm']},'sources':{str(v):hashlib.sha256(v.read_bytes()).hexdigest(),str(configfile):hashlib.sha256(configfile.read_bytes()).hexdigest()},'files':{str('/'+f.relative_to(files).as_posix()):{'sha256':hashlib.sha256(f.read_bytes()).hexdigest(),'mode':oct(f.stat().st_mode&0o777)} for f in files.rglob('*') if f.is_file()}}
(out/'deployment.json').write_text(json.dumps(metadata,indent=2));shutil.copyfile(Path(__file__).with_name('admin.py'),out/'admin.py');shutil.copyfile(Path(__file__).with_name('verify.py'),out/'verify.py');shutil.copyfile(Path(__file__).with_name('shared.py'),out/'shared.py');(out/'verify.py').chmod(0o600);(out/'admin.py').chmod(0o600)
print('Materiali predisposti in',out)
