use serde_json::{Value, json};

use crate::game::data::GameData;
use crate::game::dice::Dice;

pub struct Mythic<'a> {
    dice: &'a Dice,
    data: &'a GameData,
}

impl<'a> Mythic<'a> {
    pub fn new(dice: &'a Dice, data: &'a GameData) -> Self {
        Self { dice, data }
    }

    fn m(&self) -> &Value {
        self.data.get("mythic")
    }

    pub fn odds(&self, key: &str) -> Result<&Value, String> {
        self.m()["odds"]
            .as_array()
            .and_then(|arr| arr.iter().find(|o| o["key"].as_str() == Some(key)))
            .ok_or_else(|| format!("Chance desconhecida: {key}"))
    }

    pub fn effective_chaos(chaos: i64, flavor: &str) -> i64 {
        let c = chaos.clamp(1, 9);
        match flavor {
            "mid" => match c {
                ..=1 => 3,
                2..=3 => 4,
                4..=6 => 5,
                7..=8 => 6,
                _ => 7,
            },
            "low" => match c {
                ..=2 => 4,
                3..=7 => 5,
                _ => 6,
            },
            "none" => 5,
            _ => c,
        }
    }

    pub fn chance(&self, odds_key: &str, chaos: i64, flavor: &str) -> Result<i64, String> {
        let steps = self.m()["chart_steps"].as_array().ok_or("chart_steps inválido")?;
        let mid = (steps.len() / 2) as i64;
        let shift = self.odds(odds_key)?["shift"].as_i64().unwrap_or(0);
        let eff = Self::effective_chaos(chaos, flavor);
        let idx = (mid + shift + (eff - 5)).clamp(0, (steps.len() - 1) as i64) as usize;
        Ok(steps[idx].as_i64().unwrap_or(50))
    }

    pub fn exceptional_yes_max(chance: i64) -> i64 {
        if chance <= 1 {
            0
        } else if chance >= 99 {
            20
        } else {
            chance / 5
        }
    }

    pub fn exceptional_no_min(chance: i64) -> i64 {
        if chance >= 99 {
            101
        } else if chance <= 1 {
            81
        } else {
            101 - ((100 - chance) / 5)
        }
    }

    pub fn chart(&self, flavor: &str) -> Vec<Value> {
        self.m()["odds"]
            .as_array()
            .cloned()
            .unwrap_or_default()
            .into_iter()
            .map(|o| {
                let key = o["key"].as_str().unwrap_or("50_50");
                let values: Vec<i64> = (1..=9)
                    .map(|cf| self.chance(key, cf, flavor).unwrap_or(50))
                    .collect();
                json!({ "name": o["name"], "values": values })
            })
            .collect()
    }

    pub fn fate(
        &self,
        odds_key: &str,
        chaos: i64,
        method: &str,
        flavor: &str,
        context: &str,
    ) -> Result<Value, String> {
        let chaos = chaos.clamp(1, 9);
        let mut r = if method == "check" {
            self.fate_check(odds_key, chaos, flavor)?
        } else {
            self.fate_chart(odds_key, chaos, flavor)?
        };

        let yes = r["yes"].as_bool().unwrap_or(false);
        let exceptional = r["exceptional"].as_bool().unwrap_or(false);
        let random_event = r["randomEvent"].as_bool().unwrap_or(false);
        let hint = self.context_hint(context, yes, exceptional, random_event);

        if let Some(obj) = r.as_object_mut() {
            obj.insert("flavor".to_string(), json!(flavor));
            obj.insert("context".to_string(), json!(context));
            obj.insert("contextHint".to_string(), json!(hint));
        }

        Ok(r)
    }

    fn fate_chart(&self, odds_key: &str, chaos: i64, flavor: &str) -> Result<Value, String> {
        let odds_name = self.odds(odds_key)?["name"].as_str().unwrap_or("50/50");
        let chance = self.chance(odds_key, chaos, flavor)?;
        let roll = self.dice.d100();
        let yes = roll <= chance;
        let ex_yes = roll <= Self::exceptional_yes_max(chance);
        let ex_no = roll >= Self::exceptional_no_min(chance);
        let exceptional = if yes { ex_yes } else { ex_no };

        let event_chaos = if flavor == "none" { 5 } else { chaos };
        let digit = roll % 10;
        let event = roll < 100 && roll > 10 && roll % 11 == 0 && digit <= event_chaos;

        Ok(json!({
            "method": "chart",
            "odds": odds_name,
            "chaos": chaos,
            "chance": chance,
            "roll": roll,
            "yes": yes,
            "exceptional": exceptional,
            "answer": Self::answer(yes, exceptional),
            "randomEvent": event,
        }))
    }

