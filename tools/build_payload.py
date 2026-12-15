import os, base64, zlib, sys, re
ver = sys.argv[1]
root=os.path.join(os.path.dirname(__file__),'..','theme','nizamiye')
files={}
for d,_,fs in os.walk(root):
    for f in fs:
        p=os.path.join(d,f); files[os.path.relpath(p,root)]=base64.b64encode(open(p,'rb').read()).decode()
arr="array(\n"+"".join("'%s' => '%s',\n"%(k,v) for k,v in sorted(files.items()))+")"
conv=open(os.path.join(os.path.dirname(__file__),'conv.php')).read().replace('<?php','',1)
inst=open(os.path.join(os.path.dirname(__file__),'installer.php')).read().replace('<?php','',1).replace("'__VERSION__'","'%s'"%ver).replace('__FILES__',arr)
import json, importlib.util
spec=importlib.util.spec_from_file_location('doctors', os.path.join(os.path.dirname(__file__),'..','data','doctors.py')); dm=importlib.util.module_from_spec(spec); spec.loader.exec_module(dm)
cvspec=importlib.util.spec_from_file_location('cv_notes', os.path.join(os.path.dirname(__file__),'..','data','cv_notes.py')); cvm=importlib.util.module_from_spec(cvspec); cvspec.loader.exec_module(cvm)
for d in dm.D:
    c=cvm.CV.get(d['id']) if d['id'] else None
    c=c or cvm.CV.get(d['name'])
    if not c: continue
    for k in ('quals','exp','member','langs','extra'):
        if c.get(k): d[k]=c[k]
    if c.get('expertise_add'): d['expertise']=list(d.get('expertise') or [])+c['expertise_add']
    if c.get('job'): d['job']=c['job']
    if c.get('add_dept'): d['dept']=d['dept']+[x for x in c['add_dept'] if x not in d['dept']]
    if c.get('name') and c['name']!=d['name']: d['lookup']=[d['name']]; d['name']=c['name']
print('cv merged:', sum(1 for d in dm.D if d.get('quals') or d.get('exp')))
inst=inst.replace('__DOCDATA__', base64.b64encode(json.dumps({'D':dm.D,'TRASH':dm.TRASH,'FIX':{str(k):v for k,v in dm.FIX.items()}}).encode()).decode())
inst=inst.replace('__DOCEXTRA__', base64.b64encode(json.dumps(dm.EXTRA_TERMS).encode()).decode())
code=conv+"\n"+inst
open(os.path.join(os.path.dirname(__file__),'..','deploy','payload.php'),'w').write('<?php\n'+code)
print(len(code))
