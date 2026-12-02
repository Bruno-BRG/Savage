use laravel::prelude::*;
use laravel::view::View;
use serde_json::json;

use crate::game::GameData;
use crate::models::{Campaign, Character, JournalEntry};

pub async fn index() -> laravel::Result<View> {
    let campaigns = Campaign::query()
        .order_by(Campaign::updated_at.desc())
        .get()
        .await?;

    let characters = Character::query()
        .order_by(Character::updated_at.desc())
        .get()
        .await?;

    let mut campaign_cards = Vec::with_capacity(campaigns.len());
    for c in &campaigns {
        let characters_count = Character::query()
            .filter(Character::campaign_id.eq(c.id))
            .count()
            .await?;
        let journal_count = JournalEntry::query()
            .filter(JournalEntry::campaign_id.eq(c.id))
            .count()
            .await?;

        campaign_cards.push(json!({
            "id": c.id,
            "name": c.name,
            "setting": c.setting,
            "scene": c.scene,
            "chaos_factor": c.chaos_factor,
            "characters_count": characters_count,
            "journal_count": journal_count,
            "updated_at": c.updated_at.to_string(),
        }));
    }

    let free_characters: Vec<&Character> = characters
        .iter()
        .filter(|ch| ch.campaign_id.is_none())
        .collect();

    let campaign_names: std::collections::HashMap<i64, String> = campaigns
        .iter()
        .map(|c| (c.id, c.name.clone()))
        .collect();

    let character_cards: Vec<_> = characters
        .iter()
        .map(|ch| {
            let race = ch.data.get("race").and_then(|v| v.as_str()).unwrap_or("");
            let concept = ch.data.get("concept").and_then(|v| v.as_str()).unwrap_or("");
            let advances = ch
                .data
                .get("advances")
                .and_then(|v| v.as_array())
                .map(|a| a.len())
                .unwrap_or(0);
            let campaign_name = ch
                .campaign_id
                .and_then(|cid| campaign_names.get(&cid))
                .cloned();

            json!({
                "id": ch.id,
                "name": ch.name,
                "race": race,
                "concept": concept,
                "advances_count": advances,
                "campaign_name": campaign_name,
            })
        })
        .collect();

    Ok(view(
        "home",
        data! {
            campaigns => campaign_cards,
            characters => character_cards,
            free_characters,
            game => GameData::global().for_client(),
            blank => Character::blank("Novo herói"),
        },
    ))
}