    fn fate_check(&self, odds_key: &str, chaos: i64, flavor: &str) -> Result<Value, String> {
        let odds_name = self.odds(odds_key)?["name"].as_str().unwrap_or("50/50");
        let fc = &self.m()["fate_check"];
        let eff = Self::effective_chaos(chaos, flavor);
        let a = self.dice.roll(10)?;
        let b = self.dice.roll(10)?;
        let mod_odds = fc["odds"][odds_key].as_i64().unwrap_or(0);
        let mod_chaos = fc["chaos"][eff.to_string()].as_i64().unwrap_or(0);
        let modifier = mod_odds + mod_chaos;
        let total = a + b + modifier;
        let yes = total >= 11;
        let exceptional = total >= 18 || total <= 4;
        let event_chaos = if flavor == "none" { 5 } else { chaos };

        Ok(json!({
            "method": "check",
            "odds": odds_name,
            "chaos": chaos,
            "dice": [a, b],
            "modifier": modifier,
            "roll": total,
            "yes": yes,
            "exceptional": exceptional,
            "answer": Self::answer(yes, exceptional),
            "randomEvent": a == b && a <= event_chaos,
        }))
    }

    fn context_hint(
        &self,
        context: &str,
        yes: bool,
        exceptional: bool,
        random_event: bool,
    ) -> Option<String> {
        let table = match context {
            "npc_behavior" => self.m().get("npc_behavior")?,
            "npc_stats" => self.m().get("npc_statistics")?,
            _ => return None,
        };
        let key = match (yes, exceptional) {
            (true, true) => "ex_yes",
            (true, false) => "yes",
            (false, true) => "ex_no",
            (false, false) => "no",
        };
        let mut hint = table.get(key)?.as_str()?.to_string();
        if random_event {
            if let Some(ev) = table.get("event").and_then(|v| v.as_str()) {
                hint.push_str(" · Evento: ");
                hint.push_str(ev);
            }
        }
        Some(hint)
    }

    fn answer(yes: bool, exceptional: bool) -> String {
        format!(
            "{}{}",
            if exceptional { "Excepcional " } else { "" },
            if yes { "SIM" } else { "NÃO" }
        )
    }

    pub fn random_event(&self, threads: &[Value], npcs: &[Value]) -> Value {
        let roll = self.dice.d100();
        let focus = self.m()["event_focus"]
            .as_array()
            .and_then(|arr| {
                arr.iter().find(|f| {
                    let min = f["min"].as_i64().unwrap_or(1);
                    let max = f["max"].as_i64().unwrap_or(100);
                    roll >= min && roll <= max
                })
            })
            .cloned()
            .unwrap_or_else(|| json!({ "name": "Contexto atual", "hint": "" }));

        let list_kind = focus.get("list").and_then(|v| v.as_str());
        let target = match list_kind {
            Some("thread") => {
                let open: Vec<Value> = threads
                    .iter()
                    .filter(|t| !t.get("closed").and_then(|v| v.as_bool()).unwrap_or(false))
                    .cloned()
                    .collect();
                self.pick(&open)
            }
            Some("npc") => self.pick(npcs),
            _ => None,
        };

        let target_note = if list_kind.is_some() && list_kind != Some("new") && target.is_none() {
            Some("Lista vazia: escolha o mais lógico ou trate como Contexto atual.")
        } else {
            None
        };

        let meaning = self.meaning("acoes").unwrap_or_else(|_| json!({ "text": "" }));

        json!({
            "roll": roll,
            "focus": focus["name"],
            "hint": focus["hint"],
            "list": list_kind,
            "target": target,
            "targetNote": target_note,
            "meaning": meaning,
        })
    }

    pub fn pick(&self, list: &[Value]) -> Option<String> {
        let mut pool = Vec::new();
        for item in list {
            let name = item
                .get("name")
                .and_then(|v| v.as_str())
                .or_else(|| item.as_str())
                .unwrap_or("")
                .trim();
            if name.is_empty() {
                continue;
            }
            let w = item
                .get("weight")
                .and_then(|v| v.as_i64())
                .unwrap_or(1)
                .clamp(1, 3);
            for _ in 0..w {
                pool.push(name.to_string());
            }
        }
        if pool.is_empty() {
            return None;
        }
        let idx = (self.dice.roll(pool.len() as i64).unwrap_or(1) - 1) as usize;
        pool.get(idx).cloned()
    }

