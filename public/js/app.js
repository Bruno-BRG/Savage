/* ==========================================================================
   SAVAGE SOLO — interface (Alpine.js)
   As rolagens acontecem no servidor (Laravel). Aqui ficam a ficha, os cálculos
   de pontos e os pedidos ao servidor.
   ========================================================================== */
(function () {
  'use strict';

  const GAME = window.GAME || {};
  const CSRF = document.querySelector('meta[name=csrf-token]')?.content;

  /* ---------------- utilidades ---------------- */
  const SW = window.SW = {
    GAME,
    RANKS: ['Novato', 'Experiente', 'Veterano', 'Heroico', 'Lendário'],
    RANK_LETTER: { N: 0, E: 1, V: 2, H: 3, L: 4 },
    ATTR_ABBR: { Agi: 'agi', Ast: 'ast', Esp: 'esp', For: 'for', Vig: 'vig' },

    async api(url, body = {}, method = 'POST') {
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: method === 'GET' ? undefined : JSON.stringify(body),
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(json.message || ('Erro ' + res.status));
      return json;
    },

    /** passo 1 = d4 ... 5 = d12, 6 = d12+1 */
    die(step) { if (step <= 0) return 'd4-2'; if (step <= 5) return 'd' + (2 + step * 2); return 'd12+' + (step - 5); },
    sides(step) { return step <= 0 ? 4 : Math.min(12, 2 + step * 2); },
    bonus(step) { return step <= 0 ? -2 : Math.max(0, step - 5); },
    rankOf(advances) { return Math.min(4, Math.floor(advances / 4)); },
    sign(n) { return n > 0 ? '+' + n : String(n); },
    debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; },
    norm(s) { return (s || '').toString().normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); },
    clone(o) { return JSON.parse(JSON.stringify(o)); },
    time(iso) { try { return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); } catch (e) { return ''; } },

    /** Envia as entradas novas do diário para quem estiver ouvindo (diário e log da ficha). */
    publish(entries) { window.dispatchEvent(new CustomEvent('sw-entries', { detail: entries })); },
    toast(msg) { window.dispatchEvent(new CustomEvent('sw-toast', { detail: msg })); },
  };

  const THEME_CHROME = {
    frost: '#4e586d', gold: '#5b5242', ember: '#6b4a43',
    verdant: '#476150', arcane: '#54497a', moss: '#35473e',
  };
  let deferredInstall = null;
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstall = e;
    window.dispatchEvent(new CustomEvent('sw-pwa-ready'));
  });
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
  }

  document.addEventListener('alpine:init', () => {

    /* ============ casca: menu, gaveta, tema, PWA ============ */
    Alpine.data('shell', () => ({
      menu: false,
      drawer: localStorage.getItem('sw.drawer') !== '0' && window.innerWidth >= 1024,
      theme: localStorage.getItem('sw.theme') || 'frost',
      canInstall: !!deferredInstall,
      toasts: [],
      init() {
        document.body.classList.toggle('drawer-open', this.drawer);
        this.syncThemeColor(this.theme);
        this.$watch('drawer', v => { document.body.classList.toggle('drawer-open', v); localStorage.setItem('sw.drawer', v ? '1' : '0'); });
        window.addEventListener('sw-toast', e => this.toast(e.detail));
        window.addEventListener('sw-pwa-ready', () => { this.canInstall = true; });
        window.addEventListener('appinstalled', () => { this.canInstall = false; deferredInstall = null; this.toast('Savage Solo instalado!'); });
        const mq = window.matchMedia('(max-width: 1023px)');
        mq.addEventListener?.('change', (e) => { if (e.matches && this.drawer) this.drawer = false; });
      },
      syncThemeColor(t) {
        const meta = document.querySelector('meta[name=theme-color]');
        if (meta && THEME_CHROME[t]) meta.setAttribute('content', THEME_CHROME[t]);
      },
      setTheme(t) {
        this.theme = t;
        document.documentElement.dataset.theme = t;
        localStorage.setItem('sw.theme', t);
        this.syncThemeColor(t);
      },
      async installPwa() {
        if (!deferredInstall) return;
        deferredInstall.prompt();
        const choice = await deferredInstall.userChoice.catch(() => null);
        if (choice?.outcome === 'accepted') this.canInstall = false;
        deferredInstall = null;
        this.menu = false;
      },
      toast(msg) { const id = Date.now() + Math.random(); this.toasts.push({ id, msg }); setTimeout(() => { this.toasts = this.toasts.filter(x => x.id !== id); }, 4200); },
    }));

    /* ============ mesa da campanha ============ */
    Alpine.data('play', (cfg) => ({
      c: cfg.campaign,                 // {id, name, chaos_factor, scene, scene_title, threads, npcs, combat, notes, setting}
      urls: cfg.urls,
      journal: cfg.journal,            // mais novas primeiro
      heroes: cfg.heroes,              // [{id, name, data}]
      tab: cfg.tab || 'aventura',
      saving: '',
      // oráculo
      question: '', odds: '50_50', method: localStorage.getItem('sw.method') || 'chart', fateContext: 'normal', last: null,
      element: (GAME.mythic?.elements || [])[0] || '',
      sceneTitle: '', endSummary: '',
      // tabelas na gaveta
      tableTab: 'mythic',
      wordTable: 'acoes:0',
      wordLookup: '',
      // dados
      dr: { die: 8, mod: 0, wild: true, target: 4, label: '' },
      dmg: { expr: '2d6', raise: false, toughness: '', ap: 0, armor: 0, label: '' },
      expr: '2d6', tableMod: 0, ref: '',
      noteText: '',
      bestiaryOpen: false, bq: '',

      init() {
        this.c.threads ||= []; this.c.npcs ||= []; this.c.keyed_scenes ||= [];
        this.c.chaos_flavor ||= 'standard';
        this.c.combat ||= { round: 0, combatants: [] };
        this.c.combat.combatants ||= [];
        this.save = SW.debounce(this.saveNow.bind(this), 700);
        ['c.threads', 'c.npcs', 'c.keyed_scenes', 'c.notes', 'c.name', 'c.setting', 'c.scene_title', 'c.combat.combatants'].forEach(k => this.$watch(k, () => this.save(), { deep: true }));
        this.$watch('method', v => localStorage.setItem('sw.method', v));
        window.addEventListener('sw-entries', e => { this.journal = [...e.detail.slice().reverse(), ...this.journal]; });
        const u = new URL(location.href);
        this.$watch('tab', t => { u.searchParams.set('tab', t); history.replaceState(null, '', u); });
      },

      async saveNow(extra = {}) {
        this.saving = 'salvando…';
        try {
          await SW.api(this.urls.update, Object.assign({
            name: this.c.name, setting: this.c.setting, scene_title: this.c.scene_title,
            chaos_flavor: this.c.chaos_flavor,
            threads: this.c.threads, npcs: this.c.npcs, keyed_scenes: this.c.keyed_scenes,
            notes: this.c.notes, combat: this.c.combat,
          }, extra), 'PUT');
          this.saving = 'salvo';
        } catch (e) { this.saving = 'erro ao salvar'; SW.toast(e.message); }
      },

      async act(url, body = {}) {
        try {
          const r = await SW.api(url, body);
          if (r.campaign) Object.assign(this.c, r.campaign);
          if (r.entries?.length) SW.publish(r.entries);
          return r;
        } catch (e) { SW.toast(e.message); return null; }
      },

      /* --- Mythic --- */
      async setChaos(n) { this.c.chaos_factor = n; await this.saveNow({ chaos_factor: n }); },
      async setChaosFlavor(f) {
        this.c.chaos_flavor = f;
        if (f === 'none') this.c.chaos_factor = 5;
        await this.saveNow({ chaos_flavor: f, chaos_factor: this.c.chaos_factor });
      },
      async ask() {
        const r = await this.act(this.urls.fate, { question: this.question, odds: this.odds, method: this.method, context: this.fateContext });
        if (r) { this.last = { kind: 'fate', ...r.result, question: this.question, extra: r.entries.slice(1) }; this.question = ''; }
      },
      async randomEvent() { const r = await this.act(this.urls.event); if (r) this.last = { kind: 'event', ...r.result }; },
      async meaning(table, kind = 'meaning') { const r = await this.act(this.urls.meaning, { table, kind }); if (r) this.last = { kind: 'meaning', ...r.result }; },
      async discoverThread(t) {
        const r = await this.act(this.urls.discovery, { thread: t.name || 'Enredo', progress: +(t.progress || 0) });
        if (r?.result) {
          const max = +(t.size || 10);
          t.progress = Math.min(max, +(t.progress || 0) + (r.result.delta || 0));
          if (r.result.flashpoint) {
            t.fp ||= {};
            const block = Math.min(Math.ceil((t.progress || 1) / 5) * 5, max - 5);
            if (block >= 5) t.fp[block] = true;
          }
          this.last = { kind: 'discovery', thread: t.name || 'Enredo', ...r.result };
          SW.toast('Descoberta: ' + r.result.label);
        }
      },
      async newScene(manual = false) {
        const r = await this.act(this.urls.scene, { title: this.sceneTitle, manual });
        if (r) {
          if (!manual) this.last = { kind: 'scene', ...r.result };
          this.c.scene_title = this.sceneTitle;
          this.sceneTitle = '';
          if (manual) SW.toast('Cena ' + this.c.scene + ' iniciada');
        }
      },
      get wordTableOptions() {
        const opts = [];
        const mt = GAME.mythic?.meaning_tables || {};
        Object.entries(mt).forEach(([k, t]) => {
          (t.parts || []).forEach((p, idx) => opts.push({ key: k + ':' + idx, label: t.name + ' — ' + p.name + ' (' + p.words.length + ')' }));
        });
        const et = GAME.mythic?.element_tables || {};
        Object.entries(et).forEach(([name, words]) => {
          opts.push({ key: 'el:' + name, label: name + ' (' + words.length + ')' });
        });
        return opts;
      },
      get currentWords() {
        let list = [];
        if (this.wordTable.startsWith('el:')) {
          list = (GAME.mythic?.element_tables || {})[this.wordTable.slice(3)] || [];
        } else {
          const [k, idx] = this.wordTable.split(':');
          list = GAME.mythic?.meaning_tables?.[k]?.parts?.[+idx]?.words || [];
        }
        const q = SW.norm(this.wordLookup).trim();
        return list.map((w, i) => ({ n: i + 1, w })).filter(x => !q || String(x.n) === q || SW.norm(x.w).includes(q));
      },
      rollCurrentWordTable() {
        if (this.wordTable.startsWith('el:')) return this.meaning(this.wordTable.slice(3), 'element');
        return this.meaning(this.wordTable.split(':')[0], 'meaning');
      },
      async endScene(inControl) {
        const r = await this.act(this.urls.endScene, { in_control: inControl, summary: this.endSummary });
        if (r) this.endSummary = '';
      },
      chanceFor(oddsKey, cf = null) { return SW.fateChance(oddsKey, cf ?? this.c.chaos_factor, this.c.chaos_flavor); },
      exYesFor(ch) { return ch <= 1 ? '—' : (ch >= 99 ? '1–20' : '1–' + Math.floor(ch / 5)); },
      exNoFor(ch) { return ch >= 99 ? '—' : (ch <= 1 ? '81–100' : (101 - Math.floor((100 - ch) / 5)) + '–100'); },
      addThread() { this.c.threads.push({ name: '', weight: 1, progress: 0, size: 10, fp: {}, closed: false }); },
      addNpc() { this.c.npcs.push({ name: '', weight: 1, notes: '' }); },
      addKeyedScene() { this.c.keyed_scenes.push({ trigger: '', event: '', count: 0, max: 0, done: false }); },

      /* --- dados --- */
      rollTrait() { return this.act(this.urls.trait, { die: +this.dr.die, mod: +this.dr.mod || 0, wild: this.dr.wild, target: +this.dr.target || 4, label: this.dr.label || ('d' + this.dr.die) }); },
      rollDamage() {
        return this.act(this.urls.damage, {
          expr: this.dmg.expr, raise: this.dmg.raise, label: this.dmg.label || 'Dano',
          toughness: this.dmg.toughness === '' ? null : +this.dmg.toughness, ap: +this.dmg.ap || 0, armor: +this.dmg.armor || 0,
        });
      },
      rollExpr(e) { return this.act(this.urls.dice, { expr: e || this.expr, explode: false }); },
      rollTable(key) { return this.act(this.urls.table, { key, mod: +this.tableMod || 0 }); },

      /* --- diário --- */
      async addNote() {
        if (!this.noteText.trim()) return;
        const r = await this.act(this.urls.note, { body: this.noteText });
        if (r) this.noteText = '';
      },
      async delEntry(e) {
        if (!confirm('Apagar esta entrada do diário?')) return;
        await SW.api(this.urls.entry.replace('__ID__', e.id), {}, 'DELETE');
        this.journal = this.journal.filter(x => x.id !== e.id);
      },
      async editEntry(e) {
        const body = prompt('Editar texto:', e.body || '');
        if (body === null) return;
        await SW.api(this.urls.entry.replace('__ID__', e.id), { body }, 'PATCH');
        e.body = body;
      },
      showSceneSep(i) { return i === 0 || this.journal[i - 1].scene !== this.journal[i].scene; },
      kindLabel(k) { return ({ note: 'nota', fate: 'destino', event: 'evento', meaning: 'sentido', scene: 'cena', chaos: 'caos', roll: 'dados', damage: 'dano', table: 'tabela', card: 'cartas' })[k] || k; },

      /* --- combate --- */
      get cmb() { return this.c.combat.combatants; },
      addCombatant(o = {}) {
        this.cmb.push(Object.assign({ name: 'Inimigo', side: 'foe', wild: false, parry: 5, toughness: 5, armor: 0, wounds: 0, shaken: false, notes: '', draws: 1, quick: false, hesitant: false, card: null, cardLabel: null }, o));
      },
      addHeroes() {
        this.heroes.forEach(h => {
          if (this.cmb.some(x => x.heroId === h.id)) return;
          const d = SW.derive(h.data);
          this.addCombatant({ heroId: h.id, name: h.name, side: 'pc', wild: true, parry: d.parry, toughness: d.toughness, armor: d.armor, draws: d.draws, quick: d.quick, hesitant: d.hesitant });
        });
      },
      addCreature(cr) {
        const t = parseInt(cr.toughness) || 5, a = parseInt((cr.toughness.match(/\((\d+)\)/) || [])[1]) || 0;
        const n = this.cmb.filter(x => x.name.startsWith(cr.name)).length;
        this.addCombatant({ name: cr.name + (n ? ' ' + (n + 1) : ''), wild: cr.wildcard, parry: parseInt(cr.parry) || 5, toughness: t, armor: a, notes: cr.attributes + ' · ' + cr.skills });
        this.bestiaryOpen = false;
      },
      get creatures() { const q = SW.norm(this.bq); return (GAME.bestiary || []).filter(c => !q || SW.norm(c.name + ' ' + c.description).includes(q)); },
      async deal() {
        await this.saveNow();
        const r = await this.act(this.urls.deal, { combatants: this.cmb });
        if (r) this.c.combat = r.result.combat;
      },
      async endCombat() { const r = await this.act(this.urls.endCombat); if (r) this.c.combat = r.result.combat; },
      cardClass(c) { if (!c.card) return 'none'; if (c.joker) return 'joker'; return /[♥♦]/.test(c.card) ? 'red' : ''; },
      hitFoe(f) { this.dmg.toughness = f.toughness; this.dmg.armor = f.armor || 0; this.dmg.label = 'Dano em ' + f.name; this.openDrawer(); SW.toast('Resistência de ' + f.name + ' copiada para o rolador de dano.'); },
      openDrawer() { const s = Alpine.$data(document.body); if (s) s.drawer = true; const el = document.getElementById('sec-dados'); if (el) el.open = true; },

      /* --- referência rápida --- */
      get refRules() { const q = SW.norm(this.ref); return (GAME.rules || []).filter(r => !q || SW.norm(r.title + ' ' + r.items.join(' ')).includes(q)); },
    }));

    /* ============ ficha de personagem ============ */
    Alpine.data('sheet', (cfg) => ({
      d: cfg.data,
      id: cfg.id,
      urls: cfg.urls,                  // {save, trait, damage}
      status: '',
      log: [],
      rollMod: 0, raise: false, target: 4,
      picker: null, pq: '', pcat: '',
      showCreation: cfg.creation ?? true,

      init() {
        // completa campos que fichas antigas não têm
        const blank = cfg.blank || {};
        for (const k in blank) if (this.d[k] === undefined) this.d[k] = SW.clone(blank[k]);
        this.save = SW.debounce(this.saveNow.bind(this), 600);
        this.applyRace();
        this.$watch('d.race', () => this.applyRace());
        this.$watch('d', () => { this.status = 'alterado…'; this.save(); }, { deep: true });
        window.addEventListener('sw-entries', e => { this.log = [...e.detail.filter(x => x._sheet === this.id), ...this.log].slice(0, 12); });
      },
      async saveNow() {
        try { await SW.api(this.urls.save, { data: this.d }, 'PUT'); this.status = 'salvo'; }
        catch (e) { this.status = 'erro ao salvar'; SW.toast(e.message); }
      },

      /* --- dados auxiliares --- */
      get race() { return (GAME.races || []).find(r => r.name === this.d.race) || { attributes: {}, skills: {}, abilities: [], pace: 0, toughness: 0, size: 0, freeEdges: 0 }; },
      get derived() { return SW.derive(this.d); },
      get rank() { return SW.RANKS[SW.rankOf(this.d.advances.length)]; },
      attrName(k) { return (GAME.attributes.find(a => a.key === k) || {}).name || k; },
      die: SW.die,
      hasEdge(n) { return this.d.edges.some(e => e.name === n); },
      hasHind(n) { return this.d.hindrances.some(h => h.name === n); },
      hindType(n) { const h = this.d.hindrances.find(h => h.name === n); return h ? h.type : null; },

      /** A raça dá dados de graça (ex.: Anão começa com Vigor d6). Sobe o que estiver abaixo do mínimo. */
      applyRace() {
        for (const k in this.d.attributes) this.d.attributes[k] = Math.max(this.attrMin(k), this.d.attributes[k]);
        for (const s of this.d.skills) s.step = Math.max(this.skillMin(s), s.step);
      },

      /* --- criação: orçamento de pontos --- */
      attrMin(k) { return 1 + (this.race.attributes[k] || 0); },
      skillMin(s) { return (s.core ? 1 : 0) + (this.race.skills[s.name] || 0); },
      get budget() { return SW.budget(this.d, this.race); },
      stepAttr(k, delta) { this.d.attributes[k] = Math.max(this.attrMin(k), Math.min(10, this.d.attributes[k] + delta)); },
      stepSkill(s, delta) { s.step = Math.max(this.skillMin(s), Math.min(10, s.step + delta)); },
      spend(k, delta) { this.d.hindranceSpend[k] = Math.max(0, (this.d.hindranceSpend[k] || 0) + delta); },

      /* --- rolagens --- */
      penalty() { return this.derived.penalty; },
      async roll(label, step, extra = 0) {
        const mod = SW.bonus(step) + this.penalty() + (+this.rollMod || 0) + extra;
        try {
          const r = await SW.api(this.urls.trait, { die: SW.sides(step), mod, wild: !!this.d.wildcard, target: +this.target || 4, label: label + ' ' + SW.die(step), who: this.d.name });
          r.entries.forEach(e => e._sheet = this.id);
          SW.publish(r.entries);
          SW.toast(`${label}: ${r.result.total} — ${r.result.outcome}`);
        } catch (e) { SW.toast(e.message); }
      },
      rollAttr(k) { this.roll(this.attrName(k), this.d.attributes[k]); },
      rollSkill(s) { this.roll(s.name, s.step); },
      skillStep(name) { const s = this.d.skills.find(x => x.name === name); return s ? s.step : 0; },
      attack(w) {
        const ranged = !!(w.range && String(w.range).trim() && w.range !== '—');
        const thrown = ranged && /^for/i.test(String(w.damage).trim());
        const skill = !ranged ? 'Lutar' : (thrown ? 'Atletismo' : 'Atirar');
        this.roll(`${w.name} (${skill})`, this.skillStep(skill));
      },
      async damage(w) {
        try {
          const r = await SW.api(this.urls.damage, { expr: w.damage, strength: SW.die(this.d.attributes.for), raise: this.raise, label: 'Dano: ' + w.name, who: this.d.name });
          r.entries.forEach(e => e._sheet = this.id);
          SW.publish(r.entries);
          SW.toast(`Dano ${w.name}: ${r.result.total}`);
        } catch (e) { SW.toast(e.message); }
      },
      soak() { this.roll('Absorção (Vigor)', this.d.attributes.vig); },
      unshake() { this.roll('Recuperar de Abalado (Espírito)', this.d.attributes.esp); },

      /* --- listas --- */
      add(list, item) { this.d[list].push(item); },
      remove(list, i) { this.d[list].splice(i, 1); },
      setTrack(k, n) { this.d[k] = this.d[k] === n ? n - 1 : n; },

      /* --- seletor (modal) --- */
      open(kind) { this.picker = kind; this.pq = ''; this.pcat = ''; },
      get pickList() {
        const q = SW.norm(this.pq);
        const src = {
          hindrances: GAME.hindrances, edges: GAME.edges, powers: GAME.powers,
          melee: GAME.gear.melee, ranged: GAME.gear.ranged, armor: GAME.gear.armor, shields: GAME.gear.shields, gear: GAME.gear.gear,
        }[this.picker] || [];
        return src.filter(x => (!this.pcat || x.category === this.pcat || x.era === this.pcat || x.group === this.pcat)
          && (!q || SW.norm(Object.values(x).join(' ')).includes(q)));
      },
      get pickCats() {
        if (!this.picker) return [];
        const src = this.picker === 'edges' ? GAME.edges : (GAME.gear[this.picker] || []);
        const key = this.picker === 'edges' ? 'category' : (this.picker === 'gear' ? 'group' : 'era');
        return [...new Set(src.map(x => x[key]).filter(Boolean))];
      },
      choose(x) {
        const k = this.picker;
        if (k === 'hindrances') this.d.hindrances.push({ name: x.name, type: x.type === 'Maior' ? 'Maior' : 'Menor', note: '', options: x.type });
        if (k === 'edges') this.d.edges.push({ name: x.name, note: '' });
        if (k === 'powers') this.d.powers.push({ name: x.name, pp: x.pp, range: x.range, duration: x.duration, trapping: '' });
        if (k === 'melee') this.d.weapons.push({ name: x.name, damage: x.damage, range: '', ap: (x.notes.match(/PA (\d+)/) || [])[1] || 0, rof: '', shots: '', minStr: x.minStr, weight: x.weight, notes: x.notes });
        if (k === 'ranged') this.d.weapons.push({ name: x.name, damage: x.damage, range: x.range, ap: x.ap, rof: x.rof, shots: x.shots, minStr: x.minStr, weight: x.weight, notes: x.notes });
        if (k === 'armor') this.d.armor.push({ name: x.name, armor: x.armor, location: x.location, minStr: x.minStr, weight: x.weight, worn: true });
        if (k === 'shields') this.d.shield = { name: x.name, parry: x.parry, cover: x.cover, weight: x.weight };
        if (k === 'gear') this.d.gear.push({ name: x.name, qty: 1, weight: x.weight, notes: x.notes });
        if (this.d.money !== undefined && x.cost && ['melee', 'ranged', 'armor', 'shields', 'gear'].includes(k)) this.d.money = Math.round((this.d.money - x.cost) * 100) / 100;
        SW.toast(x.name + ' adicionado');
      },
      edgeInfo(name) { return (GAME.edges || []).find(e => e.name === name); },
      hindInfo(name) { return (GAME.hindrances || []).find(e => e.name === name); },
      reqCheck(req) { return SW.checkReq(req, this.d); },
      powerInfo(name) { return (GAME.powers || []).find(e => e.name === name); },
      setArcane(type) {
        const ab = (GAME.arcane || []).find(a => a.name === type);
        this.d.arcane.type = type;
        if (ab) { this.d.arcane.ppMax = ab.pp; this.d.arcane.ppCur = ab.pp; }
      },
      get arcaneInfo() { return (GAME.arcane || []).find(a => a.name === this.d.arcane.type); },
    }));

    /* ============ guia ============ */
    Alpine.data('guide', () => ({
      q: '',
      match(...parts) { const q = SW.norm(this.q); return !q || SW.norm(parts.join(' ')).includes(q); },
    }));
  });

  /* ---------------- regras da ficha (puras, fáceis de testar) ---------------- */

  /** Fator de Caos efetivo conforme Sabor de Caos (mesma conta de App\Game\Mythic::effectiveChaos). */
  SW.effectiveChaos = function (chaos, flavor = 'standard') {
    const c = Math.max(1, Math.min(9, chaos));
    if (flavor === 'mid') return c <= 1 ? 3 : (c <= 3 ? 4 : (c <= 6 ? 5 : (c <= 8 ? 6 : 7)));
    if (flavor === 'low') return c <= 2 ? 4 : (c <= 7 ? 5 : 6);
    if (flavor === 'none') return 5;
    return c;
  };

  /** Chance de Sim na Tabela do Destino (mesma conta de App\Game\Mythic::chance). */
  SW.fateChance = function (oddsKey, chaos, flavor = 'standard') {
    const steps = [1, 5, 10, 15, 25, 35, 50, 65, 75, 85, 90, 95, 99];
    const o = (GAME.mythic?.odds || []).find(x => x.key === oddsKey) || { shift: 0 };
    const eff = SW.effectiveChaos(chaos, flavor);
    const i = Math.max(0, Math.min(steps.length - 1, 6 + o.shift + (eff - 5)));
    return steps[i];
  };

  /** Pontos de criação: atributos, perícias, complicações. */
  SW.budget = function (d, race) {
    const hp = d.hindrances.reduce((s, h) => s + (h.type === 'Maior' ? 2 : 1), 0);
    const sp = d.hindranceSpend || {};
    const hSpent = (sp.attr || 0) * 2 + (sp.edge || 0) * 2 + (sp.skill || 0) + (sp.money || 0);
    const young = d.hindrances.find(h => h.name === 'Jovem');
    const old = d.hindrances.find(h => h.name === 'Idoso');
    let attrBase = 5, skillBase = 12;
    if (young) { attrBase = young.type === 'Maior' ? 3 : 4; skillBase = 10; }
    if (old) skillBase += 5;

    let attrSpent = 0;
    for (const k in d.attributes) attrSpent += Math.max(0, d.attributes[k] - 1 - (race.attributes[k] || 0));

    let skillSpent = 0;
    for (const s of d.skills) {
      const base = (s.core ? 1 : 0) + (race.skills[s.name] || 0);
      const attr = d.attributes[s.attr] || 1;
      for (let l = base + 1; l <= s.step; l++) skillSpent += l <= attr ? 1 : 2;
    }
    const freeEdges = (race.freeEdges || 0) + (sp.edge || 0);
    return {
      hindrancePoints: Math.min(hp, 4), hindranceRaw: hp, hindranceSpent: hSpent,
      attr: { budget: attrBase + (sp.attr || 0), spent: attrSpent },
      skill: { budget: skillBase + (sp.skill || 0), spent: skillSpent },
      edges: { free: freeEdges, taken: d.edges.length, advances: d.advances.length },
    };
  };

  /** Características derivadas e penalidades. */
  SW.derive = function (d) {
    const race = (GAME.races || []).find(r => r.name === d.race) || { pace: 0, toughness: 0, size: 0, abilities: [] };
    const has = n => d.edges.some(e => e.name === n);
    const hind = n => (d.hindrances.find(h => h.name === n) || {}).type;
    const raceAb = n => race.abilities.some(a => a.name.startsWith(n));
    const mods = d.mods || {};
    const fight = (d.skills.find(s => s.name === 'Lutar') || { step: 0 }).step;
    const vig = d.attributes.vig, str = d.attributes.for;

    let pace = 6 + (race.pace || 0) + (has('Ligeiro') ? 2 : 0) + (mods.pace || 0);
    if (hind('Lento')) pace -= hind('Lento') === 'Maior' ? 2 : 1;
    if (hind('Idoso')) pace -= 1;
    if (hind('Obeso')) pace -= 1;
    let run = 2 + (has('Ligeiro') ? 1 : 0) + (mods.run || 0) - (race.pace < 0 ? 1 : 0) - (hind('Lento') ? 1 : 0);
    const runDie = hind('Obeso') ? 'd4' : 'd' + (2 + Math.max(1, Math.min(5, run)) * 2);

    const parryBase = fight > 0 ? 2 + Math.floor(SW.sides(fight) / 2) + Math.floor(SW.bonus(fight) / 2) : 2;
    const shieldParry = d.shield ? (+d.shield.parry || 0) : 0;
    const parry = parryBase + shieldParry + (has('Bloquear Aprimorado') ? 2 : has('Bloquear') ? 1 : 0) + (mods.parry || 0);

    const size = (race.size || 0) + (has('Musculoso') ? 1 : 0) + (hind('Obeso') ? 1 : 0) - (hind('Pequeno') ? 1 : 0) + (mods.size || 0);
    const worn = (d.armor || []).filter(a => a.worn);
    const torso = worn.filter(a => /tronco|corpo/i.test(a.location || ''));
    let armor = Math.max(0, ...(torso.length ? torso : worn).map(a => +a.armor || 0));
    if (raceAb('Armadura +2')) armor = Math.max(armor, 2);
    const toughBase = 2 + Math.floor(SW.sides(vig) / 2) + Math.floor(SW.bonus(vig) / 2) + size + (race.toughness || 0)
      + (has('Brigão') ? 1 : 0) + (has('Pugilista') ? 1 : 0) + (mods.toughness || 0);

    let ignoreWounds = (has('Nervos de Aço Aprimorado') ? 2 : has('Nervos de Aço') ? 1 : 0) + (raceAb('Construto') ? 1 : 0);
    const woundPen = -Math.max(0, Math.min(3, d.wounds) - ignoreWounds);
    const fatPen = -(+d.fatigue || 0);
    const distracted = d.distracted ? -2 : 0;

    const bennies = 3 + (has('Sorte Grande') ? 2 : has('Sorte') ? 1 : 0) + (raceAb('Sorte') ? 1 : 0) - (hind('Má Sorte') ? 1 : 0)
      + (hind('Jovem') === 'Maior' ? 2 : hind('Jovem') ? 1 : 0);
    const loadKg = 10 * Math.min(5, str) + 10 * Math.max(0, str - 5) + ((has('Musculoso') || has('Soldado')) ? 10 : 0);
    const carried = (d.weapons || []).reduce((s, w) => s + (+w.weight || 0), 0)
      + (d.armor || []).reduce((s, a) => s + (+a.weight || 0), 0)
      + (d.gear || []).reduce((s, g) => s + (+g.weight || 0) * (+g.qty || 1), 0)
      + (d.shield ? (+d.shield.weight || 0) : 0);
    const maxWounds = has('Muito Duro na Queda') ? 5 : has('Duro na Queda') ? 4 : 3;

    return {
      pace, runDie, parry, toughness: toughBase + armor, armor, size,
      penalty: woundPen + fatPen + distracted, woundPen, fatPen,
      bennies, loadKg, carried: Math.round(carried * 100) / 100, overload: carried > loadKg, maxWounds,
      draws: has('Extremamente Focado') ? 3 : has('Focado') ? 2 : 1,
      quick: has('Rápido'), hesitant: !!hind('Hesitante'),
    };
  };

  /**
   * Confere os requisitos de uma Vantagem. Devolve [{text, ok}] onde ok é true, false ou null (conferir no livro).
   */
  SW.checkReq = function (req, d) {
    if (!req) return [];
    const rank = SW.rankOf(d.advances.length);
    const edges = d.edges.map(e => SW.norm(e.name));
    const skill = n => (d.skills.find(s => SW.norm(s.name) === SW.norm(n)) || { step: 0 }).step;
    const dieStep = t => { const m = /d(\d+)/.exec(t); return m ? (parseInt(m[1]) - 2) / 2 : 0; };
    return req.split(/,\s*(?![^()]*\))/).map(raw => {
      const t = raw.trim();
      if (SW.RANK_LETTER[t] !== undefined) return { text: SW.RANKS[SW.RANK_LETTER[t]], ok: rank >= SW.RANK_LETTER[t] };
      if (t === 'CS') return { text: 'Carta Selvagem', ok: !!d.wildcard };
      if (/^AA/.test(t)) {
        const m = /\((.+)\)/.exec(t);
        const ok = edges.includes(SW.norm('Antecedente Arcano')) && (!m || SW.norm(d.arcane?.type) === SW.norm(m[1]));
        return { text: t.replace(/^AA/, 'Antecedente Arcano'), ok };
      }
      const alt = t.split(' ou ');
      if (alt.length > 1) {
        const need = dieStep(t);
        const ok = alt.some(a => skill(a.replace(/\s*d\d+$/, '')) >= need);
        return { text: t, ok };
      }
      const am = /^(Agi|Ast|Esp|For|Vig) (d\d+)/.exec(t);
      if (am) return { text: t, ok: d.attributes[SW.ATTR_ABBR[am[1]]] >= dieStep(am[2]) };
      const sm = /^(.+) (d\d+)$/.exec(t);
      if (sm && d.skills.some(s => SW.norm(s.name) === SW.norm(sm[1]))) return { text: t, ok: skill(sm[1]) >= dieStep(sm[2]) };
      if (edges.includes(SW.norm(t))) return { text: t, ok: true };
      if ((GAME.edges || []).some(e => SW.norm(e.name) === SW.norm(t))) return { text: t, ok: false };
      return { text: t, ok: null };
    });
  };
})();
