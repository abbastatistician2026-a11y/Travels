# Painted the UTT logo on the plane and bus slide photos (run once on the plain photos; needs opencv + pillow, set S to a work folder).
import cv2,numpy as np
from PIL import Image,ImageDraw,ImageFilter
S='/tmp/claude-0/-home-user-Travels/f117ee06-07c4-5a73-9ded-60ff5970b681/scratchpad/'; A='/home/user/Travels/utt/assets/img/'
# 1. emblem cut out of its navy card
em=Image.open(A+'utt-emblem.webp').convert('RGB'); K=4
def poly(pts,r):
    m=Image.new('L',(360*K,520*K),0); d=ImageDraw.Draw(m); p=[(x*K,y*K) for x,y in pts]; d.polygon(p,fill=255)
    if r:
        d.line(p+[p[0]],fill=255,width=2*r*K); [d.ellipse([x-r*K,y-r*K,x+r*K,y+r*K],fill=255) for x,y in p]
    return m
up=poly([(196,36),(318,175),(158,177),(82,262),(41,212),(46,192),(186,44)],22)
cut=poly([(-60,198),(420,198),(420,300),(155,300),(155,206),(86,280),(-60,280)],0)
import PIL.ImageChops as C
up=C.subtract(up,cut) if False else up
lim=poly([(0,0),(360,0),(360,198),(160,198),(82,278),(0,190)],0); up=C.multiply(up,lim)
lo=poly([(174,214),(330,214),(340,224),(340,372),(326,404),(296,419),(178,420),(160,421),(34,507),(20,508),(12,498),(12,350),(20,336),(150,222)],0)
al=C.lighter(up,lo).filter(ImageFilter.GaussianBlur(2)).resize((360,520),Image.LANCZOS)
em.putalpha(al)
# 2. the logo's own lettering, in navy
w=np.asarray(Image.open(A+'utt-logo-wide.webp').convert('RGB')).astype(float)[305:490,462:998]
wh=w.min(2); t=np.clip((wh-120)/110,0,1); ys,xs=np.where(t>.5); t=t[ys.min()-2:ys.max()+3,xs.min()-2:xs.max()+3] if True else t
let=Image.new('RGBA',(t.shape[1],t.shape[0]),(14,27,66,0)); let.putalpha(Image.fromarray((t*255).astype('uint8')))
let=let.resize((let.width*2,let.height*2),Image.LANCZOS); em2=em.resize((720,1040),Image.LANCZOS)
em2=em2.crop(em2.getbbox())
print('letters',let.size,'emblem',em2.size)
H=560; e=em2.resize((round(em2.width*H/em2.height),H),Image.LANCZOS); s=1.35; l=let.resize((round(let.width*s),round(let.height*s)),Image.LANCZOS)
logo=Image.new('RGBA',(e.width+46+l.width,H),(255,255,255,0)); logo.paste(e,(0,0)); logo.paste(l,(e.width+46,(H-l.height)//2)); logo.save(S+'logo_full.png')
b=logo.resize((round(logo.width*150/H),150),Image.LANCZOS); b.save(A+'utt-badge.webp',quality=92); print('badge',b.size)
# 3. paint on photos
def put(im,pic,quad,shade,op=.95,ref=None):
    p=np.asarray(pic).astype(np.float32); h,w=p.shape[:2]; a=p[...,3:]/255; p=np.dstack([p[...,:3]*a,a])
    k=max(np.hypot(quad[1][0]-quad[0][0],quad[1][1]-quad[0][1])/w,1e-3)
    if k<.7: p=cv2.GaussianBlur(p,(0,0),.42/k)
    M=cv2.getPerspectiveTransform(np.float32([[0,0],[w,0],[w,h],[0,h]]),np.float32(quad))
    q=cv2.warpPerspective(p,M,(im.shape[1],im.shape[0]),flags=cv2.INTER_LINEAR); al=q[...,3:]
    light=np.clip(cv2.GaussianBlur(im,(0,0),2).mean(2,keepdims=True)/shade,.35,1.1)
    return im*(1-al*op)+q[...,:3]*light*op
F=1600/1400; Q=lambda pts:[(x*F,y*F) for x,y in pts]
f=np.asarray(Image.open(A+'slides/flight.webp').convert('RGB')).astype(np.float32)
f=put(f,em2,Q([(500,238),(554,247),(577,318),(521,312)]),225)
f=put(f,let,Q([(925,330),(1072,313),(1074,352),(927,369)]),215)
b=np.asarray(Image.open(A+'slides/bus.webp').convert('RGB')).astype(np.float32)
b=put(b,logo,Q([(580,424),(792,415),(792,490),(580,485)]),235)
b=put(b,let.crop((0,0,let.width,round(let.height*.62))),Q([(950,247),(1088,248),(1088,270),(950,269)]),235)
for n,i in(('flight',f),('bus',b)): Image.fromarray(np.clip(i,0,255).astype('uint8')).save(S+n+'_l.png')
