use laravel::http::{Download, UploadedFile};
use laravel::model::{create, update};
use laravel::prelude::*;
use laravel::view::View;
use serde_json::{Value, json};

use crate::game::GameData;
use crate::models::{Campaign, Character, JournalEntry};

#[laravel::input]
#[validate(anyone)]
pub struct StoreCampaign {
    #[validate(required, max_length(120))]
    pub name: String,
    #[validate(max_length(120))]
    pub setting: Option<String>,
    pub character_id: Option<i64>,
}

#[laravel::input]
#[validate(anyone)]
pub struct UpdateCampaign {
    #[validate(max_length(120))]
    pub name: Option<String>,
    #[validate(max_length(120))]
    pub setting: Option<String>,
    #[validate(min_value(1), max_value(9))]
    pub chaos_factor: Option<i64>,
    pub chaos_flavor: Option<String>,
    #[validate(min_value(1))]
    pub scene: Option<i64>,
    pub scene_title: Option<String>,
    pub threads: Option<Value>,
    pub npcs: Option<Value>,
    pub keyed_scenes: Option<Value>,
    pub combat: Option<Value>,
    pub notes: Option<String>,
}

#[laravel::input]
#[validate(anyone)]
pub struct AttachCharacter {
    #[validate(required)]
    pub character_id: i64,
    #[serde(default)]
    pub detach: bool,
}

#[laravel::input]
#[validate(anyone)]
pub struct ImportFile {
    #[validate(required, max_kilobytes(5120))]
    pub file: UploadedFile,
}

#[laravel::query]
pub struct ShowQuery {
    pub tab: Option<String>,
}

fn slugify(s: &str) -> String {
    let mut out = String::new();
    let mut prev_dash = true;
    for ch in s.chars() {
        if ch.is_ascii_alphanumeric() {
            out.push(ch.to_ascii_lowercase());
            prev_dash = false;
        } else if !prev_dash {
            out.push('-');
            prev_dash = true;
        }
    }
    out.trim_end_matches('-').to_string()
}

pub async fn store(Valid(form): Valid<StoreCampaign>) -> laravel::Result<Redirect> {
    let campaign = create!(Campaign {
        name: form.name,
        setting: form.setting,
        threads: Some(json!([])),
        npcs: Some(json!([])),
        keyed_scenes: Some(json!([])),
    })
    .await?;

    if let Some(cid) = form.character_id {
        if let Some(mut ch) = Character::find(cid).await? {
            update!(ch { campaign_id: Some(campaign.id) }).await?;
        }
    }

    campaign
        .log(
            "scene",
            Some("Cena 1".to_string()),
            Some("Início da aventura.".to_string()),
            None,
        )
        .await?;

    Ok(redirect!(show, &campaign))
}

pub async fn show(campaign: Campaign, Query(q): Query<ShowQuery>) -> laravel::Result<View> {
    let characters = Character::query()
        .filter(Character::campaign_id.eq(campaign.id))
        .order_by(Character::id.asc())
        .get()
        .await?;

    let journal = JournalEntry::query()
        .filter(JournalEntry::campaign_id.eq(campaign.id))
        .order_by(JournalEntry::id.desc())
        .limit(300)
        .get()
        .await?;

    let free_characters = Character::query()
        .filter(Character::campaign_id.is_null())
        .order_by(Character::name.asc())
        .get()
        .await?;

    let cid = campaign.id;
    let urls = json!({
        "update": format!("/campanhas/{cid}"),
        "fate": format!("/campanhas/{cid}/mesa/destino"),
        "event": format!("/campanhas/{cid}/mesa/evento"),
        "meaning": format!("/campanhas/{cid}/mesa/sentido"),
        "scene": format!("/campanhas/{cid}/mesa/cena"),
        "endScene": format!("/campanhas/{cid}/mesa/fim-de-cena"),
        "discovery": format!("/campanhas/{cid}/mesa/descoberta"),
        "trait": format!("/campanhas/{cid}/mesa/caracteristica"),
        "damage": format!("/campanhas/{cid}/mesa/dano"),
        "dice": format!("/campanhas/{cid}/mesa/dados"),
        "table": format!("/campanhas/{cid}/mesa/tabela"),
        "deal": format!("/campanhas/{cid}/mesa/cartas"),
        "endCombat": format!("/campanhas/{cid}/mesa/fim-de-combate"),
        "note": format!("/campanhas/{cid}/mesa/nota"),
        "entry": format!("/campanhas/{cid}/mesa/diario/__ID__"),
    });

    let campaign_state = json!({
        "id": campaign.id,
        "name": campaign.name,
        "setting": campaign.setting,
        "chaos_factor": campaign.chaos_factor,
        "chaos_flavor": campaign.chaos_flavor,
        "scene": campaign.scene,
        "scene_title": campaign.scene_title,
        "threads": campaign.threads.clone().unwrap_or(json!([])),
        "npcs": campaign.npcs.clone().unwrap_or(json!([])),
        "keyed_scenes": campaign.keyed_scenes.clone().unwrap_or(json!([])),
        "combat": campaign.combat.clone().unwrap_or(json!({"round": 0, "combatants": []})),
        "notes": campaign.notes,
    });

    let heroes_json: Vec<Value> = characters
        .iter()
        .map(|h| json!({ "id": h.id, "name": h.name, "data": h.data }))
        .collect();

    Ok(view(
        "campaigns.show",
        data! {
            campaign,
            campaign_state,
            characters,
            heroes_json,
            journal,
            free_characters,
            urls,
            tab => q.tab.unwrap_or_else(|| "aventura".to_string()),
            game => GameData::global().for_client(),
            blank => Character::blank("Novo herói"),
        },
    ))
}

