"""MyVueFramework PDF worker 0.1.1, 2026-12-08. Input server fidato, namespace /job.
Solo runtime WeasyPrint 70.0. Nessuna autorizzazione di dominio nel renderer.
"""
import os,json,resource,hashlib,sys,logging,warnings
from pathlib import Path
from urllib.parse import urlsplit,unquote
root=Path('/job');manifest=json.loads((root/'manifest.json').read_text());limits=manifest['limits']
resource.setrlimit(resource.RLIMIT_AS,(limits['memory'],limits['memory']))
resource.setrlimit(resource.RLIMIT_CPU,(limits['cpu'],limits['cpu']))
resource.setrlimit(resource.RLIMIT_FSIZE,(limits['output'],limits['output']))
resource.setrlimit(resource.RLIMIT_NOFILE,(128,128));resource.setrlimit(resource.RLIMIT_CORE,(0,0))
confinement={'verified':False}
expected=os.environ.get('MYVUE_PDF_EXPECTED_PROFILE')
if expected:
 label=Path('/proc/self/attr/current').read_text().strip()
 tokens=label.split(' (')[0].replace('//&','&').split('&')
 status=Path('/proc/self/status').read_text()
 caps=next((line.split(':',1)[1].strip() for line in status.splitlines() if line.startswith('CapEff:')),None)
 nnp=next((line.split(':',1)[1].strip() for line in status.splitlines() if line.startswith('NoNewPrivs:')),None)
 if expected not in tokens or not label.endswith('(enforce)') or caps is None or int(caps,16)!=0 or nnp!='1':
  print('runtime-confinement-required',file=sys.stderr);sys.exit(2)
 confinement={'verified':True,'profile':expected,'effective_capabilities':0,'no_new_privileges':True}
import weasyprint
from weasyprint import HTML,URLFetcher
from weasyprint.urls import URLFetcherResponse,FatalURLFetchingError
from PIL import Image
from fontTools.ttLib import TTFont
if weasyprint.__version__!='70.0':sys.exit(2)
Image.MAX_IMAGE_PIXELS=limits['pixels'];warnings.simplefilter('error',Image.DecompressionBombWarning)
allowed={};errors=[]
class ErrorLog(logging.Handler):
 def emit(self,record):
  if record.levelno>=logging.ERROR:errors.append('internal-link-unresolved' if str(record.msg).startswith('No anchor') else 'renderer-resource-error')
logging.getLogger('weasyprint').addHandler(ErrorLog())
try:
 for item in manifest['resources'].values():
  p=root/'resources'/item['filename']
  if p.is_symlink() or p.resolve().parent!=(root/'resources') or not p.is_file():raise ValueError('resource')
  if p.stat().st_size!=item['bytes'] or hashlib.sha256(p.read_bytes()).hexdigest()!=item['sha256']:raise ValueError('integrity')
  if item['filename'].endswith('.ttf'):
   with TTFont(p) as font:
    if 'cmap' not in font:raise ValueError('font')
  else:
   with Image.open(p) as image:
    if image.format not in ('PNG','JPEG') or image.width*image.height>limits['pixels']:raise ValueError('image')
    image.verify()
  allowed[p.resolve()]=item
 class Fetcher(URLFetcher):
  def fetch(self,url,headers=None):
   u=urlsplit(url);p=Path(unquote(u.path)).resolve()
   if u.scheme!='file' or u.netloc not in ('','localhost') or u.query or p not in allowed:raise FatalURLFetchingError('resource-denied')
   return URLFetcherResponse(url,p.read_bytes(),{'Content-Type':allowed[p]['mime']},200)
 doc=HTML(string=(root/'input.html').read_text(),base_url='file:///job/',url_fetcher=Fetcher(fail_on_errors=True,allowed_protocols=['file'])).render(presentational_hints=True)
 if errors:raise ValueError('render-error')
 doc.write_pdf(str(root/'partial.pdf'))
 if errors:raise ValueError('render-error')
 (root/'partial.pdf').rename(root/'artifact.pdf')
 (root/'result.json').write_text(json.dumps({'version':weasyprint.__version__,'pages':len(doc.pages),'rss_kib':resource.getrusage(resource.RUSAGE_SELF).ru_maxrss,'confinement':confinement}))
except BaseException as exc:
 for name in ['partial.pdf','artifact.pdf']:
  try:(root/name).unlink(missing_ok=True)
  except OSError:pass
 print('internal-link-unresolved' if 'internal-link-unresolved' in errors else 'resource-denied' if isinstance(exc,FatalURLFetchingError) else 'render-failed',file=sys.stderr);sys.exit(2)
