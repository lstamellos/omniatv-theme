/* Reply form in the forum replies under an article. Settings in window.otvDR (inc/forum-reply.php). */
(function(){var c=window.otvDR,a=document.getElementById('wpdc-comments');if(!c||!a)return;var s=c.s,to=0,quoted='',f,tl,tn,ta,btn,msg;
function el(t,p,x){var e=document.createElement(t);if(p)for(var k in p)e[k]=p[k];if(x)e.textContent=x;return e}
function num(art){var m=(art.getAttribute('data-otv-dr')||'').match(/\/(\d+)\/?$/);return m?+m[1]:0}
function say(t,e,link){msg.hidden=false;msg.className='otv-dr__msg'+(e?' is-error':'');msg.textContent=t;if(link)msg.append(' ',el('a',{href:link,target:'_blank',rel:'noopener'},s.view))}
/* A short quote of the comment, so that the reply shows what it answers, here and in the forum. */
function quote(art,n){var u=art.querySelector('.otv-fc__user')||art.querySelector('.fn'),b=art.querySelector('.comment-content');if(!u||!b)return'';
b=b.cloneNode(true);b.querySelectorAll('aside,blockquote,.meta,pre').forEach(function(x){x.remove()});b.querySelectorAll('img.emoji').forEach(function(x){x.replaceWith(x.alt)});
var t=Array.from(b.textContent.replace(/\[\/?quote[^\]]*\]/gi,'').replace(/\s+/g,' ').trim());if(!t.length)return'';
if(t.length>200)t=t.slice(0,200).join('').replace(/\s+\S*$/,'')+'…';else t=t.join('');
return'[quote="'+u.textContent.trim()+', post:'+n+', topic:'+c.topic+'"]\n'+t+'\n[/quote]\n\n'}
/* Swaps the quote put in before (if the reader left it as it was) for another, or for nothing. */
function setQuote(q){var v=ta.value;if(quoted&&v.indexOf(quoted.trim())>-1)v=v.replace(quoted.trim(),'').replace(/^\s+/,'');quoted=q;ta.value=q+v}
function build(){f=el('form',{className:'otv-dr',noValidate:true});f.appendChild(el('h3',{className:'otv-dr__h'},s.heading));
if(!c.api){f.appendChild(el('a',{className:'otv-dr__btn otv-dr__login',href:c.login},s.login));return}
tl=el('p',{className:'otv-dr__to',hidden:true});tn=el('span');var cx=el('button',{type:'button'},s.cancel);tl.append(tn,' · ',cx);
ta=el('textarea',{name:'raw',maxLength:c.max,placeholder:s.placeholder,rows:4});ta.setAttribute('aria-label',s.heading);
var bar=el('div',{className:'otv-dr__bar'});btn=el('button',{type:'submit',className:'otv-dr__btn'},s.submit);msg=el('p',{className:'otv-dr__msg',hidden:true});msg.setAttribute('role','status');
bar.append(el('p',{className:'otv-dr__hint'},s.hint),btn);f.append(tl,ta,bar,msg);
cx.onclick=function(){to=0;tl.hidden=true;setQuote('')};
a.addEventListener('click',function(e){var b=e.target.closest('.otv-dr-reply');if(!b)return;var art=b.closest('article');to=num(art);var u=art.querySelector('.fn'),name=u&&u.textContent.trim()||(art.querySelector('.otv-fc__user')||{}).textContent||'';tn.textContent=s.replying_to.replace('%s',name);tl.hidden=!to;setQuote(to?quote(art,to):'');f.scrollIntoView({block:'nearest'});ta.focus();ta.setSelectionRange(ta.value.length,ta.value.length)});
ta.addEventListener('keydown',function(e){if(e.key==='Enter'&&(e.ctrlKey||e.metaKey))f.requestSubmit()});
f.onsubmit=function(e){e.preventDefault();var v=ta.value.trim();if(!v||v===quoted.trim()){ta.focus();return}btn.disabled=true;btn.textContent=s.sending;msg.hidden=true;
fetch(c.api,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':c.nonce},body:JSON.stringify({post_id:c.post,raw:v,reply_to:to})})
.then(function(r){return r.json().catch(function(){return{}}).then(function(d){return{ok:r.ok,d:d}})}).then(function(x){var d=x.d||{};
if(!x.ok){say(d.message||s.error,1);return}ta.value='';quoted='';to=0;tl.hidden=true;
if(d.status==='queued'){say(s.queued);return}
if(d.html)a.innerHTML=d.html;go();say(s.posted,0,d.url)})
.catch(function(){say(s.error,1)}).finally(function(){btn.disabled=false;btn.textContent=s.submit})}}
function go(){var r=a.querySelector('.comment-respond');if(!r)return;if(!f)build();if(!r.contains(f))r.insertBefore(f,r.firstChild);
if(c.api)a.querySelectorAll('article[data-otv-dr]').forEach(function(art){if(!art.querySelector('.otv-dr-reply')&&num(art))art.appendChild(el('button',{type:'button',className:'otv-dr-reply'},s.reply))})}
go();new MutationObserver(go).observe(a,{childList:true});})();