pub async fn update_campaign(
    mut campaign: Campaign,
    Valid(form): Valid<UpdateCampaign>,
) -> laravel::Result<Json<Value>> {
    let name = form.name.unwrap_or_else(|| campaign.name.clone());
    let setting = form.setting.or_else(|| campaign.setting.clone());
    let chaos_factor = form.chaos_factor.unwrap_or(campaign.chaos_factor).clamp(1, 9);
    let chaos_flavor = form
        .chaos_flavor
        .filter(|f| matches!(f.as_str(), "standard" | "mid" | "low" | "none"))
        .unwrap_or_else(|| campaign.chaos_flavor.clone());
    let scene = form.scene.unwrap_or(campaign.scene).max(1);
    let scene_title = form.scene_title.or_else(|| campaign.scene_title.clone());
    let threads = form.threads.or_else(|| campaign.threads.clone());
    let npcs = form.npcs.or_else(|| campaign.npcs.clone());
    let keyed_scenes = form.keyed_scenes.or_else(|| campaign.keyed_scenes.clone());
    let combat = form.combat.or_else(|| campaign.combat.clone());
    let notes = form.notes.or_else(|| campaign.notes.clone());

    update!(campaign {
        name,
        setting,
        chaos_factor,
        chaos_flavor,
        scene,
        scene_title,
        threads,
        npcs,
        keyed_scenes,
        combat,
        notes,
    })
    .await?;

    Ok(Json(json!({ "ok": true, "updated_at": campaign.updated_at.to_string() })))
}

pub async fn destroy(campaign: Campaign) -> laravel::Result<Redirect> {
    campaign.delete().await?;

    Ok(Redirect::to("/").with("status", "Campanha apagada."))
}

pub async fn attach(
    campaign: Campaign,
    Valid(form): Valid<AttachCharacter>,
) -> laravel::Result<Redirect> {
    if let Some(mut ch) = Character::find(form.character_id).await? {
        let target_cid = if form.detach { None } else { Some(campaign.id) };
        update!(ch { campaign_id: target_cid }).await?;
    }

    Ok(Redirect::back())
}

pub async fn export(campaign: Campaign) -> laravel::Result<Download> {
    let characters = Character::query()
        .filter(Character::campaign_id.eq(campaign.id))
        .get()
        .await?;
    let journal = JournalEntry::query()
        .filter(JournalEntry::campaign_id.eq(campaign.id))
        .order_by(JournalEntry::id.asc())
        .get()
        .await?;

    let payload = json!({
        "app": "savage-solo",
        "version": 1,
        "campaign": {
            "name": campaign.name,
            "setting": campaign.setting,
            "chaos_factor": campaign.chaos_factor,
            "chaos_flavor": campaign.chaos_flavor,
            "scene": campaign.scene,
            "scene_title": campaign.scene_title,
            "threads": campaign.threads,
            "npcs": campaign.npcs,
            "keyed_scenes": campaign.keyed_scenes,
            "combat": campaign.combat,
            "notes": campaign.notes,
        },
        "characters": characters.iter().map(|c| json!({ "name": c.name, "data": c.data })).collect::<Vec<_>>(),
        "journal": journal.iter().map(|e| json!({
            "kind": e.kind,
            "scene": e.scene,
            "title": e.title,
            "body": e.body,
            "data": e.data,
            "created_at": e.created_at.to_string(),
        })).collect::<Vec<_>>(),
    });

    let slug = slugify(&campaign.name);
    let filename = format!("{}.json", if slug.is_empty() { "campanha" } else { &slug });
    let body = serde_json::to_string_pretty(&payload).unwrap_or_default();

    Ok(Download::new(filename, body))
}

