<style>
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.formwrap{max-width:560px;margin:28px auto 0}
.formwrap.wide{max-width:760px}
.formwrap h1{margin:0 0 6px;font-size:clamp(28px,4vw,38px);letter-spacing:-.03em;line-height:1.1}
.formwrap .lead{margin:0 0 22px;color:var(--muted)}
.box{border:1px solid var(--line);border-radius:20px;padding:24px;margin-bottom:20px;background:#fff}
.box h2{margin:0 0 14px;font-size:20px;letter-spacing:-.01em}
.field{margin-bottom:16px}
.field label,.field .lbl{display:block;font-weight:700;font-size:14.5px;margin-bottom:6px}
.field .help{display:block;font-size:13px;color:var(--muted);margin-top:5px;font-weight:500}
.field input[type=text],.field input[type=email],.field input[type=password],.field input[type=number],.field input[type=month],.field select,.field textarea{
  width:100%;font:inherit;font-size:16px;padding:12px 14px;border:1.5px solid #D9DAE3;border-radius:12px;background:#fff;color:var(--ink)}
.field textarea{min-height:180px;resize:vertical;line-height:1.55}
.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:var(--hibiscus);box-shadow:0 0 0 3px var(--hibiscus-soft)}
.field.err input,.field.err textarea,.field.err select{border-color:#D93636}
.err-msg{display:block;color:#B42318;font-size:13.5px;font-weight:600;margin-top:5px}
.check{display:flex;gap:10px;align-items:flex-start;font-size:14.5px;margin-bottom:10px;line-height:1.45}
.check input{width:20px;height:20px;margin-top:1px;accent-color:var(--hibiscus);flex:none}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 22px;border-radius:14px;font:inherit;font-weight:800;font-size:16px;text-decoration:none;border:0;cursor:pointer}
.btn.primary{background:var(--hibiscus-btn);color:#fff}.btn.primary:hover{background:var(--hibiscus-dark)}
.btn.ghost{background:#fff;border:2px solid var(--line);color:var(--ink)}.btn.ghost:hover{border-color:var(--hibiscus)}
.btn.danger{background:#fff;border:2px solid #F3C5C5;color:#B42318}.btn.danger:hover{background:#FFF1F1}
.btn.small{min-height:38px;padding:0 14px;font-size:14px;border-radius:10px}
.alt{margin-top:16px;font-size:14.5px;color:var(--muted)}
.alt a{font-weight:700}
.note{font-size:13.5px;color:var(--muted)}
.starpick{display:inline-flex;flex-direction:row-reverse;gap:4px}
.starpick input{position:absolute;opacity:0;width:1px;height:1px}
.starpick label{cursor:pointer;color:#D9DAE3;margin:0}
.starpick label svg{width:40px;height:40px;display:block}
.starpick input:checked ~ label,.starpick label:hover,.starpick label:hover ~ label{color:var(--hibiscus)}
.starpick input:focus-visible + label{outline:2px solid var(--hibiscus);border-radius:6px}
.pill{display:inline-block;font-size:12px;font-weight:800;padding:3px 9px;border-radius:8px;background:#F4F4F8}
.pill.published{background:#E3F6EF;color:#0B5A43}.pill.pending{background:#FFF4DB;color:#8A5A00}.pill.rejected,.pill.removed{background:#FFE8E8;color:#9B1C1C}
</style>
