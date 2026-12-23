# Step 1: photo descriptions -> <jobs>.pt.  python photo_text.py photos.json  (models in ./dl, see README)
import sys,json,os,gc,time,torch
from diffusers import ZImagePipeline,ZImageTransformer2DModel,AutoencoderKL,FlowMatchEulerDiscreteScheduler
from transformers import AutoTokenizer,Qwen3Model
from q8 import q8
torch.set_num_threads(4); B=torch.bfloat16
J=json.load(open(sys.argv[1]))
tok=AutoTokenizer.from_pretrained('dl/z',subfolder='tokenizer'); te=Qwen3Model.from_pretrained('dl/klein',subfolder='text_encoder',torch_dtype=B)
q8(te); print('q',flush=True)
p=ZImagePipeline(scheduler=None,vae=None,text_encoder=te,tokenizer=tok,transformer=None)
with torch.no_grad(): torch.save({j['out']:p._encode_prompt([j['prompt']],device='cpu')[0].clone() for j in J},sys.argv[1][:-5]+'.pt')
print('encoded',len(J))
