# small retouches on the finished photos: plates/shop signs softened, a passer-by and a shirt gap removed
import sys,os,cv2,numpy as np
A,B=sys.argv[1:3]; os.makedirs(B,exist_ok=True)
SOFT={'car':[([(98,813),(216,831),(218,878),(99,858)],8)],'road':[([(467,687),(606,683),(604,730),(468,734)],8),([(388,655),(446,655),(446,680),(388,680)],5),([(628,646),(675,646),(675,668),(628,668)],5)],
 'm_ask':[([(485,0),(720,0),(720,104),(485,70)],16)],'a_talk':[([(0,0),(290,0),(280,112),(180,130),(0,132)],16)]}
FILL={'stall':[(681,150,687,200),(686,196,720,234)],'dad':[(340,826,368,858)]}
for f in sorted(os.listdir(A)):
    n=f[:-4]; im=cv2.imread(f'{A}/{f}')
    for q,s in SOFT.get(n,[]):
        m=np.zeros(im.shape[:2],np.float32); cv2.fillPoly(m,[np.array(q)],1); m=cv2.GaussianBlur(m,(0,0),2.5)[...,None]; im=(im*(1-m)+cv2.GaussianBlur(im,(0,0),s)*m).astype(np.uint8)
    if n=='stall': im[118:200,686:720]=im[36:118,686:720][::-1]  # wall behind him
    for x0,y0,x1,y1 in FILL.get(n,[]):
        m=np.zeros(im.shape[:2],np.uint8); m[y0:y1,x0:x1]=255; im=cv2.inpaint(im,m,5,cv2.INPAINT_TELEA)
    cv2.imwrite(f'{B}/{f}',im)
