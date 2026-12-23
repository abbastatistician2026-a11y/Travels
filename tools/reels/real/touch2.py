# retouch for the second pair of ads: python touch2.py <in> <out> -- plates/signs softened; two road photos mirrored so cars keep left (India)
import sys,os,cv2,numpy as np
A,B=sys.argv[1:3]; os.makedirs(B,exist_ok=True)
SOFT={'t_car':[(112,1000,244,1066,8)],'p_road':[(144,950,274,1014,8)],'p_row':[(220,1076,346,1154,8),(555,978,626,1030,6),(778,925,835,965,5)],'p_wayman':[(786,905,864,950,7)],'p_thumb':[(66,338,264,405,9)],'p_two':[(738,110,864,214,10),(526,116,728,194,10)]}
FLIP=('p_road','t_way')
for f in sorted(os.listdir(A)):
    if not f.endswith('.png'): continue
    n=f[:-4]; im=cv2.imread(f'{A}/{f}')
    for x0,y0,x1,y1,s in SOFT.get(n,[]):
        m=np.zeros(im.shape[:2],np.float32); m[y0:y1,x0:x1]=1; m=cv2.GaussianBlur(m,(0,0),2.5)[...,None]; im=(im*(1-m)+cv2.GaussianBlur(im,(0,0),s)*m).astype(np.uint8)
    if n in FLIP: im=im[:,::-1]
    cv2.imwrite(f'{B}/{f}',im)
