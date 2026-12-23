# Step 2: realistic photos with Z-Image-Turbo (Apache-2.0) on CPU, 5-8 min each.  W=720 H=1280 python photo_make.py photos.json [names]
import sys,json,os,gc,time,torch
from diffusers import ZImagePipeline,ZImageTransformer2DModel,AutoencoderKL,FlowMatchEulerDiscreteScheduler
from transformers import AutoTokenizer,Qwen3Model
from q8 import q8
torch.set_num_threads(4); B=torch.bfloat16
J=[j for j in json.load(open(sys.argv[1])) if not os.path.exists(j['out']) and (len(sys.argv)<3 or os.path.basename(j['out'])[:-4] in sys.argv[2:])]
W,H=int(os.environ.get('W',640)),int(os.environ.get('H',1136))
E=torch.load(sys.argv[1][:-5]+'.pt'); sch=FlowMatchEulerDiscreteScheduler.from_pretrained('dl/z',subfolder='scheduler'); vae=AutoencoderKL.from_pretrained('dl/z',subfolder='vae',torch_dtype=torch.float32)
tr=ZImageTransformer2DModel.from_single_file('dl/zc/split_files/diffusion_models/z_image_turbo_bf16.safetensors',config='dl/z',subfolder='transformer',torch_dtype=B)
q8(tr); print('q',flush=True)
p=ZImagePipeline(scheduler=sch,vae=vae,text_encoder=None,tokenizer=None,transformer=tr); p.set_progress_bar_config(disable=True)
for j in J:
    t=time.time()
    def cb(p,i,ts,k): print(' step',i+1,round(time.time()-t),flush=True); return k
    im=p(prompt_embeds=[E[j['out']]],negative_prompt_embeds=[],width=W,height=H,num_inference_steps=8,guidance_scale=0.0,generator=torch.Generator().manual_seed(j['seed']),callback_on_step_end=cb).images[0]; im.save(j['out']); print(j['out'],round(time.time()-t),'s',flush=True)
