use serde_json::{Value, json};

use crate::game::dice::Dice;

const RANKS: [&str; 13] = [
    "2", "3", "4", "5", "6", "7", "8", "9", "10", "J", "Q", "K", "A",
];
const SUITS: [&str; 4] = ["♣", "♦", "♥", "♠"];

pub struct ActionDeck<'a> {
    dice: &'a Dice,
}

impl<'a> ActionDeck<'a> {
    pub fn new(dice: &'a Dice) -> Self {
        Self { dice }
    }

    pub fn full_deck() -> Vec<String> {
        let mut cards = Vec::with_capacity(54);
        for r in RANKS {
            for s in SUITS {
                cards.push(format!("{r}{s}"));
            }
        }
        cards.push("JK-R".to_string());
        cards.push("JK-B".to_string());
        cards
    }

    pub fn shuffle(&self, mut cards: Vec<String>) -> Vec<String> {
        for i in (1..cards.len()).rev() {
            let j = (self.dice.roll((i + 1) as i64).unwrap_or(1) - 1) as usize;
            cards.swap(i, j);
        }
        cards
    }

    pub fn new_state(&self) -> Value {
        json!({
            "pile": self.shuffle(Self::full_deck()),
            "shuffleNext": false,
        })
    }

    pub fn draw(&self, state: &mut Value) -> String {
        let empty = state
            .get("pile")
            .and_then(|v| v.as_array())
            .map(|a| a.is_empty())
            .unwrap_or(true);
        if empty {
            *state = self.new_state();
        }
        let card = state["pile"]
            .as_array_mut()
            .and_then(|a| {
                if a.is_empty() {
                    None
                } else {
                    Some(a.remove(0))
                }
            })
            .and_then(|v| v.as_str().map(|s| s.to_string()))
            .unwrap_or_else(|| "A♠".to_string());

        if Self::is_joker(&card) {
            state["shuffleNext"] = json!(true);
        }
        card
    }

    pub fn is_joker(card: &str) -> bool {
        card.starts_with("JK")
    }

    pub fn value(card: &str) -> i64 {
        if Self::is_joker(card) {
            return 1000;
        }
        let mut chars = card.chars();
        let suit = chars.next_back().map(|c| c.to_string()).unwrap_or_default();
        let rank: String = chars.collect();
        let r_idx = RANKS.iter().position(|&r| r == rank).unwrap_or(0) as i64;
        let s_idx = SUITS.iter().position(|&s| s == suit).unwrap_or(0) as i64;
        r_idx * 4 + s_idx
    }

    pub fn suit(card: &str) -> String {
        if Self::is_joker(card) {
            "🃏".to_string()
        } else {
            card.chars()
                .next_back()
                .map(|c| c.to_string())
                .unwrap_or_default()
        }
    }

    pub fn label(card: &str) -> String {
        if Self::is_joker(card) {
            "Curinga".to_string()
        } else {
            card.to_string()
        }
    }

    pub fn deal(&self, mut state: Value, mut combatants: Vec<Value>) -> (Value, Vec<Value>) {
        if state
            .get("shuffleNext")
            .and_then(|v| v.as_bool())
            .unwrap_or(false)
        {
            state = self.new_state();
        }

        for c in &mut combatants {
            let mut draws = c
                .get("draws")
                .and_then(|v| v.as_i64())
                .unwrap_or(1)
                .max(1);
            let hesitant = c.get("hesitant").and_then(|v| v.as_bool()).unwrap_or(false);
            if hesitant {
                draws = draws.max(2);
            }
            let mut hand = Vec::new();
            for _ in 0..draws {
                hand.push(self.draw(&mut state));
            }
            hand.sort_by(|a, b| Self::value(b).cmp(&Self::value(a)));

            let mut card = hand
                .iter()
                .find(|x| Self::is_joker(x))
                .cloned()
                .unwrap_or_else(|| {
                    if hesitant {
                        hand.last().cloned().unwrap_or_default()
                    } else {
                        hand.first().cloned().unwrap_or_default()
                    }
                });

            if c.get("quick").and_then(|v| v.as_bool()).unwrap_or(false) {
                while !Self::is_joker(&card) && Self::value(&card) < 16 {
                    card = self.draw(&mut state);
                    hand.push(card.clone());
                }
            }

            if let Some(obj) = c.as_object_mut() {
                obj.insert("card".to_string(), json!(card));
                obj.insert("cardLabel".to_string(), json!(Self::label(&card)));
                obj.insert("hand".to_string(), json!(hand));
            }
        }

        combatants.sort_by(|a, b| {
            let va = Self::value(a.get("card").and_then(|v| v.as_str()).unwrap_or(""));
            let vb = Self::value(b.get("card").and_then(|v| v.as_str()).unwrap_or(""));
            vb.cmp(&va)
        });

        (state, combatants)
    }
}
