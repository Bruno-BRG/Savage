use std::sync::Mutex;

use rand::Rng;
use regex::Regex;
use serde::Serialize;

const MAX_EXPLODE: usize = 30;

#[derive(Debug, Clone, Serialize)]
pub struct DieRoll {
    pub sides: i64,
    pub rolls: Vec<i64>,
    pub total: i64,
    pub aced: bool,
}

#[derive(Debug, Clone, Serialize)]
pub struct ExprRoll {
    pub expression: String,
    pub parts: Vec<DieRoll>,
    pub modifier: i64,
    pub total: i64,
}

pub struct Dice {
    fixed: Option<Mutex<Vec<i64>>>,
}

impl Default for Dice {
    fn default() -> Self {
        Self::new()
    }
}

impl Dice {
    pub fn new() -> Self {
        Self { fixed: None }
    }

    pub fn with_sequence(values: Vec<i64>) -> Self {
        Self {
            fixed: Some(Mutex::new(values)),
        }
    }

    pub fn roll(&self, sides: i64) -> Result<i64, String> {
        if sides < 1 {
            return Err("Dado precisa de pelo menos 1 lado.".to_string());
        }
        if let Some(seq) = &self.fixed {
            let mut s = seq.lock().unwrap();
            return Ok(if s.is_empty() { 1 } else { s.remove(0) });
        }
        let mut rng = rand::rng();
        Ok(rng.random_range(1..=sides))
    }

    pub fn d100(&self) -> i64 {
        self.roll(100).unwrap_or(1)
    }

    pub fn exploding(&self, sides: i64) -> Result<DieRoll, String> {
        let mut rolls = Vec::new();
        loop {
            let r = self.roll(sides)?;
            rolls.push(r);
            if sides <= 1 || r != sides || rolls.len() >= MAX_EXPLODE {
                break;
            }
        }
        let total = rolls.iter().sum();
        let aced = rolls.len() > 1;
        Ok(DieRoll {
            sides,
            rolls,
            total,
            aced,
        })
    }

    pub fn expression(
        &self,
        expr: &str,
        explode: bool,
        strength: Option<&str>,
    ) -> Result<ExprRoll, String> {
        let src = expr.trim();
        let mut normalized = src
            .replace([' ', '−', '–'], "")
            .to_lowercase();

        if let Some(str_die) = strength {
            let re_for = Regex::new(r"\b(for|str)\b").unwrap();
            let replacement = format!("({})", str_die.to_lowercase().replace(' ', ""));
            normalized = re_for.replace_all(&normalized, replacement.as_str()).to_string();
        }
        normalized = normalized.replace(['(', ')'], "");

        let re_valid = Regex::new(r"^[+-]?(\d*d\d+|\d+)([+-](\d*d\d+|\d+))*$").unwrap();
        if normalized.is_empty() || !re_valid.is_match(&normalized) {
            return Err(format!("Expressão inválida: {src}"));
        }

        let re_tok = Regex::new(r"([+-]?)(\d*d\d+|\d+)").unwrap();
        let mut parts = Vec::new();
        let mut modifier = 0_i64;
        let mut total = 0_i64;

        for cap in re_tok.captures_iter(&normalized) {
            let sign = if &cap[1] == "-" { -1_i64 } else { 1_i64 };
            let tok = &cap[2];
            if let Some((n_str, sides_str)) = tok.split_once('d') {
                let count: usize = if n_str.is_empty() {
                    1
                } else {
                    n_str.parse::<usize>().unwrap_or(1).min(100)
                };
                let sides: i64 = sides_str
                    .parse::<i64>()
                    .map_err(|_| format!("Expressão inválida: {src}"))?;
                for _ in 0..count {
                    let mut roll = if explode {
                        self.exploding(sides)?
                    } else {
                        let v = self.roll(sides)?;
                        DieRoll {
                            sides,
                            rolls: vec![v],
                            total: v,
                            aced: false,
                        }
                    };
                    roll.total *= sign;
                    total += roll.total;
                    parts.push(roll);
                }
            } else {
                let val: i64 = tok
                    .parse::<i64>()
                    .map_err(|_| format!("Expressão inválida: {src}"))?;
                modifier += sign * val;
                total += sign * val;
            }
        }

        Ok(ExprRoll {
            expression: src.to_string(),
            parts,
            modifier,
            total,
        })
    }
}