    pub fn meaning(&self, table: &str) -> Result<Value, String> {
        let t = self.m()["meaning"]
            .get(table)
            .ok_or_else(|| format!("Tabela de sentido desconhecida: {table}"))?;
        let mut parts = Vec::new();
        let mut words = Vec::new();
        if let Some(arr) = t["parts"].as_array() {
            for p in arr {
                let list = p["words"].as_array().ok_or("Lista inválida")?;
                let r = self.dice.roll(list.len() as i64)?;
                let word = list[(r - 1) as usize].as_str().unwrap_or("").to_string();
                words.push(word.clone());
                parts.push(json!({ "name": p["name"], "roll": r, "word": word }));
            }
        }
        Ok(json!({
            "table": t["name"],
            "parts": parts,
            "text": words.join(" / "),
        }))
    }

    pub fn element(&self, name: &str, count: usize) -> Result<Value, String> {
        let words = self.m()["elements"]
            .get(name)
            .and_then(|v| v.as_array())
            .ok_or_else(|| format!("Tabela desconhecida: {name}"))?;
        let total = words.len();
        let target = count.clamp(1, total);
        let mut rolls = Vec::new();
        let mut picked = Vec::new();
        while picked.len() < target {
            let r = self.dice.roll(total as i64)?;
            let w = words[(r - 1) as usize].as_str().unwrap_or("").to_string();
            if picked.contains(&w) && total > target {
                continue;
            }
            rolls.push(r);
            picked.push(w);
        }
        Ok(json!({
            "table": name,
            "roll": rolls[0],
            "rolls": rolls,
            "words": picked,
            "text": picked.join(" / "),
        }))
    }

    pub fn thread_discovery(&self, progress: i64) -> Value {
        let progress = progress.max(0);
        let die = self.dice.roll(10).unwrap_or(1);
        let total = die + progress;
        let row = self.m()["thread_discovery"]
            .as_array()
            .and_then(|arr| {
                arr.iter().find(|r| {
                    let min = r["min"].as_i64().unwrap_or(1);
                    let max = r["max"].as_i64().unwrap_or(99);
                    total >= min && total <= max
                })
            })
            .cloned()
            .unwrap_or_else(|| json!({ "label": "Progresso +2", "delta": 2, "flashpoint": false, "hint": "" }));

        json!({
            "die": die,
            "progress": progress,
            "total": total,
            "label": row["label"],
            "delta": row["delta"],
            "flashpoint": row.get("flashpoint").and_then(|v| v.as_bool()).unwrap_or(false),
            "hint": row["hint"],
            "meaning": self.meaning("acoes").unwrap_or_else(|_| json!({ "text": "" })),
        })
    }

    pub fn scene_check(
        &self,
        chaos: i64,
        threads: &[Value],
        npcs: &[Value],
        flavor: &str,
    ) -> Value {
        let chaos = if flavor == "none" {
            5
        } else {
            chaos.clamp(1, 9)
        };
        let roll = self.dice.roll(10).unwrap_or(1);
        if roll > chaos {
            return json!({
                "roll": roll,
                "chaos": chaos,
                "type": "expected",
                "label": "Cena esperada",
                "adjustments": [],
                "event": null,
            });
        }
        if roll % 2 == 1 {
            return json!({
                "roll": roll,
                "chaos": chaos,
                "type": "altered",
                "label": "Cena alterada",
                "adjustments": self.scene_adjustments(),
                "event": null,
            });
        }
        json!({
            "roll": roll,
            "chaos": chaos,
            "type": "interrupt",
            "label": "Cena interrompida",
            "adjustments": [],
            "event": self.random_event(threads, npcs),
        })
    }

    pub fn scene_adjustments(&self) -> Vec<Value> {
        let table = self.m()["scene_adjust"].as_array();
        let find = |r: i64| -> String {
            table
                .and_then(|arr| {
                    arr.iter().find(|x| {
                        r >= x["min"].as_i64().unwrap_or(1)
                            && r <= x["max"].as_i64().unwrap_or(10)
                    })
                })
                .and_then(|x| x["text"].as_str())
                .unwrap_or("")
                .to_string()
        };

        let r = self.dice.roll(10).unwrap_or(1);
        if r <= 6 {
            return vec![json!({ "roll": r, "text": find(r) })];
        }
        let mut out = Vec::new();
        while out.len() < 2 {
            let x = self.dice.roll(6).unwrap_or(1);
            out.push(json!({ "roll": x, "text": find(x) }));
        }
        out
    }
}
