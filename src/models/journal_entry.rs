use laravel::model::{BelongsTo, model};
use laravel::time::Timestamp;
use serde_json::Value;

use crate::models::Campaign;

#[model]
pub struct JournalEntry {
    pub id: i64,
    pub campaign_id: i64,
    pub kind: String,
    #[default]
    pub scene: i64,
    pub title: Option<String>,
    pub body: Option<String>,
    pub data: Option<Value>,
    pub created_at: Timestamp,
    pub updated_at: Timestamp,

    #[belongs_to]
    pub campaign: BelongsTo<Campaign>,
}
