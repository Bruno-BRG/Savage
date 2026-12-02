use std::collections::HashMap;
use std::fs;
use std::path::{Path, PathBuf};
use std::sync::OnceLock;

use serde_json::{Map, Value, json};

static GLOBAL_DATA: OnceLock<GameData> = OnceLock::new();

pub struct GameData {
    files: HashMap<String, Value>,
    client_payload: Value,
}

impl GameData {
    pub fn global() -> &'static Self {
        GLOBAL_DATA.get_or_init(|| {
            let dir = Self::resolve_data_dir();
            Self::load_from(&dir)
        })
    }

    fn resolve_data_dir() -> PathBuf {
        let local = PathBuf::from("resources/data");
        if local.is_dir() {
            return local;
        }
        PathBuf::from(env!("CARGO_MANIFEST_DIR")).join("resources/data")
    }

    pub fn load_from(dir: &Path) -> Self {
        let names = [
            "attributes",
            "skills",
            "hindrances",
            "edges",
            "races",
            "arcane",
            "powers",
            "gear",
            "tables",
            "rules",
            "bestiary",
            "mythic",
        ];

        let mut files = HashMap::new();
        for name in names {
            let path = dir.join(format!("{name}.json"));
            let raw = fs::read_to_string(&path)
                .unwrap_or_else(|e| panic!("Falha ao ler {}: {e}", path.display()));
            let parsed: Value = serde_json::from_str(&raw)
                .unwrap_or_else(|e| panic!("JSON inválido em {}: {e}", path.display()));
            files.insert(name.to_string(), parsed);
        }

        let client_payload = Self::build_client_payload(&files);

        Self {
            files,
            client_payload,
        }
    }

    fn build_client_payload(files: &HashMap<String, Value>) -> Value {
        let mut out = Map::new();
        for name in [
            "attributes",
            "skills",
            "hindrances",
            "edges",
            "races",
            "arcane",
            "powers",
            "gear",
            "tables",
            "rules",
            "bestiary",
        ] {
            if let Some(v) = files.get(name) {
                out.insert(name.to_string(), v.clone());
            }
        }

        if let Some(m) = files.get("mythic") {
            let mut meaning_names = Map::new();
            if let Some(mt) = m.get("meaning").and_then(|v| v.as_object()) {
                for (k, v) in mt {
                    if let Some(name) = v.get("name") {
                        meaning_names.insert(k.clone(), name.clone());
                    }
                }
            }
            let element_keys: Vec<Value> = m
                .get("elements")
                .and_then(|v| v.as_object())
                .map(|o| o.keys().map(|k| json!(k)).collect())
                .unwrap_or_default();

            out.insert(
                "mythic".to_string(),
                json!({
                    "odds": m.get("odds").cloned().unwrap_or(json!([])),
                    "chart_steps": m.get("chart_steps").cloned().unwrap_or(json!([])),
                    "fate_check": m.get("fate_check").cloned().unwrap_or(json!({})),
                    "chaos_flavors": m.get("chaos_flavors").cloned().unwrap_or(json!([])),
                    "event_focus": m.get("event_focus").cloned().unwrap_or(json!([])),
                    "scene_adjust": m.get("scene_adjust").cloned().unwrap_or(json!([])),
                    "thread_discovery": m.get("thread_discovery").cloned().unwrap_or(json!([])),
                    "npc_behavior": m.get("npc_behavior").cloned().unwrap_or(json!({})),
                    "npc_statistics": m.get("npc_statistics").cloned().unwrap_or(json!({})),
                    "meaning": Value::Object(meaning_names),
                    "meaning_tables": m.get("meaning").cloned().unwrap_or(json!({})),
                    "elements": element_keys,
                    "element_tables": m.get("elements").cloned().unwrap_or(json!({})),
                }),
            );
        }

        Value::Object(out)
    }

    pub fn get(&self, name: &str) -> &Value {
        self.files
            .get(name)
            .unwrap_or_else(|| panic!("Arquivo de dados desconhecido: {name}"))
    }

    pub fn for_client(&self) -> &Value {
        &self.client_payload
    }
}
