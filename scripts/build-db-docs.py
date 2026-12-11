#!/usr/bin/env python3
"""Genera docs/database.html (visor autocontenido) desde docs/database.md.

Uso:
    python3 scripts/build-db-docs.py

- `docs/database.md` es la fuente de verdad; el HTML no se edita a mano.
- Mermaid va embebido desde `docs/assets/mermaid.min.js`: el HTML abre sin internet.
- Valida que las tablas de los diagramas existan en el diccionario.
"""
from __future__ import annotations

import html
import re
from datetime import datetime
from pathlib import Path
from zoneinfo import ZoneInfo

import markdown

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "docs" / "database.md"
OUT = ROOT / "docs" / "database.html"
MERMAID = ROOT / "docs" / "assets" / "mermaid.min.js"


def esc(value: str) -> str:
    return html.escape(value, quote=True)


def slugify(value: str) -> str:
    value = value.lower().strip()
    value = re.sub(r"[`]", "", value)
    value = re.sub(r"[^a-z0-9]+", "-", value)
    return value.strip("-") or "seccion"


def flatten_headings(tokens: list[dict]) -> list[tuple[int, str, str]]:
    """Encabezados de nivel 2 a 4 en orden del documento: (nivel, texto, id)."""
    out: list[tuple[int, str, str]] = []

    def walk(nodes: list[dict]) -> None:
        for node in nodes:
            level = int(node.get("level", 2))
            if 2 <= level <= 4:
                out.append((level, html.unescape(node.get("name", "")).replace("`", ""), node.get("id", "")))
            walk(node.get("children", []))

    walk(tokens)
    return out


def build_toc(headings: list[tuple[int, str, str]]) -> str:
    """Índice lateral: secciones, y dentro del Diccionario cada módulo con sus tablas."""
    parts = ['<ol class="toc">']
    in_dict = False
    open_module = False
    for level, name, anchor in headings:
        if level == 2:
            if open_module:
                parts.append("</ol></li>")
                open_module = False
            in_dict = name == "Diccionario"
            parts.append(f'<li class="toc-h2"><a href="#{esc(anchor)}">{esc(name)}</a></li>')
        elif level == 3:
            if open_module:
                parts.append("</ol></li>")
                open_module = False
            if in_dict:
                parts.append(f'<li class="toc-h3 toc-module"><a href="#{esc(anchor)}">{esc(name)}</a><ol>')
                open_module = True
            else:
                parts.append(f'<li class="toc-h3"><a href="#{esc(anchor)}">{esc(name)}</a></li>')
        elif level == 4 and in_dict and open_module:
            table, _, label = name.partition(":")
            label = label.strip()
            search = esc(f"{table} {label}".lower())
            parts.append(
                f'<li class="toc-h4" data-search="{search}"><a href="#{esc(anchor)}">'
                f"<code>{esc(table.strip())}</code><span>{esc(label)}</span></a></li>"
            )
    if open_module:
        parts.append("</ol></li>")
    parts.append("</ol>")
    return "".join(parts)


def add_anchors(md_html: str) -> str:
    """Quita el h1 (va en la portada) y agrega el enlace «#» a los h2-h4."""
    md_html = re.sub(r"<h1[^>]*>.*?</h1>\n?", "", md_html, count=1, flags=re.S)

    def repl(match: re.Match) -> str:
        level, anchor, content = match.group(1), match.group(2), match.group(3)
        link = f'<a class="anchor" href="#{anchor}" aria-label="Enlace a esta sección">#</a>'
        return f'<h{level} id="{anchor}">{content}{link}</h{level}>'

    return re.sub(r'<h([234]) id="([^"]+)">(.*?)</h\1>', repl, md_html, flags=re.S)


def wrap_mermaid(md_html: str) -> tuple[str, int]:
    """Convierte bloques ```mermaid en <figure> con botón para ampliar."""
    pattern = re.compile(
        r'<pre><code class="language-mermaid">(.*?)</code></pre>', re.S
    )

    def repl(match: re.Match) -> str:
        source = esc(html.unescape(match.group(1)))
        return (
            '<figure class="diagram"><div class="diagram-tools">'
            '<button type="button" class="btn-zoom" title="Ver en grande">⤢ Ampliar</button></div>'
            f'<pre class="mermaid" data-src="{source}">{source}</pre>'
            "</figure>"
        )

    result, count = pattern.subn(repl, md_html)
    return result, count


