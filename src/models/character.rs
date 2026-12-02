use laravel::model::{BelongsTo, model};
use laravel::time::Timestamp;
use serde_json::{Value, json};

use crate::game::GameData;
use crate::models::Campaign;

#[model]
pub struct Character {
    pub id: i64,
    pub campaign_id: Option<i64>,
    pub name: String,
    pub data: Value,
    pub created_at: Timestamp,
    pub updated_at: Timestamp,

    #[belongs_to]
    pub campaign: BelongsTo<Option<Campaign>>,
}

impl Character {
    pub fn blank(name: &str) -> Value {
        let skills: Vec<Value> = GameData::global()
            .get("skills")
            .as_array()
            .cloned()
            .unwrap_or_default()
            .into_iter()
            .map(|s| {
                let core = s.get("core").and_then(|v| v.as_bool()).unwrap_or(false);
                json!({
                    "name": s.get("name").cloned().unwrap_or(json!("")),
                    "attr": s.get("attr").cloned().unwrap_or(json!("agi")),
                    "step": if core { 1 } else { 0 },
                    "core": core,
                })
            })
            .collect();

        json!({
            "name": name,
            "concept": "",
            "player": "",
            "race": "Humano",
            "wildcard": true,
            "attributes": { "agi": 1, "ast": 1, "esp": 1, "for": 1, "vig": 1 },
            "skills": skills,
            "hindrances": [],
            "hindranceSpend": { "attr": 0, "edge": 0, "skill": 0, "money": 0 },
            "edges": [],
            "arcane": { "type": "", "ppMax": 0, "ppCur": 0 },
            "powers": [],
            "advances": [],
            "wounds": 0,
            "fatigue": 0,
            "shaken": false,
            "stunned": false,
            "incapacitated": false,
            "bennies": 3,
            "conviction": 0,
            "weapons": [],
            "armor": [],
            "shield": null,
            "gear": [],
            "money": 500,
            "mods": { "pace": 0, "parry": 0, "toughness": 0, "size": 0, "run": 0 },
            "background": "",
            "notes": "",
        })
    }

    pub fn merge_blank(incoming: &Value) -> Value {
        let mut base = Self::blank("Novo herói");
        if let (Some(b), Some(inc)) = (base.as_object_mut(), incoming.as_object()) {
            for (k, v) in inc {
                b.insert(k.clone(), v.clone());
            }
        }
        base
    }
}
