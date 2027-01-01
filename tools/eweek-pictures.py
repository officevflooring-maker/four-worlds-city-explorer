# python tools/eweek-pictures.py public/assets/eweek
# Draws a paper bridge between two stacks of books: flat (sags), folded edges, zigzag; and the big card picture.
import math,sys
OUT=sys.argv[1]
def book(x,y,w,h,d,c,c2,top):
    dx,dy=d*.62,-d*.5
    return (f'<path d="M{x} {y}h{w}v{h}h{-w}z" fill="{c}"/><path d="M{x} {y}l{dx} {dy}h{w}l{-dx} {-dy}z" fill="{top}"/>'
      f'<path d="M{x+w} {y}l{dx} {dy}v{h}l{-dx} {-dy}z" fill="{c2}"/><path d="M{x+w*.08} {y}v{h}M{x+w*.14} {y}v{h}" stroke="#fff" stroke-opacity=".45" stroke-width="2"/>')
COL=[('#2f6c8f','#234f69','#3f83aa'),('#b6542e','#8a3d20','#cf6b43'),('#5b7d3a','#435d2a','#739a4b')]
def stack(x,base,w,hs,d,o=0):
    s='';y=base
    for i,h in enumerate(hs):
        y-=h; c=COL[(i+o)%3]; s+=book(x+(6 if i%2 else 0),y,w,h,d,*c)
    return s,y
def penny(cx,cy,r,n=1):
    s=''
    for i in range(n):
        y=cy-i*r*.34
        s+=f'<path d="M{cx-r:.1f} {y:.1f}v{r*.3:.1f}a{r:.1f} {r*.5:.1f} 0 0 0 {2*r:.1f} 0v{-r*.3:.1f}z" fill="#8f4a22"/><ellipse cx="{cx:.1f}" cy="{y:.1f}" rx="{r:.1f}" ry="{r*.5:.1f}" fill="#cf7f48" stroke="#8f4a22" stroke-width="1.2"/>'
    return s+f'<ellipse cx="{cx:.1f}" cy="{cy-(n-1)*r*.34:.1f}" rx="{r*.68:.1f}" ry="{r*.33:.1f}" fill="none" stroke="#f0b386" stroke-width="1.4"/>'
def paper(x1,x2,y,d,kind,sag=0):
    dx,dy=d*.62,-d*.5
    def line(t,lift): # a line along the span at depth t
        ox,oy=dx*t,dy*t-lift
        return (x1+ox,y+oy,x2+ox,y+oy)
    s=''
    if kind=='zig':
        n=8;h=15
        for k in range(n):
            a=line(k/n,0 if k%2==0 else h); b=line((k+1)/n,h if k%2==0 else 0)
            s+=f'<path d="M{a[0]:.1f} {a[1]:.1f}H{a[2]:.1f}L{b[2]:.1f} {b[1]:.1f}H{b[0]:.1f}z" fill="{"#dfe5ec" if k%2==0 else "#ffffff"}" stroke="#8c98a5" stroke-width="1.3" stroke-linejoin="round"/>'
    else:
        q=lambda t,l:(line(t,l),)
        a=line(0,0);b=line(1,0);m=(x1+x2)/2
        s+=f'<path d="M{a[0]} {a[1]}Q{m} {a[1]+2*sag} {a[2]} {a[1]}L{b[2]:.1f} {b[1]:.1f}Q{m+dx:.1f} {b[1]+2*sag:.1f} {b[0]:.1f} {b[1]:.1f}z" fill="#fff" stroke="#8c98a5" stroke-width="1.3" stroke-linejoin="round"/>'
        if kind=='edge':
            h=13
            s=f'<path d="M{b[0]:.1f} {b[1]:.1f}H{b[2]:.1f}v{-h}H{b[0]:.1f}z" fill="#eef1f5" stroke="#8c98a5" stroke-width="1.3"/>'+s
    return s
def edge_front(x1,x2,y):
    return f'<path d="M{x1} {y}H{x2}v-13H{x1}z" fill="#dfe5ec" stroke="#8c98a5" stroke-width="1.3"/>'
def scene(w,h,kind,base,big):
    k=big
    s1,ty=stack(20*k,base,120*k,[26*k,22*k,28*k],70*k); s2,_=stack(w-178*k,base,120*k,[24*k,27*k,25*k],70*k,1)
    x1,x2=66*k,w-100*k; y=ty-1
    out=s1+s2
    dx,dy=60*k*.62,-60*k*.5
    sag={'flat':34*k,'edge':0,'zig':0}[kind]
    out+=paper(x1,x2,y-4*k,60*k,kind,sag)
    return out,x1,x2,y-4*k,dx,dy
def svg(w,h,body,bg=None):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}">'+(f'<rect width="{w}" height="{h}" fill="{bg}"/>' if bg else '')+body+'</svg>'
T='<path d="M0 {y}H{w}V{h}H0z" fill="#e2c79c"/><path d="M0 {y}H{w}" stroke="#c9a873" stroke-width="2"/>'
for kind in ('flat','edge','zig'):
    w,h=420,230; base=206
    b,x1,x2,y,dx,dy=scene(w,h,kind,base,1)
    mx=(x1+x2)/2+dx/2
    c=''
    if kind=='flat': c=penny(mx-10,y+dy/2+32,13,1)
    if kind=='edge': c=penny(mx-34,y+dy/2,13,3)+penny(mx,y+dy/2,13,5)+penny(mx+34,y+dy/2,13,3)+edge_front(x1,x2,y)
    if kind=='zig': c=''.join(penny(mx+o,y+dy/2-8,13,n) for o,n in ((-62,4),(-30,6),(2,7),(34,5),(66,3)))
    open(f'{OUT}/paper-{kind}.svg','w',newline='\n').write(svg(w,h,T.format(y=170,w=w,h=h)+b+c))
w,h=640,456; base=386
b,x1,x2,y,dx,dy=scene(w,h,'zig',base,1.55)
mx=(x1+x2)/2+dx/2
c=''.join(penny(mx+o,y+dy/2-10,20,n) for o,n in ((-92,4),(-46,7),(0,9),(46,6),(92,3)))
open(f'{OUT}/bridge.svg','w',newline='\n').write(svg(w,h,T.format(y=316,w=w,h=h)+b+c,'#eaf1f6'))

b=''
for i,k in enumerate(('flat','edge','zig')):
    inner=open(f'{OUT}/paper-{k}.svg').read(); inner=inner[inner.index('>')+1:-6]
    b+=f'<g transform="translate(20 {20+i*222})"><svg width="420" height="210" viewBox="0 20 420 210">{inner}</svg></g>'
    b+=f'<text x="466" y="{140+i*222}" font-family="Georgia,serif" font-weight="700" font-size="34" fill="#22344f">{("Flat","Edges up","Zigzag")[i]}</text>'
open(f'{OUT}/three.svg','w',newline='\n').write(svg(640,690,b,'#fff'))