def validate_entities(md_text: str) -> list[str]:
    tables = set(re.findall(r"^#### `([^`]+)`:", md_text, re.M))
    entities: set[str] = set()
    for block in re.findall(r"```mermaid\n(.*?)```", md_text, re.S):
        if not block.strip().startswith("erDiagram"):
            continue
        # Relaciones: A ||--o{ B : "texto"
        for match in re.finditer(r"^\s*(\w+)\s+[|}o][|o]?--[|o]?[|{o]\s+(\w+)", block, re.M):
            entities.add(match.group(1))
            entities.add(match.group(2))
        # Entidades con atributos: A { ... }
        for match in re.finditer(r"^\s{4}(\w+)\s*\{", block, re.M):
            entities.add(match.group(1))

    known = tables
    warnings = [f'Diagrama: la entidad "{entity}" no está en el diccionario' for entity in sorted(entities - known)]
    return warnings


def main() -> None:
    md_text = SRC.read_text(encoding="utf-8")
    warnings = validate_entities(md_text)

    md = markdown.Markdown(
        extensions=["tables", "fenced_code", "sane_lists", "toc"],
        extension_configs={"toc": {"permalink": False, "toc_depth": "2-4"}},
    )
    body = md.convert(md_text)
    body = add_anchors(body)
    body, diagram_count = wrap_mermaid(body)
    body = body.replace("<table>", '<div class="table-wrap"><table>').replace("</table>", "</table></div>")
    headings = flatten_headings(getattr(md, "toc_tokens", []))
    toc = build_toc(headings)
    nav = "".join(
        f'<a href="#{esc(anchor)}" aria-current="false">{esc(name)}</a>'
        for level, name, anchor in headings
        if level == 2
    )

    tables = len(re.findall(r"^#### `([^`]+)`:", md_text, re.M))
    modules = len(set(re.findall(r"^### M(\d+) ·", md_text, re.M)))
    revisions = 5
    generated = datetime.now(ZoneInfo("America/La_Paz")).strftime("%d/%m/%Y %H:%M")
    mermaid_js = MERMAID.read_text(encoding="utf-8").replace("</script", "<\\/script")

    css = r"""
:root{
  --ground:#F1F5FA; --surface:#FFFFFF; --ink:#0B0B0D; --muted:#566070; --line:#DCE4EE; --line-strong:#B8C4D3;
  --pink:#F3B4D0; --lilac:#D6D0F7; --sky:#CFE2F6; --peach:#F5DCC4; --mint:#CDEFD9;
  --hero:#0B0B0D; --hero-ink:#F1F5FA; --hero-muted:#A9B2C0;
  --accent:#5B45E0; --code-bg:#0E0F13; --code-ink:#E4EAF3; --code-inline:#E4EBF4; --row:#F7F9FC;
  color-scheme:light;
}
:root[data-theme="dark"]{
  --ground:#0F1014; --surface:#17181E; --ink:#EDF1F7; --muted:#A1AAB8; --line:#262933; --line-strong:#3A3F4C;
  --hero:#060608; --hero-ink:#EDF1F7; --hero-muted:#9AA3B2;
  --accent:#B1A4FF; --code-inline:#23262E; --row:#1B1C23;
  color-scheme:dark;
}
*{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:72px}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
body{margin:0;background:var(--ground);color:var(--ink);font:400 15.5px/1.6 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;-webkit-font-smoothing:antialiased}
a{color:inherit}
code{font-family:ui-monospace,'SFMono-Regular','JetBrains Mono',Menlo,Consolas,monospace;font-size:.86em;background:var(--code-inline);padding:1px 6px;border-radius:6px;white-space:nowrap}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}

/* Portada */
.hero{background:var(--hero);color:var(--hero-ink);padding:26px 0 48px}
.wrap{max-width:1480px;margin:0 auto;padding-inline:24px}
.brand{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.logo{font-weight:600;font-size:18px;letter-spacing:-.02em;display:flex;align-items:center;gap:8px}
.logo i{width:10px;height:10px;border-radius:50%;background:var(--peach);display:inline-block}
.tag{border:1px solid rgba(255,255,255,.2);border-radius:999px;padding:6px 14px;font-size:13px;color:var(--hero-muted)}
.hero h1{font-size:clamp(40px,6.6vw,76px);line-height:.98;letter-spacing:-.04em;font-weight:600;margin:44px 0 0}
.hero h1 span{display:block;color:var(--hero-muted);font-weight:300;font-size:.55em;letter-spacing:-.02em;margin-top:10px}
.lede{max-width:80ch;color:var(--hero-muted);font-size:17px;margin:20px 0 0}
.stack{display:flex;flex-wrap:wrap;gap:8px;margin-top:20px}
.stack span{background:rgba(255,255,255,.08);border-radius:999px;padding:6px 14px;font-size:13.5px}
.stats{display:flex;flex-wrap:wrap;gap:40px;margin-top:34px}
.stats div{font-size:14px;color:var(--hero-muted)}
.stats b{display:block;font-size:42px;line-height:1;font-weight:600;color:var(--hero-ink);letter-spacing:-.03em;font-variant-numeric:tabular-nums;margin-bottom:6px}

/* Barra superior */
.nav{position:sticky;top:0;z-index:30;background:color-mix(in srgb,var(--ground) 86%,transparent);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.nav .wrap{display:flex;align-items:center;gap:4px;padding-block:9px}
.nav .links{display:flex;gap:4px;overflow-x:auto;scrollbar-width:none;flex:1}
.nav .links::-webkit-scrollbar{display:none}
.nav a{flex:none;padding:6px 14px;border-radius:999px;text-decoration:none;font-size:13.5px;font-weight:500}
.nav a:hover{background:var(--surface)}
.nav a[aria-current="true"]{background:var(--ink);color:var(--ground)}
.icon-btn{flex:none;border:1px solid var(--line);background:var(--surface);color:var(--ink);border-radius:999px;padding:6px 12px;font:inherit;font-size:13px;cursor:pointer}
.icon-btn:hover{border-color:var(--line-strong)}

/* Cuerpo */
.layout{display:grid;grid-template-columns:290px minmax(0,1fr);gap:40px;max-width:1480px;margin:0 auto;padding:32px 24px 120px}
aside{position:sticky;top:64px;align-self:start;max-height:calc(100vh - 80px);overflow:auto;padding-right:6px;scrollbar-width:thin}
.search{width:100%;border:1px solid var(--line);background:var(--surface);color:var(--ink);border-radius:12px;padding:9px 12px;font:inherit;font-size:14px;margin-bottom:12px}
.toc,.toc ol{list-style:none;margin:0;padding:0}
.toc a{display:block;text-decoration:none;border-radius:8px;padding:4px 10px;font-size:13.5px;color:var(--muted)}
.toc a:hover{background:var(--surface);color:var(--ink)}
.toc a.active{background:var(--surface);color:var(--ink);box-shadow:inset 3px 0 0 var(--accent)}
.toc-h2>a{color:var(--ink);font-weight:600;margin-top:6px}
.toc-h3>a{padding-left:20px}
.toc-module>a{font-weight:500;color:var(--ink)}
.toc-h4 a{padding-left:30px;display:flex;gap:8px;align-items:baseline}
.toc-h4 code{background:none;padding:0;font-size:12.5px;color:var(--ink)}
.toc-h4 span{font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.toc-h4.hidden,.toc-module.hidden{display:none}

main{min-width:0}
main h2{font-size:clamp(26px,3.2vw,36px);letter-spacing:-.03em;line-height:1.1;font-weight:600;margin:64px 0 14px;padding-top:8px;border-top:1px solid var(--line)}
main h2:first-child{margin-top:0;border-top:0}
main h3{font-size:21px;letter-spacing:-.02em;margin:40px 0 10px}
main h4{font-size:17px;margin:34px 0 8px;padding:14px 18px;background:var(--surface);border:1px solid var(--line);border-radius:16px 16px 0 0;border-bottom:0}
main h4 code{font-size:.95em;background:var(--lilac);color:#0B0B0D}
main h4+p{max-width:none;margin-top:0;padding:0 18px 12px;background:var(--surface);border:1px solid var(--line);border-top:0;border-bottom:0}
main h4+p+.table-wrap{border-radius:0 0 16px 16px;margin-top:0}
main p,main li{max-width:100ch}
.anchor{opacity:0;margin-left:8px;text-decoration:none;color:var(--muted);font-weight:400}
h2:hover .anchor,h3:hover .anchor,h4:hover .anchor{opacity:1}
blockquote{margin:16px 0;padding:10px 16px;border-left:3px solid var(--accent);background:var(--surface);border-radius:0 12px 12px 0;color:var(--muted)}

.table-wrap{overflow-x:auto;background:var(--surface);border:1px solid var(--line);border-radius:16px;margin:14px 0}
table{border-collapse:collapse;width:100%;font-size:14px}
th{text-align:left;font-weight:600;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);background:var(--row);padding:10px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
td{padding:9px 12px;border-bottom:1px solid var(--line);vertical-align:top}
tr:last-child td{border-bottom:0}
tbody tr:hover td{background:var(--row)}
td code{white-space:normal;word-break:break-word}
td:first-child code,td:nth-child(2) code{white-space:nowrap}

pre.code{background:var(--code-bg);color:var(--code-ink);padding:16px;border-radius:14px;overflow:auto}
pre.code code{background:none;padding:0;white-space:pre}

/* Diagramas */
.diagram{margin:18px 0;background:var(--surface);border:1px solid var(--line);border-radius:22px;padding:14px;position:relative}
.diagram-tools{display:flex;justify-content:flex-end;margin-bottom:6px}
.btn-zoom{border:1px solid var(--line);background:var(--ground);color:var(--ink);border-radius:999px;padding:4px 12px;font:inherit;font-size:12.5px;cursor:pointer}
pre.mermaid{margin:0;overflow:auto;background:none;text-align:center;min-height:60px;font-size:13px}
pre.mermaid:not([data-processed]){color:var(--muted);text-align:left;white-space:pre-wrap}
pre.mermaid svg{max-width:none;height:auto}

.overlay{position:fixed;inset:0;z-index:100;background:var(--ground);display:none;flex-direction:column}
.overlay.open{display:flex}
.overlay-bar{display:flex;gap:8px;align-items:center;padding:12px 18px;border-bottom:1px solid var(--line);background:var(--surface)}
.overlay-bar span{flex:1;font-size:13px;color:var(--muted)}
.overlay-stage{flex:1;overflow:auto;cursor:grab;padding:24px}
.overlay-stage:active{cursor:grabbing}
.overlay-stage svg{max-width:none!important;transform-origin:0 0}

.warn{background:#FFF4E0;color:#5A3B00;border:1px solid #F5DCC4;border-radius:14px;padding:12px 16px;margin:0 0 24px;font-size:14px}
.foot{color:var(--muted);font-size:13px;margin-top:80px;border-top:1px solid var(--line);padding-top:16px}

@media (max-width: 980px){
  .layout{grid-template-columns:1fr}
  aside{position:static;max-height:none}
}
@media print{
  .nav,aside,.btn-zoom,.icon-btn{display:none}
  .layout{display:block}
  .hero{padding:10px 0}
}

/* En TalitaCumi muchas tablas no llevan párrafo: el encabezado se une directo a la tabla. */
main h4:has(+.table-wrap){margin-bottom:0}
main h4+.table-wrap{margin-top:0;border-top:0;border-radius:0 0 16px 16px}
.top{position:fixed;right:20px;bottom:20px;z-index:20;border:1px solid var(--line);background:var(--surface);color:var(--ink);border-radius:999px;padding:9px 14px;font:inherit;font-size:13px;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.12)}
.top:hover{border-color:var(--line-strong)}
@media print{.top{display:none}main h4,.table-wrap,.diagram{break-inside:avoid}}
"""

    js = r"""
(function(){
  var root = document.documentElement;
  var saved = localStorage.getItem('tc-theme');
  var theme = saved || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  root.setAttribute('data-theme', theme);

  function renderDiagrams(){
    var nodes = document.querySelectorAll('pre.mermaid');
    nodes.forEach(function(n){ n.removeAttribute('data-processed'); n.textContent = n.getAttribute('data-src'); });
    mermaid.initialize({
      startOnLoad:false, securityLevel:'strict', theme: root.getAttribute('data-theme') === 'dark' ? 'dark' : 'default',
      er:{ useMaxWidth:true, layoutDirection:'TB' }, flowchart:{ useMaxWidth:true },
      themeVariables:{ fontFamily:'system-ui,-apple-system,Segoe UI,sans-serif' }
    });
    mermaid.run({ nodes: nodes }).catch(function(e){ console.error(e); });
  }
  renderDiagrams();

  document.getElementById('theme').addEventListener('click', function(){
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    localStorage.setItem('tc-theme', next);
    renderDiagrams();
  });

  // Buscador del índice
  var q = document.getElementById('q');
  q.addEventListener('input', function(){
    var v = q.value.trim().toLowerCase();
    document.querySelectorAll('.toc-module').forEach(function(m){
      var any = false;
      m.querySelectorAll('.toc-h4').forEach(function(li){
        var hit = !v || li.getAttribute('data-search').indexOf(v) !== -1;
        li.classList.toggle('hidden', !hit); if (hit) any = true;
      });
      m.classList.toggle('hidden', !!v && !any);
    });
  });
  q.addEventListener('keydown', function(e){
    if (e.key === 'Enter'){ var first = document.querySelector('.toc-h4:not(.hidden) a'); if (first) first.click(); }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === '/' && document.activeElement !== q){ e.preventDefault(); q.focus(); }
    if (e.key === 'Escape') closeOverlay();
  });

  // Sección visible → barra superior e índice
  var navLinks = {}; document.querySelectorAll('.nav .links a').forEach(function(a){ navLinks[a.getAttribute('href').slice(1)] = a; });
  var tocLinks = {}; document.querySelectorAll('.toc a').forEach(function(a){ tocLinks[a.getAttribute('href').slice(1)] = a; });
  var currentH2 = null;
  var obs = new IntersectionObserver(function(entries){
    entries.forEach(function(en){
      if (!en.isIntersecting) return;
      var el = en.target, id = el.id;
      if (el.tagName === 'H2'){ currentH2 = id; Object.keys(navLinks).forEach(function(k){ navLinks[k].setAttribute('aria-current', k === id ? 'true' : 'false'); }); }
      Object.keys(tocLinks).forEach(function(k){ tocLinks[k].classList.toggle('active', k === id); });
      var t = tocLinks[id]; if (t) t.scrollIntoView({ block:'nearest' });
    });
  }, { rootMargin:'-70px 0px -75% 0px' });
  document.querySelectorAll('main h2, main h3, main h4').forEach(function(h){ obs.observe(h); });

  // Ampliar diagrama
  var overlay = document.getElementById('overlay'), stage = document.getElementById('stage'), scale = 1, svg = null;
  function apply(){ if (svg){ svg.style.transform = 'scale(' + scale + ')'; } document.getElementById('zv').textContent = Math.round(scale * 100) + '%'; }
  function closeOverlay(){ overlay.classList.remove('open'); stage.innerHTML = ''; document.body.style.overflow = ''; }
  document.querySelectorAll('.btn-zoom').forEach(function(b){
    b.addEventListener('click', function(){
      var src = b.closest('.diagram').querySelector('pre.mermaid svg'); if (!src) return;
      svg = src.cloneNode(true); svg.removeAttribute('style'); var vb = src.viewBox.baseVal; if (vb && vb.width){ svg.setAttribute('width', vb.width); svg.setAttribute('height', vb.height); } svg.style.maxWidth = 'none';
      stage.innerHTML = ''; stage.appendChild(svg); scale = 1; apply();
      overlay.classList.add('open'); document.body.style.overflow = 'hidden';
    });
  });
  document.getElementById('zin').onclick = function(){ scale = Math.min(scale * 1.25, 6); apply(); };
  document.getElementById('zout').onclick = function(){ scale = Math.max(scale / 1.25, .2); apply(); };
  document.getElementById('zreset').onclick = function(){ scale = 1; apply(); };
  document.getElementById('zclose').onclick = closeOverlay;
  stage.addEventListener('wheel', function(e){ if (!e.ctrlKey && !e.metaKey) return; e.preventDefault(); scale = Math.min(Math.max(scale * (e.deltaY < 0 ? 1.1 : 1 / 1.1), .2), 6); apply(); }, { passive:false });
  var drag = null;
  stage.addEventListener('mousedown', function(e){ drag = { x:e.clientX, y:e.clientY, l:stage.scrollLeft, t:stage.scrollTop }; });
  window.addEventListener('mousemove', function(e){ if (!drag) return; stage.scrollLeft = drag.l - (e.clientX - drag.x); stage.scrollTop = drag.t - (e.clientY - drag.y); });
  window.addEventListener('mouseup', function(){ drag = null; });
})();
"""

    warnings_html = ""
    if warnings:
        warnings_html = (
            '<div class="warn"><b>Avisos del generador:</b><ul>'
            + "".join(f"<li>{esc(w)}</li>" for w in warnings)
            + "</ul></div>"
        )

    html_doc = f"""<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>TalitaCumi · Base de datos</title>
<!-- Generado por scripts/build-db-docs.py desde docs/database.md. No editar a mano. -->
<style>{css}</style>
</head>
<body>
<header class="hero">
  <div class="wrap">
    <div class="brand"><div class="logo"><i></i>TalitaCumi</div><div class="tag">Base de datos · MySQL 8.4</div></div>
    <h1>Base de datos<span>TalitaCumi · Centro Integral de Desarrollo Infantil</span></h1>
    <p class="lede">Diseño del esquema para las 39 historias de usuario, 10 módulos y 5 revisiones. Pacientes globales, operaciones por sucursal, precios congelados y próximo pago calculado.</p>
    <div class="stats">
      <div><b>{tables}</b>tablas</div>
      <div><b>{modules}</b>módulos</div>
      <div><b>{revisions}</b>revisiones</div>
      <div><b>{diagram_count}</b>diagramas</div>
    </div>
  </div>
</header>
<nav class="nav" aria-label="Secciones">
  <div class="wrap"><div class="links">{nav}</div><button class="icon-btn" type="button" onclick="window.print()" title="Imprimir">Imprimir</button><button class="icon-btn" id="theme" type="button" title="Cambiar tema">◐ Tema</button></div>
</nav>
<div class="layout">
  <aside aria-label="Índice">
    <input id="q" class="search" type="search" placeholder="Buscar tabla…  ( / )" autocomplete="off">
    {toc}
  </aside>
  <main>
    {warnings_html}
    {body}
    <p class="foot">Generado el {esc(generated)} desde <code>docs/database.md</code> con <code>python3 scripts/build-db-docs.py</code>.</p>
  </main>
</div>
<button class="top" type="button" onclick="window.scrollTo({{top:0,behavior:'smooth'}})">↑ Arriba</button>
<div class="overlay" id="overlay" role="dialog" aria-modal="true" aria-label="Diagrama ampliado">
  <div class="overlay-bar">
    <span>Ctrl + rueda para zoom · arrastra para moverte · Esc para cerrar</span>
    <button class="icon-btn" id="zout" type="button">−</button>
    <button class="icon-btn" id="zreset" type="button"><span id="zv">100%</span></button>
    <button class="icon-btn" id="zin" type="button">+</button>
    <button class="icon-btn" id="zclose" type="button">Cerrar ✕</button>
  </div>
  <div class="overlay-stage" id="stage"></div>
</div>
<script>{mermaid_js}</script>
<script>{js}</script>
</body>
</html>
"""
    OUT.write_text(html_doc, encoding="utf-8")
    print(f"Generado {OUT.relative_to(ROOT)} · {tables} tablas · {diagram_count} diagramas")
    if warnings:
        print("Avisos:")
        for warning in warnings:
            print(f" - {warning}")


if __name__ == "__main__":
    main()
