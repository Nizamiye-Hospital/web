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
inst=inst.replace('__DOCDATA__', base64.b64encode(json.dumps({'D':dm.D,'TRASH':dm.TRASH,'FIX':{str(k):v for k,v in dm.FIX.items()}}).encode()).decode())
inst=inst.replace('__DOCEXTRA__', base64.b64encode(json.dumps(dm.EXTRA_TERMS).encode()).decode())
code=conv+"\n"+inst
open(os.path.join(os.path.dirname(__file__),'..','deploy','payload.php'),'w').write('<?php\n'+code)
print(len(code))
