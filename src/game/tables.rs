use serde_json::{Value, json};

use crate::game::data::GameData;
use crate::game::deck::ActionDeck;
use crate::game::dice::Dice;

pub struct TableRoller<'a> {
    dice: &'a Dice,
    data: &'a GameData,
    deck: ActionDeck<'a>,
}

impl<'a> TableRoller<'a> {
    pub fn new(dice: &'a Dice, data: &'a GameData) -> Self {
        Self {
            dice,
            data,
            deck: ActionDeck::new(dice),
        }
    }

    pub fn find(&self, key: &str) -> Result<&Value, String> {
        self.data
            .get("tables")
            .as_array()
            .and_then(|arr| arr.iter().find(|t| t["key"].as_str() == Some(key)))
            .ok_or_else(|| format!("Tabela desconhecida: {key}"))
    }

    pub fn roll(&self, key: &str, modifier: i64) -> Result<Value, String> {
        let table = self.find(key)?;
        let dice_str = table["dice"].as_str().unwrap_or("1d20");
        let rows = table["rows"].as_array().ok_or("Tabela sem linhas")?;

        if dice_str == "card" {
            let mut state = self.deck.new_state();
            let card = self.deck.draw(&mut state);
            let suit = ActionDeck::suit(&card);
            let row = rows
                .iter()
                .find(|r| r.get("suit").and_then(|v| v.as_str()) == Some(suit.as_str()))
                .unwrap_or(&rows[0]);

            return Ok(json!({
                "table": table["name"],
                "key": key,
                "card": ActionDeck::label(&card),
                "roll": null,
                "text": row["text"],
                "sub": null,
            }));
        }

        let allow_mod = table["modifier"].as_bool().unwrap_or(false);
        let roll = self.dice.expression(dice_str, false, None)?.total
            + if allow_mod { modifier } else { 0 };
        let row = Self::match_row(rows, roll);

        let sub = if let Some(sub_obj) = row.get("sub") {
            let sub_dice = sub_obj["dice"].as_str().unwrap_or("1d6");
            let sr = self.dice.expression(sub_dice, false, None)?.total;
            let sub_rows = sub_obj["rows"].as_array().ok_or("Subtabela inválida")?;
            let sub_text = Self::match_row(sub_rows, sr)["text"].clone();
            Some(json!({ "roll": sr, "text": sub_text }))
        } else {
            None
        };

        Ok(json!({
            "table": table["name"],
            "key": key,
            "card": null,
            "roll": roll,
            "modifier": modifier,
            "text": row["text"],
            "sub": sub,
        }))
    }

    fn match_row(rows: &[Value], roll: i64) -> &Value {
        let first = &rows[0];
        let last = &rows[rows.len() - 1];
        if roll < first["min"].as_i64().unwrap_or(i64::MIN) {
            return first;
        }
        if roll > last["max"].as_i64().unwrap_or(i64::MAX) {
            return last;
        }
        rows.iter()
            .find(|r| {
                roll >= r["min"].as_i64().unwrap_or(i64::MIN)
                    && roll <= r["max"].as_i64().unwrap_or(i64::MAX)
            })
            .unwrap_or(last)
    }
}
