# Photo-style stills with FLUX.2 klein 4B (Apache-2.0) on CPU: python img.py shots.json
import sys,json,time,torch,gc,os
from diffusers import Flux2KleinPipeline
J=[j for j in json.load(open(sys.argv[1])) if not os.path.exists(j['out'])]
t=time.time(); p=Flux2KleinPipeline.from_pretrained('dl/klein',torch_dtype=torch.bfloat16); print('load',round(time.time()-t),flush=True)
from PIL import Image
for j in J:
    t=time.time(); k={}
    if j.get('ref'): k['image']=[Image.open(r).convert('RGB').resize((512,904)) for r in j['ref']]
    im=p(prompt=j['prompt'],width=j.get('w',768),height=j.get('h',1360),num_inference_steps=4,guidance_scale=1.0,generator=torch.Generator().manual_seed(j.get('seed',1)),**k).images[0]
    im.save(j['out']); print(j['out'],round(time.time()-t),'s',flush=True)
