# keep weights in bf16 (small), calculate in fp32 (fast on CPUs without bf16 support, no quality loss)
import torch,torch.nn.functional as F
class L(torch.nn.Module):
    def __init__(s,c): super().__init__(); s.w=c.weight.data; s.b=None if c.bias is None else c.bias.data.float(); s.in_features,s.out_features=c.in_features,c.out_features
    def forward(s,x): return F.linear(x.float(),s.w.float(),s.b)
AMX='amx_bf16' in open('/proc/cpuinfo').read()
def q8(model,big=1000000):
    if AMX: return model  # this CPU runs bf16 natively
    for m in list(model.modules()):
        for n,c in list(m.named_children()):
            if type(c) is torch.nn.Linear and c.weight.numel()>=big: setattr(m,n,L(c))
    for p in model.parameters():
        if p.dtype==torch.bfloat16 : p.data=p.data.float()
    for b in model.buffers():
        if b.dtype==torch.bfloat16: b.data=b.data.float()
    return model
