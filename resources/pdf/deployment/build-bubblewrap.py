#!/usr/bin/env python3
"""Bubblewrap reproducible build recipe 0.1.0 — 2026-12-09.
Usa esclusivamente tool già presenti, nessuna installazione o modifica OS.
Archivio/tag/fingerprint autenticati separatamente; doppio build release Meson.
"""
import argparse,hashlib,json,os,shutil,subprocess,sys
from pathlib import Path
VERSION='0.13.1';ARCHIVE_SHA256='0e85c8702248b8dd64144f594147553650cdd0e4c951690345faace79c217c4d'
p=argparse.ArgumentParser();p.add_argument('--evidence',required=True);p.add_argument('--output',required=True);a=p.parse_args();e=Path(a.evidence).resolve();out=Path(a.output).resolve()
if os.geteuid()==0:sys.exit('Compilazione solo non privilegiata')
missing=[x for x in ['meson','ninja','gcc','pkg-config','gpg'] if not shutil.which(x)]
if not shutil.which('pkg-config') or subprocess.run(['pkg-config','--exists','libcap'],check=False).returncode:missing.append('libcap development headers/pkg-config')
if missing:sys.exit('Dipendenze di compilazione mancanti (nessuna installazione eseguita): '+', '.join(missing))
archive=e/('bubblewrap-'+VERSION+'.tar.xz')
if hashlib.sha256(archive.read_bytes()).hexdigest()!=ARCHIVE_SHA256:sys.exit('Archivio alterato')
sig=subprocess.run(['gpg','--homedir',str(e/'gnupg'),'--batch','--status-fd','1','--verify',str(e/'tag.sig'),str(e/'tag.payload')],capture_output=True,text=True)
if sig.returncode or '[GNUPG:] VALIDSIG 252C6FEA78A69D3BC0AD458A616C5BDC0C29AB04 ' not in sig.stdout:sys.exit('Firma del maintainer non valida')
payload=(e/'tag.payload').read_text()
if not payload.startswith('object 362936aea0d5c6e70f7af75d2d44b5a914cb4ba2\ntype commit\ntag v0.13.1\n'):sys.exit('Tag/commit inatteso')
# Authenticated Git objects/tree must have been compared to the release archive.
proof=json.loads((e/'source-comparison.json').read_text())
if not proof.get('commit_verified') or not proof.get('tree_verified') or proof.get('tracked_files_verified')!=58:sys.exit('Confronto sorgenti firmati richiesto')
# Re-extract the pinned archive, never execute a mutable pre-extracted source directory.
import tarfile
out.mkdir(parents=True,exist_ok=False,mode=0o700)
env={'PATH':os.environ['PATH'],'LANG':'C.UTF-8','LC_ALL':'C.UTF-8','SOURCE_DATE_EPOCH':'1791980201','PYTHONHASHSEED':'0','HOME':str(out)}
hashes=[]
for name in ['a','b']:
 root=out/name;root.mkdir()
 with tarfile.open(archive) as tf:tf.extractall(root,filter='data')
 src=root/('bubblewrap-'+VERSION);build=root/'build';flags='-O2 -D_FORTIFY_SOURCE=2 -fstack-protector-strong -ffile-prefix-map='+str(root)+'=/usr/src/myvue-bubblewrap -fdebug-prefix-map='+str(root)+'=/usr/src/myvue-bubblewrap'
 env.update(CFLAGS=flags,LDFLAGS='-Wl,-z,relro,-z,now -Wl,--build-id=sha1')
 with (out/('build-'+name+'.log')).open('wb') as log:
  subprocess.run(['meson','setup',str(build),str(src),'--prefix=/opt/myvue/pdf/bubblewrap/'+VERSION,'--buildtype=release','-Dselinux=disabled','-Dman=disabled','-Dtests=false','-Dbash_completion=disabled','-Dzsh_completion=disabled'],env=env,stdout=log,stderr=subprocess.STDOUT,check=True)
  subprocess.run(['ninja','-C',str(build),'bwrap'],env=env,stdout=log,stderr=subprocess.STDOUT,check=True)
 binary=build/'bwrap';hashes.append(hashlib.sha256(binary.read_bytes()).hexdigest())
if hashes[0]!=hashes[1]:sys.exit('Build non riproducibili: nessun binario qualificato')
shutil.copyfile(archive,out/archive.name)
shutil.copyfile(out/'a/build/bwrap',out/'bwrap');(out/'bwrap').chmod(0o755)
shutil.copyfile(out/('a/bubblewrap-'+VERSION+'/LICENSE'),out/'LICENSE')
version=subprocess.check_output([str(out/'bwrap'),'--version'],text=True).strip()
if version!='bubblewrap '+VERSION:sys.exit('Versione risultante errata')
if 'security.capability' in os.listxattr(out/'bwrap') or (out/'bwrap').stat().st_mode&0o6000:sys.exit('Binario privilegiato rifiutato')
(out/'qualification.json').write_text(json.dumps({'version':VERSION,'sha256':hashes[0],'reproducible':True,'source_authenticated':True,'source_sha256':ARCHIVE_SHA256,'source_tag':'v'+VERSION,'fingerprint':'252C6FEA78A69D3BC0AD458A616C5BDC0C29AB04','scope':'Due build sulla stessa toolchain; non prova cross-toolchain/cross-architettura'},indent=2));print('Build riproducibile:',hashes[0])
