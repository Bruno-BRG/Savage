use laravel::model::update;
use laravel::prelude::*;
use serde_json::{Value, json};

use crate::game::{ActionDeck, Dice, GameData, Mythic, SavageRoller, TableRoller};
use crate::models::{Campaign, JournalEntry};

#[laravel::input]
#[validate(anyone)]
pub struct FateInput {
    #[validate(max_length(500))]
    pub question: Option<String>,
    #[validate(required)]
    pub odds: String,
    pub method: Option<String>,
    pub context: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct MeaningInput {
    #[validate(required)]
    pub table: String,
    pub kind: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct SceneInput {
    #[validate(max_length(2000))]
    pub title: Option<String>,
    #[serde(default)]
    pub manual: bool,
}

#[laravel::input]
#[validate(anyone)]
pub struct EndSceneInput {
    #[serde(default)]
    pub in_control: bool,
    #[validate(max_length(5000))]
    pub summary: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct DiscoveryInput {
    #[validate(max_length(200))]
    pub thread: Option<String>,
    #[validate(min_value(0), max_value(30))]
    pub progress: i64,
}

#[laravel::input]
#[validate(anyone)]
pub struct TraitInput {
    #[validate(max_length(120))]
    pub label: Option<String>,
    #[validate(min_value(4), max_value(12))]
    pub die: i64,
    #[serde(default)]
    pub r#mod: i64,
    #[serde(default = "default_true")]
    pub wild: bool,
    #[serde(default = "default_wild_die")]
    pub wild_die: i64,
    #[serde(default = "default_target")]
    pub target: i64,
    #[validate(max_length(120))]
    pub who: Option<String>,
}

fn default_true() -> bool {
    true
}
fn default_wild_die() -> i64 {
    6
}
fn default_target() -> i64 {
    4
}

#[laravel::input]
#[validate(anyone)]
pub struct DamageInput {
    #[validate(max_length(120))]
    pub label: Option<String>,
    #[validate(required, max_length(60))]
    pub expr: String,
    pub strength: Option<String>,
    #[serde(default)]
    pub raise: bool,
    pub toughness: Option<i64>,
    #[serde(default)]
    pub ap: i64,
    #[serde(default)]
    pub armor: i64,
    #[validate(max_length(120))]
    pub who: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct DiceInput {
    #[validate(required, max_length(60))]
    pub expr: String,
    #[serde(default)]
    pub explode: bool,
    #[validate(max_length(120))]
    pub label: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct TableInput {
    #[validate(required)]
    pub key: String,
    #[serde(default)]
    pub r#mod: i64,
}

#[laravel::input]
#[validate(anyone)]
pub struct DealInput {
    pub combatants: Option<Vec<Value>>,
}

#[laravel::input]
#[validate(anyone)]
pub struct NoteInput {
    #[validate(required, max_length(20000))]
    pub body: String,
    #[validate(max_length(120))]
    pub title: Option<String>,
}

fn campaign_summary(c: &Campaign) -> Value {
    json!({
        "chaos_factor": c.chaos_factor,
        "chaos_flavor": c.chaos_flavor,
        "scene": c.scene,
        "scene_title": c.scene_title,
        "combat": c.combat,
    })
}

fn sign_str(n: i64) -> String {
    if n >= 0 {
        format!("+{n}")
    } else {
        n.to_string()
    }
}

async fn log_event(
    campaign: &Campaign,
    ev: &Value,
    title: &str,
) -> laravel::Result<JournalEntry> {
    let roll = ev["roll"].as_i64().unwrap_or(0);
    let focus = ev["focus"].as_str().unwrap_or("");
    let target = ev.get("target").and_then(|v| v.as_str());
    let mut lines = vec![format!(
        "Foco ({roll}): {focus}{}",
        target.map(|t| format!(" → {t}")).unwrap_or_default()
    )];
    if let Some(txt) = ev["meaning"]["text"].as_str() {
        lines.push(format!("Sentido: {txt}"));
    }
    if let Some(note) = ev.get("targetNote").and_then(|v| v.as_str()) {
        lines.push(note.to_string());
    }
    campaign
        .log(
            "event",
            Some(title.to_string()),
            Some(lines.join("\n")),
            Some(ev.clone()),
        )
        .await
}

/* ---------------- Mythic ---------------- */

pub async fn fate(campaign: Campaign, Valid(form): Valid<FateInput>) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let mythic = Mythic::new(&dice, GameData::global());
    let method = form.method.as_deref().unwrap_or("chart");
    let context = form.context.as_deref().unwrap_or("normal");
    let flavor = if campaign.chaos_flavor.is_empty() {
        "standard"
    } else {
        campaign.chaos_flavor.as_str()
    };

    let mut r = match mythic.fate(&form.odds, campaign.chaos_factor, method, flavor, context) {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let odds_name = r["odds"].as_str().unwrap_or("");
    let chaos = r["chaos"].as_i64().unwrap_or(5);
    let mut body = if r["method"].as_str() == Some("chart") {
        format!(
            "{odds_name} · Caos {chaos} · chance {}% · d100 = {}",
            r["chance"], r["roll"]
        )
    } else {
        let d0 = r["dice"][0].as_i64().unwrap_or(0);
        let d1 = r["dice"][1].as_i64().unwrap_or(0);
        let m = r["modifier"].as_i64().unwrap_or(0);
        format!(
            "{odds_name} · Caos {chaos} · 2d10 ({d0}+{d1}) {} = {}",
            sign_str(m),
            r["roll"]
        )
    };
    if let Some(hint) = r.get("contextHint").and_then(|v| v.as_str()) {
        body.push('\n');
        body.push_str(hint);
    }

    if let Some(obj) = r.as_object_mut() {
        obj.insert("question".to_string(), json!(form.question));
    }
    let title = form
        .question
        .clone()
        .filter(|s| !s.trim().is_empty())
        .unwrap_or_else(|| "Pergunta ao Destino".to_string());

    let mut entries = vec![
        campaign
            .log("fate", Some(title), Some(body), Some(r.clone()))
            .await?,
    ];

    if r["randomEvent"].as_bool().unwrap_or(false) {
        let ev = mythic.random_event(&campaign.threads_vec(), &campaign.npcs_vec());
        entries.push(log_event(&campaign, &ev, "Evento Aleatório (dados iguais)").await?);
    }

    Ok(Json(json!({
        "result": r,
        "entries": entries,
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn event(campaign: Campaign) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let mythic = Mythic::new(&dice, GameData::global());
    let ev = mythic.random_event(&campaign.threads_vec(), &campaign.npcs_vec());
    let entry = log_event(&campaign, &ev, "Evento Aleatório").await?;

    Ok(Json(json!({
        "result": ev,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn meaning(
    campaign: Campaign,
    Valid(form): Valid<MeaningInput>,
) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let mythic = Mythic::new(&dice, GameData::global());
    let res = if form.kind.as_deref() == Some("element") {
        mythic.element(&form.table, 2)
    } else {
        mythic.meaning(&form.table)
    };
    let r = match res {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let title = r["table"].as_str().unwrap_or("Sentido").to_string();
    let body = r["text"].as_str().unwrap_or("").to_string();
    let entry = campaign
        .log("meaning", Some(title), Some(body), Some(r.clone()))
        .await?;

    Ok(Json(json!({
        "result": r,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn scene(
    mut campaign: Campaign,
    Valid(form): Valid<SceneInput>,
) -> laravel::Result<Json<Value>> {
    let next_scene = campaign.scene + 1;
    let scene_title = form.title.clone();
    update!(campaign {
        scene: next_scene,
        scene_title: scene_title.clone(),
    })
    .await?;

    if form.manual {
        let body = scene_title
            .filter(|s| !s.trim().is_empty())
            .unwrap_or_else(|| "Nova cena iniciada.".to_string());
        let entry = campaign
            .log(
                "scene",
                Some(format!("Cena {}", campaign.scene)),
                Some(body),
                None,
            )
            .await?;
        return Ok(Json(json!({
            "result": { "manual": true, "scene": campaign.scene },
            "entries": [entry],
            "campaign": campaign_summary(&campaign),
        })));
    }

    let dice = Dice::new();
    let mythic = Mythic::new(&dice, GameData::global());
    let flavor = if campaign.chaos_flavor.is_empty() {
        "standard"
    } else {
        campaign.chaos_flavor.as_str()
    };
    let r = mythic.scene_check(
        campaign.chaos_factor,
        &campaign.threads_vec(),
        &campaign.npcs_vec(),
        flavor,
    );

    let mut lines = vec![match &scene_title {
        Some(t) if !t.trim().is_empty() => format!("Cena esperada: {t}"),
        _ => "Cena esperada: (não descrita)".to_string(),
    }];
    lines.push(format!(
        "d10 = {} contra Caos {} → {}",
        r["roll"],
        r["chaos"],
        r["label"].as_str().unwrap_or("")
    ));
    if let Some(adjs) = r["adjustments"].as_array() {
        for a in adjs {
            if let Some(t) = a["text"].as_str() {
                lines.push(format!("Ajuste: {t}"));
            }
        }
    }
    if let Some(ev) = r.get("event").filter(|v| !v.is_null()) {
        let target = ev
            .get("target")
            .and_then(|v| v.as_str())
            .map(|t| format!(" → {t}"))
            .unwrap_or_default();
        lines.push(format!(
            "Evento: {}{} · {}",
            ev["focus"].as_str().unwrap_or(""),
            target,
            ev["meaning"]["text"].as_str().unwrap_or("")
        ));
    }

    let entry = campaign
        .log(
            "scene",
            Some(format!("Cena {}", campaign.scene)),
            Some(lines.join("\n")),
            Some(r.clone()),
        )
        .await?;

    Ok(Json(json!({
        "result": r,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn end_scene(
    mut campaign: Campaign,
    Valid(form): Valid<EndSceneInput>,
) -> laravel::Result<Json<Value>> {
    let before = campaign.chaos_factor;
    let is_none = campaign.chaos_flavor == "none";
    if !is_none {
        campaign.shift_chaos(if form.in_control { -1 } else { 1 });
        let cf = campaign.chaos_factor;
        update!(campaign { chaos_factor: cf }).await?;
    }

    let mut body = form
        .summary
        .filter(|s| !s.trim().is_empty())
        .map(|s| format!("{s}\n"))
        .unwrap_or_default();
    body.push_str(if form.in_control {
        "O herói esteve no controle."
    } else {
        "A cena fugiu do controle."
    });
    if is_none {
        body.push_str(" (Modo Sem Caos: Caos permanece 5.)");
    } else {
        body.push_str(&format!(" Caos {before} → {}.", campaign.chaos_factor));
    }

    let entry = campaign
        .log(
            "chaos",
            Some(format!("Fim da cena {}", campaign.scene)),
            Some(body),
            None,
        )
        .await?;

    Ok(Json(json!({
        "result": { "chaos": campaign.chaos_factor },
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn thread_discovery(
    campaign: Campaign,
    Valid(form): Valid<DiscoveryInput>,
) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let mythic = Mythic::new(&dice, GameData::global());
    let r = mythic.thread_discovery(form.progress);

    let title = match form.thread.filter(|s| !s.trim().is_empty()) {
        Some(t) => format!("Descoberta: {t}"),
        None => "Descoberta".to_string(),
    };
    let body = format!(
        "1d10 ({}) + Progresso ({}) = {} → {}\n{}\nSentido: {}",
        r["die"],
        r["progress"],
        r["total"],
        r["label"].as_str().unwrap_or(""),
        r["hint"].as_str().unwrap_or(""),
        r["meaning"]["text"].as_str().unwrap_or(""),
    );
    let entry = campaign
        .log("event", Some(title), Some(body), Some(r.clone()))
        .await?;

    Ok(Json(json!({
        "result": r,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

/* ---------------- Savage Worlds ---------------- */

async fn run_trait(campaign: Option<&Campaign>, form: TraitInput) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let roller = SavageRoller::new(&dice);
    let r = match roller.trait_roll(form.die, form.r#mod, form.wild, form.wild_die, form.target) {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let t_rolls: Vec<String> = r.r#trait.rolls.iter().map(ToString::to_string).collect();
    let mut dice_txt = format!("d{}: {}", r.die, t_rolls.join("+"));
    if let Some(w) = &r.wild {
        let w_rolls: Vec<String> = w.rolls.iter().map(ToString::to_string).collect();
        dice_txt.push_str(&format!(" · Selvagem d{}: {}", w.sides, w_rolls.join("+")));
    }
    let mod_txt = if r.modifier != 0 {
        format!(" ({})", sign_str(r.modifier))
    } else {
        String::new()
    };
    let label = form.label.unwrap_or_else(|| "Rolagem".to_string());
    let title = match form.who.filter(|s| !s.trim().is_empty()) {
        Some(w) => format!("{w} · {label}"),
        None => label,
    };
    let body = format!("{dice_txt}{mod_txt} → {} contra {} · {}", r.total, r.target, r.outcome);
    let r_val = serde_json::to_value(&r).unwrap_or(json!({}));

    let mut entries = Vec::new();
    let mut camp_out = Value::Null;
    if let Some(c) = campaign {
        entries.push(c.log("roll", Some(title), Some(body), Some(r_val.clone())).await?);
        camp_out = campaign_summary(c);
    }

    Ok(Json(json!({ "result": r_val, "entries": entries, "campaign": camp_out })))
}

pub async fn trait_roll(
    campaign: Campaign,
    Valid(form): Valid<TraitInput>,
) -> laravel::Result<Json<Value>> {
    run_trait(Some(&campaign), form).await
}

pub async fn standalone_trait(Valid(form): Valid<TraitInput>) -> laravel::Result<Json<Value>> {
    run_trait(None, form).await
}

async fn run_damage(
    campaign: Option<&Campaign>,
    form: DamageInput,
) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let roller = SavageRoller::new(&dice);
    let r = match roller.damage(
        &form.expr,
        form.strength.as_deref(),
        form.raise,
        form.toughness,
        form.ap,
        form.armor,
    ) {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let mut parts: Vec<String> = r
        .roll
        .parts
        .iter()
        .map(|p| {
            let rs: Vec<String> = p.rolls.iter().map(ToString::to_string).collect();
            format!("d{}:{}", p.sides, rs.join("+"))
        })
        .collect();
    if let Some(b) = &r.raise_bonus {
        let rs: Vec<String> = b.rolls.iter().map(ToString::to_string).collect();
        parts.push(format!("· ampliação d6:{}", rs.join("+")));
    }
    if r.roll.modifier != 0 {
        parts.push(sign_str(r.roll.modifier));
    }
    let mut body = format!("{} → {} = {}", form.expr, parts.join(" "), r.total);
    if let Some(eff) = &r.effect {
        body.push_str(&format!(" contra Resistência {} → {}", eff.toughness, eff.text));
    }
    let label = form.label.unwrap_or_else(|| "Dano".to_string());
    let title = match form.who.filter(|s| !s.trim().is_empty()) {
        Some(w) => format!("{w} · {label}"),
        None => label,
    };
    let r_val = serde_json::to_value(&r).unwrap_or(json!({}));

    let mut entries = Vec::new();
    let mut camp_out = Value::Null;
    if let Some(c) = campaign {
        entries.push(c.log("damage", Some(title), Some(body), Some(r_val.clone())).await?);
        camp_out = campaign_summary(c);
    }

    Ok(Json(json!({ "result": r_val, "entries": entries, "campaign": camp_out })))
}

pub async fn damage(
    campaign: Campaign,
    Valid(form): Valid<DamageInput>,
) -> laravel::Result<Json<Value>> {
    run_damage(Some(&campaign), form).await
}

pub async fn standalone_damage(Valid(form): Valid<DamageInput>) -> laravel::Result<Json<Value>> {
    run_damage(None, form).await
}

async fn run_dice(campaign: Option<&Campaign>, form: DiceInput) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let r = match dice.expression(&form.expr, form.explode, None) {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let parts: Vec<String> = r
        .parts
        .iter()
        .map(|p| {
            let rs: Vec<String> = p.rolls.iter().map(ToString::to_string).collect();
            format!("d{}:{}", p.sides, rs.join("+"))
        })
        .collect();
    let body = format!(
        "{} → {}{} = {}",
        form.expr,
        parts.join(" "),
        if r.modifier != 0 {
            format!(" {}", sign_str(r.modifier))
        } else {
            String::new()
        },
        r.total
    );
    let title = form.label.unwrap_or_else(|| form.expr.clone());
    let r_val = serde_json::to_value(&r).unwrap_or(json!({}));

    let mut entries = Vec::new();
    let mut camp_out = Value::Null;
    if let Some(c) = campaign {
        entries.push(c.log("roll", Some(title), Some(body), Some(r_val.clone())).await?);
        camp_out = campaign_summary(c);
    }

    Ok(Json(json!({ "result": r_val, "entries": entries, "campaign": camp_out })))
}

pub async fn dice(campaign: Campaign, Valid(form): Valid<DiceInput>) -> laravel::Result<Json<Value>> {
    run_dice(Some(&campaign), form).await
}

pub async fn standalone_dice(Valid(form): Valid<DiceInput>) -> laravel::Result<Json<Value>> {
    run_dice(None, form).await
}

async fn run_table(campaign: Option<&Campaign>, form: TableInput) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let tables = TableRoller::new(&dice, GameData::global());
    let r = match tables.roll(&form.key, form.r#mod) {
        Ok(v) => v,
        Err(msg) => return Err(laravel::abort_with(422, msg).into()),
    };

    let prefix = if let Some(card) = r.get("card").and_then(|v| v.as_str()) {
        format!("Carta {card}: ")
    } else if let Some(roll) = r.get("roll").and_then(|v| v.as_i64()) {
        format!("({roll}) ")
    } else {
        String::new()
    };
    let mut body = format!("{prefix}{}", r["text"].as_str().unwrap_or(""));
    if let Some(sub) = r.get("sub").filter(|v| !v.is_null()) {
        body.push_str(&format!(
            "\nSubtabela ({}): {}",
            sub["roll"],
            sub["text"].as_str().unwrap_or("")
        ));
    }
    let title = r["table"].as_str().unwrap_or("Tabela").to_string();

    let mut entries = Vec::new();
    let mut camp_out = Value::Null;
    if let Some(c) = campaign {
        entries.push(c.log("table", Some(title), Some(body), Some(r.clone())).await?);
        camp_out = campaign_summary(c);
    }

    Ok(Json(json!({ "result": r, "entries": entries, "campaign": camp_out })))
}

pub async fn table(
    campaign: Campaign,
    Valid(form): Valid<TableInput>,
) -> laravel::Result<Json<Value>> {
    run_table(Some(&campaign), form).await
}

pub async fn standalone_table(Valid(form): Valid<TableInput>) -> laravel::Result<Json<Value>> {
    run_table(None, form).await
}

/* ---------------- Combate & Diário ---------------- */

pub async fn deal(
    mut campaign: Campaign,
    Valid(form): Valid<DealInput>,
) -> laravel::Result<Json<Value>> {
    let dice = Dice::new();
    let deck = ActionDeck::new(&dice);
    let mut combat = campaign
        .combat
        .clone()
        .unwrap_or_else(|| json!({ "round": 0, "combatants": [] }));

    let combatants = form.combatants.unwrap_or_else(|| {
        combat
            .get("combatants")
            .and_then(|v| v.as_array())
            .cloned()
            .unwrap_or_default()
    });
    let deck_state = combat
        .get("deck")
        .cloned()
        .unwrap_or_else(|| deck.new_state());
    let round = combat.get("round").and_then(|v| v.as_i64()).unwrap_or(0) + 1;

    let (new_deck, ordered) = deck.deal(deck_state, combatants);
    combat = json!({
        "round": round,
        "deck": new_deck,
        "combatants": ordered,
    });
    let combat_clone = combat.clone();
    update!(campaign { combat: Some(combat_clone) }).await?;

    let summary: Vec<String> = ordered
        .iter()
        .map(|f| {
            format!(
                "{}: {}",
                f.get("name").and_then(|v| v.as_str()).unwrap_or("?"),
                f.get("cardLabel").and_then(|v| v.as_str()).unwrap_or("—")
            )
        })
        .collect();

    let entry = campaign
        .log(
            "card",
            Some(format!("Rodada {round} — Iniciativa")),
            Some(summary.join(" · ")),
            Some(combat.clone()),
        )
        .await?;

    Ok(Json(json!({
        "result": combat,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn end_combat(mut campaign: Campaign) -> laravel::Result<Json<Value>> {
    update!(campaign {
        combat: Some(json!({ "round": 0, "combatants": [] })),
    })
    .await?;

    let entry = campaign
        .log(
            "card",
            Some("Fim do combate".to_string()),
            Some("Baralho encerrado.".to_string()),
            None,
        )
        .await?;

    Ok(Json(json!({
        "result": { "ok": true },
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn note(campaign: Campaign, Valid(form): Valid<NoteInput>) -> laravel::Result<Json<Value>> {
    let title = form
        .title
        .filter(|s| !s.trim().is_empty())
        .unwrap_or_else(|| "Nota".to_string());
    let entry = campaign
        .log("note", Some(title), Some(form.body), None)
        .await?;

    Ok(Json(json!({
        "result": entry,
        "entries": [entry],
        "campaign": campaign_summary(&campaign),
    })))
}

pub async fn update_entry(
    campaign: Campaign,
    mut entry: JournalEntry,
    Valid(form): Valid<NoteInput>,
) -> laravel::Result<Json<Value>> {
    laravel::abort_unless(entry.campaign_id == campaign.id, 404)?;
    let title = form.title.or_else(|| entry.title.clone());
    update!(entry {
        title,
        body: Some(form.body),
    })
    .await?;

    Ok(Json(json!({ "ok": true, "entry": entry })))
}

pub async fn delete_entry(campaign: Campaign, entry: JournalEntry) -> laravel::Result<Json<Value>> {
    laravel::abort_unless(entry.campaign_id == campaign.id, 404)?;
    entry.delete().await?;

    Ok(Json(json!({ "ok": true })))
}