pub async fn export_journal(campaign: Campaign) -> laravel::Result<Download> {
    let entries = JournalEntry::query()
        .filter(JournalEntry::campaign_id.eq(campaign.id))
        .order_by(JournalEntry::id.asc())
        .get()
        .await?;

    let mut lines = vec![format!("# {}", campaign.name), String::new()];
    let mut scene = None;
    for e in entries {
        if scene != Some(e.scene) {
            scene = Some(e.scene);
            lines.push(format!("\n## Cena {}\n", e.scene));
        }
        let body = e.body.unwrap_or_default().trim().to_string();
        if e.kind == "note" {
            lines.push(format!("{body}\n"));
        } else {
            let title = e.title.unwrap_or_default();
            lines.push(format!("- **{title}** {}", body.replace('\n', " — ")));
        }
    }

    let slug = slugify(&campaign.name);
    let filename = format!("{}-diario.md", if slug.is_empty() { "campanha" } else { &slug });

    Ok(Download::new(filename, lines.join("\n")))
}

pub async fn import(Valid(form): Valid<ImportFile>) -> laravel::Result<Redirect> {
    let bytes = form.file.bytes().await?;
    let Ok(json) = serde_json::from_slice::<Value>(&bytes) else {
        return Ok(Redirect::back().with("error", "Arquivo JSON inválido."));
    };

    if json.get("app").and_then(|v| v.as_str()) != Some("savage-solo") {
        return Ok(Redirect::back().with(
            "error",
            "Arquivo não reconhecido. Use um JSON exportado por este site.",
        ));
    }

    let c = json.get("campaign").cloned().unwrap_or(json!({}));
    let name = format!(
        "{} (importada)",
        c.get("name").and_then(|v| v.as_str()).unwrap_or("Campanha")
    );

    let campaign = create!(Campaign {
        name,
        setting: c.get("setting").and_then(|v| v.as_str()).map(|s| s.to_string()),
        chaos_factor: c.get("chaos_factor").and_then(|v| v.as_i64()).unwrap_or(5).clamp(1, 9),
        chaos_flavor: c.get("chaos_flavor").and_then(|v| v.as_str()).unwrap_or("standard").to_string(),
        scene: c.get("scene").and_then(|v| v.as_i64()).unwrap_or(1).max(1),
        scene_title: c.get("scene_title").and_then(|v| v.as_str()).map(|s| s.to_string()),
        threads: Some(c.get("threads").cloned().unwrap_or(json!([]))),
        npcs: Some(c.get("npcs").cloned().unwrap_or(json!([]))),
        keyed_scenes: Some(c.get("keyed_scenes").cloned().unwrap_or(json!([]))),
        combat: c.get("combat").cloned(),
        notes: c.get("notes").and_then(|v| v.as_str()).map(|s| s.to_string()),
    })
    .await?;

    if let Some(chars) = json.get("characters").and_then(|v| v.as_array()) {
        for ch in chars {
            let ch_name = ch.get("name").and_then(|v| v.as_str()).unwrap_or("Herói").to_string();
            let data = ch
                .get("data")
                .map(Character::merge_blank)
                .unwrap_or_else(|| Character::blank(&ch_name));
            create!(Character {
                campaign_id: Some(campaign.id),
                name: ch_name,
                data,
            })
            .await?;
        }
    }

    if let Some(entries) = json.get("journal").and_then(|v| v.as_array()) {
        for e in entries {
            create!(JournalEntry {
                campaign_id: campaign.id,
                kind: e.get("kind").and_then(|v| v.as_str()).unwrap_or("note").to_string(),
                scene: e.get("scene").and_then(|v| v.as_i64()).unwrap_or(1),
                title: e.get("title").and_then(|v| v.as_str()).map(|s| s.to_string()),
                body: e.get("body").and_then(|v| v.as_str()).map(|s| s.to_string()),
                data: e.get("data").cloned(),
            })
            .await?;
        }
    }

    Ok(redirect!(show, &campaign))
}
