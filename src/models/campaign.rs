use laravel::model::{HasMany, create, model};
use laravel::time::Timestamp;
use serde_json::Value;

use crate::models::{Character, JournalEntry};

#[model]
pub struct Campaign {
    pub id: i64,
    pub name: String,
    pub setting: Option<String>,
    #[default]
    pub chaos_factor: i64,
    #[default]
    pub chaos_flavor: String,
    #[default]
    pub scene: i64,
    pub scene_title: Option<String>,
    pub threads: Option<Value>,
    pub npcs: Option<Value>,
    pub keyed_scenes: Option<Value>,
    pub combat: Option<Value>,
    pub notes: Option<String>,
    pub created_at: Timestamp,
    pub updated_at: Timestamp,

    #[has_many]
    pub characters: HasMany<Character>,
    #[has_many]
    pub journal: HasMany<JournalEntry>,
}

impl Campaign {
    pub fn shift_chaos(&mut self, delta: i64) -> i64 {
        self.chaos_factor = (self.chaos_factor + delta).clamp(1, 9);
        self.chaos_factor
    }

    pub fn threads_vec(&self) -> Vec<Value> {
        self.threads
            .as_ref()
            .and_then(|v| v.as_array())
            .cloned()
            .unwrap_or_default()
    }

    pub fn npcs_vec(&self) -> Vec<Value> {
        self.npcs
            .as_ref()
            .and_then(|v| v.as_array())
            .cloned()
            .unwrap_or_default()
    }

    pub async fn log(
        &self,
        kind: &str,
        title: Option<String>,
        body: Option<String>,
        data: Option<Value>,
    ) -> laravel::Result<JournalEntry> {
        create!(JournalEntry {
            campaign_id: self.id,
            kind: kind.to_string(),
            scene: self.scene,
            title,
            body,
            data,
        })
        .await
    }
}
