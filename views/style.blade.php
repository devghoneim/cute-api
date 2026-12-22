<style>
*{box-sizing:border-box}
.signout{background:transparent;color:#fff;border-color:#50678e;padding:6px 12px}
.account{overflow-wrap:anywhere}
.login-panel a{color:inherit;text-decoration:underline;text-underline-offset:3px;font-weight:600}
.credit{font-size:14px;background:#ecf8f6;color:#075648;padding:10px 14px;border-radius:8px}
.login-page{min-height:100dvh;display:grid;place-items:center;background:radial-gradient(ellipse at top,#203e70,#0e1829 75%)}
.login-panel{width:min(410px,92vw);background:#fff;padding:32px;border-radius:18px;color:#17233d;box-shadow:0 20px 55px #0003}
.login-panel .brand{display:inline-block;color:#264cb6;font-weight:750;margin-bottom:26px}
.login-panel .brand i{color:#116a61}
.login-panel label{font-weight:600;font-size:14px}
.login-panel input{font-size:16px;font-weight:400}
.login-panel button{margin-top:10px;width:100%;padding:12px}
.login-panel [role=alert]{color:#9c2336;background:#fff0f2;padding:10px;border-radius:8px}
[hidden]{display:none!important}
body{margin:0;background:#f5f7fb;color:#17233d;font:15px/1.55 system-ui,sans-serif}
.wrap{width:min(1040px,93%);margin:auto}
header{background:#112140;color:white;padding:17px 0}header strong{font-size:19px}i{font:700 17px monospace;color:#70efd9}
header small{color:#b1c4de}.env{color:#80f0cf;font:14px monospace}.env:before{content:"● ";font-size:11px}
.bar,summary{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.grow{flex:1;min-width:150px}
nav.bar{border-bottom:1px solid #d5ddea;gap:20px}nav a{color:#55647c;padding:16px 2px;border-bottom:3px solid transparent;font-weight:600}
a{text-decoration:none}nav .active,nav a:hover{color:#304cce;border-color:#304cce}
.intro{margin:26px 0 18px}h1{margin:0;font-size:30px;letter-spacing:-1px}
h2{margin:26px 0 10px;font-size:18px}h3{font-size:15px;margin:20px 0 8px}small{color:#66738a;font-weight:400}
input,select,textarea,button,.button{border:1px solid #cbd4e4;border-radius:8px;background:white;font:inherit;padding:9px 13px;color:inherit}
textarea,label input{display:block;width:100%;margin:5px 0 12px}textarea{min-height:76px;resize:vertical}
button,.button,summary,select{cursor:pointer}button,.button{font-size:14px;font-weight:600}
button:hover,.button:hover{border-color:#3754cb}.primary{color:white;background:#314cbd}
details{background:white;border:1px solid #dbe2ef;border-radius:12px;margin-bottom:9px;overflow-wrap:anywhere}
details[open]{border-color:#a5b7e8}summary{padding:16px 18px;font-weight:600}summary:after{content:"+";color:#647493;font-size:18px}
details[open]>summary:after{content:"−"}summary code{display:block;font-weight:400;color:#536586;font-size:14px}
.verb,.badge{font-size:12px;padding:4px 10px;border-radius:18px;color:#264cb6;background:#eaf0ff;font-weight:650}
.verb{border-radius:6px;font-family:monospace;text-align:center;min-width:65px}.GET,.Done{background:#dcf7ee;color:#09664d}
.Updated,.PATCH,.PUT{background:#fff2ce;color:#89560b}.risk,.DELETE{background:#ffeaed;color:#a32138}
article{padding:18px;border-top:1px solid #e0e6f2}
.line{display:grid;grid-template-columns:32% 1fr;gap:10px;border-top:1px solid #e9eef6;padding:8px 0}
del{color:#a32138}ins{color:#09664d}
.note,.console{background:#f6f8fc;padding:12px;margin:14px 0}.console summary{padding:0;justify-content:space-between}
fieldset{padding:0;min-width:0;border:none}label{display:block;margin-top:12px}
pre{color:#daf7ff;background:#112140;padding:14px;overflow:auto;max-height:400px}
p{white-space:pre-wrap}main{padding-bottom:80px}
.controls{padding:14px;background:#e8edf7;border-radius:15px}
.chips{margin-top:12px;gap:5px}
.chips button{background:transparent;border:0;color:#415370;padding:6px 11px;font-size:13px}
.chips span{margin-left:5px;font-variant-numeric:tabular-nums;opacity:.85}
.chips button:hover{background:#fff}
.chips button[aria-pressed=true]{background:#243d7e;color:white}
.filters select{max-width:100%}
details[data-status]{scroll-margin-top:14px}
details[data-status][open]{box-shadow:0 6px 22px #2036690d}
:focus-visible{outline:3px solid #609afa;outline-offset:2px}
@media(prefers-color-scheme:dark){
    .login-panel{background:#17233a;color:#e1eaff;border:1px solid #344866}
    .login-panel .brand,.login-panel .brand i{color:#8ee8d9}
    .credit{background:#133633;color:#9deacf}
    :root{color-scheme:dark}
    body{background:#0e1626;color:#e1eaff}
    header{background:#0b1120}
    details,input,textarea,select,button,.button{background:#17233a;border-color:#344866}
    .controls,.console,.note,.chips button:hover{background:#202f49}
    nav.bar,.line,article{border-color:#344866}
    nav a,small,summary code,.chips button{color:#afc1df}
    nav a:hover,nav .active{color:#a3caff;border-color:#a3caff}
    .primary,.chips button[aria-pressed=true]{background:#335bb9}
    del{color:#ff95ab}ins{color:#7ce0c8}
}
@media(max-width:600px){nav.bar{gap:12px;flex-wrap:nowrap;overflow:auto}nav a{white-space:nowrap}summary{gap:8px;padding:12px}.name{min-width:60%}header small{display:none}.intro h1{width:100%}}
</style>
