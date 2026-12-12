<style>
.doc{max-width:760px;margin:28px auto 0;line-height:1.7}
.doc h1{font-size:clamp(30px,4vw,42px);letter-spacing:-.03em;line-height:1.1;margin:0 0 6px}
.doc .upd{color:var(--muted);margin:0 0 28px}
.doc h2{font-size:22px;letter-spacing:-.01em;margin:34px 0 8px}
.doc ul{padding-left:22px}
.doc li{margin:4px 0}
.doc table{width:100%;border-collapse:collapse;font-size:15px;margin:10px 0}
.doc th,.doc td{text-align:left;padding:9px 8px;border-bottom:1px solid var(--line);vertical-align:top}
.doc{overflow-wrap:break-word}
/* phones: each table row becomes a small card, with the column name before each value */
@media (max-width:640px){
  .doc table,.doc tbody,.doc tr,.doc td{display:block;width:100%}
  .doc tr:first-child{display:none}
  .doc tr{padding:12px 14px;margin:0 0 10px;border:1px solid var(--line);border-radius:14px}
  .doc td{border:0;padding:3px 0}
  .doc td:nth-child(1){font-weight:700}
  .doc td:nth-child(2)::before{content:"When: ";font-weight:700;color:var(--muted)}
  .doc td:nth-child(3)::before{content:"Why: ";font-weight:700;color:var(--muted)}
}
</style>
